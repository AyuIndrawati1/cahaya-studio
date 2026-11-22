<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Addon;
use App\Models\Paket;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Pengaturan;
use App\Models\Reservasi;
use App\Models\Tema;
use App\Models\ReservasiAddon;
use App\Models\ReservasiTema;
use App\Models\User;
use App\Services\FotograferService;
use App\Services\JadwalService;
use App\Services\RincianPesananService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RegistrasiController extends Controller
{
    public function __construct(private RincianPesananService $rincian)
    {
    }

    public function index(JadwalService $jadwal)
    {
        return view('admin.registrasi', [
            'paket'        => Paket::aktif()->orderBy('kategori')->orderBy('harga')->get(),
            'pelanggan'    => Pelanggan::orderBy('nama')->get(),
            'tema'         => Tema::aktif()->orderBy('nama')->get(),
            'temaPaket'    => DB::table('paket_tema')->get()->groupBy('paket_id')->map(fn ($b) => $b->pluck('tema_id')->values()),
            'addon'        => Addon::aktif()->orderBy('nama')->get(),
            'interval'     => $jadwal->interval(),
            'biayaPer15'   => 0, // tambah waktu per menit tidak dipakai (diganti fitur Ganti Paket)
            'biayaTema'    => Pengaturan::angka('biaya_tema_tambahan', 10000),
            'maksTema'     => $this->rincian->maksTema(),
            'maksTambahan' => RincianPesananService::MAKS_PAKET_TAMBAHAN,
            'promo'        => \App\Models\Promo::untukJs(),
        ]);
    }

    public function simpan(Request $request, JadwalService $jadwal, FotograferService $fotograferService)
    {
        $lama          = $request->filled('pelanggan_id') ? Pelanggan::find($request->pelanggan_id) : null;
        $perluAkunBaru = ! $lama || ! $lama->pengguna_id;

        $data = $request->validate([
            'pelanggan_id'  => 'nullable|exists:pelanggan,id',
            'nama'          => $lama ? 'nullable' : 'required|string|max:100',
            'no_wa'         => $lama ? ['nullable'] : ['required', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'email'         => $perluAkunBaru ? 'required|email|max:100|unique:pengguna,email' : 'nullable',
            'paket_id'      => 'required|exists:paket,id',
            'tambahan'      => 'nullable|array|max:'.RincianPesananService::MAKS_PAKET_TAMBAHAN,
            'tambahan.*'    => 'integer|exists:paket,id',
            'durasi'        => 'nullable|integer|min:5|max:600',
            'tema'          => 'nullable|array|max:10',
            'tema.*'        => 'integer|exists:tema,id',
            'addon'         => 'nullable|array',
            'addon.*'       => 'nullable|integer|min:0|max:20',
            'tanggal'       => 'required|date|after_or_equal:today',
            'jam_mulai'     => 'required|date_format:H:i',
            'fotografer_id' => 'nullable|exists:pengguna,id',
            'jumlah_orang'  => 'required|integer|min:1|max:50',
            'catatan'       => 'nullable|string',
            'metode'        => 'required|in:Tunai,QRIS,Transfer',
            'uang_diterima' => 'required|numeric|min:0',
        ], [
            'nama.required'          => 'Nama pelanggan wajib diisi.',
            'no_wa.required'         => 'Nomor WhatsApp wajib diisi.',
            'no_wa.regex'            => 'Nomor WhatsApp tidak valid. Contoh: 081234567890.',
            'email.required'         => 'Email wajib diisi untuk membuatkan akun pelanggan.',
            'email.email'            => 'Format email tidak valid.',
            'email.unique'           => 'Email ini sudah punya akun. Pilih pelanggannya di kolom "Pelanggan lama".',
            'paket_id.required'      => 'Paket wajib dipilih.',
            'tema.max'               => 'Maksimal 10 tema.',
            'tanggal.required'       => 'Tanggal wajib dipilih.',
            'tanggal.after_or_equal' => 'Tanggal tidak boleh yang sudah lewat.',
            'jam_mulai.required'     => 'Jam mulai wajib dipilih.',
            'jumlah_orang.required'  => 'Jumlah orang wajib diisi.',
            'metode.required'        => 'Metode pembayaran wajib dipilih.',
            'uang_diterima.required' => 'Uang diterima wajib diisi.',
        ]);

        $paket = Paket::findOrFail($data['paket_id']);
        $r     = $this->rincian->hitung(
            $paket,
            (array) $request->input('tambahan', []),
            $request->integer('durasi') ?: null,
            (array) $request->input('tema', []),
            (array) $request->input('addon', []),
            (int) $data['jumlah_orang']
        );

        if ($r['orangMelebihi']) {
            return back()->withInput()->withErrors(['jumlah_orang' => 'Paket '.$paket->nama_paket.' maksimal '.$r['aturanOrang']['maks'].' orang.']);
        }
        if (empty($r['temaIds']) && $this->rincian->temaTersedia($r['semuaPaket'])->isNotEmpty()) {
            return back()->withInput()->withErrors(['tema' => 'Pilih tema/background terlebih dahulu.']);
        }

        if ((float) $data['uang_diterima'] < $r['total']) {
            return back()->withInput()->withErrors(['uang_diterima' => 'Uang diterima kurang dari total.']);
        }

        $passwordBaru = null;

        try {
            $reservasi = DB::transaction(function () use ($data, $paket, $r, $jadwal, $request, $fotograferService, $lama, $perluAkunBaru, &$passwordBaru) {
                // Paket tanpa fotografer (Self Studio): fotografer tidak ditugaskan
                if (! $r['butuhFotografer']) {
                    $data['fotografer_id'] = null;
                }

                // Kunci jadwal sebentar, lalu periksa ulang (anti double order)
                $jadwal->kunciJadwal();
                if (! $jadwal->tersedia($r['durasi'], $data['tanggal'], $data['jam_mulai'])) {
                    throw new \RuntimeException('Jadwal bentrok. Jam tersebut sudah terisi, silakan pilih jam lain.');
                }
                $jamSelesai = $jadwal->jamSelesai($r['durasi'], $data['jam_mulai']);

                // Fotografer yang dipilih admin: tidak boleh libur / sedang bertugas
                $galat = ! $r['butuhFotografer'] ? null : $fotograferService->cekPenugasan(
                    ! empty($data['fotografer_id']) ? (int) $data['fotografer_id'] : null,
                    $data['tanggal'], $data['jam_mulai'], $jamSelesai
                );
                if ($galat) {
                    throw new \RuntimeException($galat);
                }

                // Pelanggan + akun (dibuat otomatis jika belum punya)
                $pelanggan = $lama;
                if ($perluAkunBaru) {
                    $passwordBaru = 'cs'.random_int(100000, 999999);

                    $akun = User::create([
                        'nama'     => $lama?->nama ?? $data['nama'],
                        'email'    => $data['email'],
                        'no_wa'    => $lama?->no_wa ?? $data['no_wa'],
                        'password' => $passwordBaru, // otomatis di-hash oleh Model
                        'peran'    => 'Pelanggan',
                        'aktif'    => true,
                    ]);

                    if ($lama) {
                        $lama->update(['pengguna_id' => $akun->id, 'email' => $data['email']]);
                    } else {
                        $pelanggan = Pelanggan::create([
                            'pengguna_id' => $akun->id,
                            'nama'        => $data['nama'],
                            'no_wa'       => $data['no_wa'],
                            'email'       => $data['email'],
                        ]);
                    }
                }

                // Nama tema juga disimpan ringkas di kolom "latar" agar halaman lama tetap tampil
                $namaTema = $r['tema']->map(fn ($t) => $t['tema']->nama)->implode(', ');

                $reservasi = Reservasi::create([
                    'kode_reservasi' => Reservasi::buatKode(),
                    'pelanggan_id'   => $pelanggan->id,
                    'paket_id'       => $paket->id,
                    'ruang_id'       => $jadwal->ruangTersedia($data['tanggal'], $data['jam_mulai'], $jamSelesai),
                    'fotografer_id'  => $data['fotografer_id'] ?? null, // kosong = dipilih otomatis oleh sistem
                    'tanggal'        => $data['tanggal'],
                    'jam_mulai'      => $data['jam_mulai'],
                    'jam_selesai'    => $jamSelesai,
                    'durasi_menit'   => $r['durasi'],
                    'jumlah_orang'   => $r['jumlahOrang'],
                    'latar'          => $namaTema !== '' ? Str::limit($namaTema, 50, '') : null,
                    'catatan'        => $data['catatan'] ?? null,
                    'sumber'         => 'kasir',
                    'subtotal'       => $r['subtotal'],
                    'biaya_tambahan' => $r['biayaTambahan'],
                    'biaya_tema'     => $r['biayaTema'],
                    'biaya_addon'    => $r['biayaAddon'],
                    'biaya_orang'    => $r['biayaOrang'],
                    'diskon'         => $r['diskon'],
                    'promo_id'       => $r['promo']?->id,
                    'total_harga'    => $r['total'],
                    'status'         => 'Terkonfirmasi',
                    'batas_bayar'    => null,
                ]);

                foreach ($r['semuaPaket'] as $p) {
                    $reservasi->item()->create([
                        'paket_id'     => $p->id,
                        'durasi_menit' => $p->durasi_menit,
                        'harga'        => $p->harga,
                    ]);
                }

                foreach ($r['tema'] as $t) {
                    ReservasiTema::create([
                        'reservasi_id' => $reservasi->id,
                        'tema_id'      => $t['tema']->id,
                        'harga'        => $t['harga'],
                    ]);
                }

                foreach ($r['addon'] as $a) {
                    ReservasiAddon::create([
                        'reservasi_id' => $reservasi->id,
                        'addon_id'     => $a['addon']->id,
                        'jumlah'       => $a['jumlah'],
                        'harga'        => $a['harga'],
                    ]);
                }

                Pembayaran::create([
                    'reservasi_id' => $reservasi->id,
                    'admin_id'     => $request->user()->id,
                    'kanal'        => 'kasir',
                    'metode'       => $data['metode'],
                    'jumlah'       => $r['total'],
                    'status'       => 'Berhasil',
                    'dibayar_pada' => now(),
                ]);

                return $reservasi;
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->withErrors(['jam_mulai' => $e->getMessage()]);
        }

        return redirect()->route('admin.registrasi.nota', $reservasi)
            ->with('uang_diterima', (float) $data['uang_diterima'])
            ->with('password_baru', $passwordBaru);
    }

    // Nota yang bisa dicetak (password akun baru hanya tampil sekali)
    public function nota(Reservasi $reservasi)
    {
        $reservasi->load(['pelanggan', 'paket', 'fotografer', 'ruang', 'item.paket', 'pembayaran.admin']);
        $bayar      = $reservasi->pembayaran->where('status', 'Berhasil')->last();
        $akun       = $reservasi->pelanggan?->pengguna_id ? User::find($reservasi->pelanggan->pengguna_id) : null;
        $temaDipilih  = ReservasiTema::with('tema')->where('reservasi_id', $reservasi->id)->get();
        $addonDipilih = ReservasiAddon::with('addon')->where('reservasi_id', $reservasi->id)->get();

        return view('admin.registrasi-nota', compact('reservasi', 'bayar', 'akun', 'temaDipilih', 'addonDipilih'));
    }
}
