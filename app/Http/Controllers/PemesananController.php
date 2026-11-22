<?php

namespace App\Http\Controllers;

use App\Models\Addon;
use App\Models\Paket;
use App\Models\Pengaturan;
use App\Models\Reservasi;
use App\Services\JadwalService;
use App\Services\RincianPesananService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PemesananController extends Controller
{
    public function __construct(private RincianPesananService $rincian)
    {
    }

    private function rincianDari(Request $request, Paket $paket): array
    {
        return $this->rincian->hitung(
            $paket,
            (array) $request->input('tambahan', []),
            $request->integer('durasi') ?: null,
            (array) $request->input('tema', []),
            (array) $request->input('addon', []),
            max(1, $request->integer('jumlah_orang', 1))
        );
    }

    // Data pesanan yang dibawa saat pindah langkah (lewat alamat halaman)
    private function bawa(array $r, Request $request, bool $denganJam = true): array
    {
        return array_filter([
            'tanggal'   => $request->input('tanggal'),
            'jam_mulai' => $denganJam ? $request->input('jam_mulai') : null,
            'durasi'    => $r['durasi'],
            'tambahan'  => $r['tambahanIds'],
            'tema'      => $r['temaIds'],
            'addon'     => $r['addonQty'],
        ], fn ($v) => $v !== null && $v !== []);
    }

    // Aturan isian yang sama untuk semua langkah
    private function aturanJadwal(): array
    {
        return [
            'tanggal'    => 'required|date|after_or_equal:today',
            'jam_mulai'  => 'required|date_format:H:i',
            'durasi'     => 'nullable|integer|min:5|max:600',
            'tambahan'   => 'nullable|array|max:'.RincianPesananService::MAKS_PAKET_TAMBAHAN,
            'tambahan.*' => 'integer|exists:paket,id',
            'tema'       => 'nullable|array|max:10',
            'tema.*'     => 'integer|exists:tema,id',
            'addon'      => 'nullable|array',
            'addon.*'    => 'nullable|integer|min:0|max:20',
        ];
    }

    // Paket lama/nonaktif (misalnya link lama yang tersimpan): arahkan ke daftar paket, bukan halaman 404
    private function paketTidakTersedia()
    {
        return redirect()->route('paket.index')
            ->with('gagal', 'Paket tersebut sudah tidak tersedia. Silakan pilih paket lain di bawah ini.');
    }

    private function kembaliKeJadwal(Paket $paket, array $r, Request $request, string $pesan)
    {
        return redirect()->route('pesan.jadwal', ['paket' => $paket->id] + $this->bawa($r, $request, false))
            ->withErrors(['jam_mulai' => $pesan]);
    }

    // Langkah 1: Pilih Jadwal (+ tambah paket & atur durasi)
    public function pilihJadwal(Request $request, Paket $paket, JadwalService $jadwal)
    {
        if (! $paket->aktif) {
            return $this->paketTidakTersedia();
        }

        return view('pelanggan.pilih-jadwal', [
            'paket'        => $paket,
            'daftarPaket'  => Paket::aktif()->orderBy('harga')->get(),
            'interval'     => $jadwal->interval(),
            'biayaPer15'   => 0, // tambah waktu per menit tidak dipakai (diganti fitur Ganti Paket)
            'maksTambahan' => RincianPesananService::MAKS_PAKET_TAMBAHAN,
            'promo'        => \App\Models\Promo::untukJs(),
            // Pilihan sebelumnya (saat kembali dari langkah berikutnya)
            'awal' => [
                'tanggal'  => $request->query('tanggal'),
                'jam'      => $request->query('jam_mulai'),
                'durasi'   => (int) $request->query('durasi', 0),
                'tambahan' => collect((array) $request->query('tambahan', []))->map(fn ($i) => (int) $i)->values()->all(),
            ],
            'bawaTema'  => collect((array) $request->query('tema', []))->map(fn ($i) => (int) $i)->values()->all(),
            'bawaAddon' => collect((array) $request->query('addon', []))->map(fn ($j) => (int) $j)->filter()->all(),
        ]);
    }

    // Langkah 2: Tema & Add-on
    public function temaAddon(Request $request, Paket $paket, JadwalService $jadwal)
    {
        if (! $paket->aktif) {
            return $this->paketTidakTersedia();
        }
        $request->validate($this->aturanJadwal());

        $r = $this->rincianDari($request, $paket);

        if (! $jadwal->tersedia($r['durasi'], $request->tanggal, $request->jam_mulai)) {
            return $this->kembaliKeJadwal($paket, $r, $request, 'Maaf, jam tersebut baru saja terisi. Silakan pilih jam lain.');
        }

        return view('pelanggan.tema-addon', array_merge($r, [
            'paket'       => $paket,
            'tanggal'     => $request->tanggal,
            'jamMulai'    => $request->jam_mulai,
            'jamSelesai'  => $jadwal->jamSelesai($r['durasi'], $request->jam_mulai),
            'daftarTema'  => $this->rincian->temaTersedia($r['semuaPaket']),
            'daftarAddon' => Addon::aktif()->orderBy('nama')->get(),
            'biayaTema'   => Pengaturan::angka('biaya_tema_tambahan', 10000),
            'maksTema'    => $this->rincian->maksTema(),
            'urlKembali'  => route('pesan.jadwal', ['paket' => $paket->id] + $this->bawa($r, $request)),
        ]));
    }

    // Langkah 3: Data Diri
    public function dataDiri(Request $request, Paket $paket, JadwalService $jadwal)
    {
        if (! $paket->aktif) {
            return $this->paketTidakTersedia();
        }
        $request->validate($this->aturanJadwal());

        $r = $this->rincianDari($request, $paket);

        if (! $jadwal->tersedia($r['durasi'], $request->tanggal, $request->jam_mulai)) {
            return $this->kembaliKeJadwal($paket, $r, $request, 'Maaf, jam tersebut baru saja terisi. Silakan pilih jam lain.');
        }

        if (empty($r['temaIds']) && $this->rincian->temaTersedia($r['semuaPaket'])->isNotEmpty()) {
            return redirect()->route('pesan.tema', ['paket' => $paket->id] + $this->bawa($r, $request))
                ->withErrors(['tema' => 'Pilih tema/background terlebih dahulu.']);
        }

        return view('pelanggan.data-diri', array_merge($r, [
            'paket'      => $paket,
            'user'       => $request->user(),
            'tanggal'    => $request->tanggal,
            'jamMulai'   => $request->jam_mulai,
            'jamSelesai' => $jadwal->jamSelesai($r['durasi'], $request->jam_mulai),
            'batasMenit' => Pengaturan::angka('batas_bayar_menit', 15),
            'urlKembali' => route('pesan.tema', ['paket' => $paket->id] + $this->bawa($r, $request)),
        ]));
    }

    // Simpan reservasi (Menunggu Pembayaran, bayar penuh, batas bayar sesuai Pengaturan)
    public function simpan(Request $request, Paket $paket, JadwalService $jadwal)
    {
        if (! $paket->aktif) {
            return $this->paketTidakTersedia();
        }

        $data = $request->validate(array_merge($this->aturanJadwal(), [
            'jumlah_orang'   => 'required|integer|min:1|max:50',
            'catatan'        => 'nullable|string|max:500',
            'izin_publikasi' => 'nullable|boolean',
        ]), [
            'jumlah_orang.required' => 'Jumlah orang wajib diisi.',
            'jumlah_orang.min'      => 'Jumlah orang minimal 1.',
        ]);

        $r    = $this->rincianDari($request, $paket);
        $user = $request->user();

        if ($r['orangMelebihi']) {
            return back()->withInput()->withErrors([
                'jumlah_orang' => 'Paket '.$paket->nama_paket.' maksimal '.$r['aturanOrang']['maks'].' orang.',
            ]);
        }

        if (empty($r['temaIds']) && $this->rincian->temaTersedia($r['semuaPaket'])->isNotEmpty()) {
            return redirect()->route('pesan.tema', ['paket' => $paket->id] + $this->bawa($r, $request))
                ->withErrors(['tema' => 'Pilih tema/background terlebih dahulu.']);
        }

        try {
            $reservasi = DB::transaction(function () use ($data, $paket, $jadwal, $user, $r) {
                // Kunci jadwal sebentar: jika dua orang menyimpan bersamaan, yang kedua menunggu
                $jadwal->kunciJadwal();

                // Periksa ulang setelah dikunci: cegah dua pelanggan memesan jam yang sama
                if (! $jadwal->tersedia($r['durasi'], $data['tanggal'], $data['jam_mulai'])) {
                    throw new \RuntimeException('Maaf, jam tersebut baru saja dipesan orang lain. Silakan pilih jam lain.');
                }

                $jamSelesai = $jadwal->jamSelesai($r['durasi'], $data['jam_mulai']);

                $pelanggan = $user->pelanggan()->firstOrCreate(
                    ['pengguna_id' => $user->id],
                    ['nama' => $user->nama, 'no_wa' => $user->no_wa ?? '-', 'email' => $user->email]
                );

                // Nama tema juga disimpan ringkas di kolom "latar" agar halaman lama tetap tampil
                $namaTema = $r['tema']->map(fn ($t) => $t['tema']->nama)->implode(', ');

                $reservasi = Reservasi::create([
                    'kode_reservasi' => Reservasi::buatKode(),
                    'pelanggan_id'   => $pelanggan->id,
                    'paket_id'       => $paket->id,
                    'ruang_id'       => $jadwal->ruangTersedia($data['tanggal'], $data['jam_mulai'], $jamSelesai),
                    'fotografer_id'  => null, // dipilih otomatis oleh sistem (jika paket butuh fotografer)
                    'tanggal'        => $data['tanggal'],
                    'jam_mulai'      => $data['jam_mulai'],
                    'jam_selesai'    => $jamSelesai,
                    'durasi_menit'   => $r['durasi'],
                    'jumlah_orang'   => $r['jumlahOrang'],
                    'latar'          => $namaTema !== '' ? Str::limit($namaTema, 50, '') : null,
                    'catatan'        => $data['catatan'] ?? null,
                    'izin_publikasi' => (bool) ($data['izin_publikasi'] ?? false),
                    'sumber'         => 'online',
                    'subtotal'       => $r['subtotal'],
                    'biaya_tambahan' => $r['biayaTambahan'],
                    'biaya_tema'     => $r['biayaTema'],
                    'biaya_addon'    => $r['biayaAddon'],
                    'biaya_orang'    => $r['biayaOrang'],
                    'diskon'         => $r['diskon'],
                    'promo_id'       => $r['promo']?->id,
                    'total_harga'    => $r['total'],
                    'status'         => 'Menunggu Pembayaran',
                    'batas_bayar'    => now()->addMinutes(Pengaturan::angka('batas_bayar_menit', 15)),
                ]);

                // Simpan daftar paket, tema, dan add-on di dalam pesanan
                foreach ($r['semuaPaket'] as $p) {
                    $reservasi->item()->create([
                        'paket_id'     => $p->id,
                        'durasi_menit' => $p->durasi_menit,
                        'harga'        => $p->harga,
                    ]);
                }
                foreach ($r['tema'] as $t) {
                    $reservasi->tema()->create(['tema_id' => $t['tema']->id, 'harga' => $t['harga']]);
                }
                foreach ($r['addon'] as $a) {
                    $reservasi->addon()->create(['addon_id' => $a['addon']->id, 'jumlah' => $a['jumlah'], 'harga' => $a['harga']]);
                }

                return $reservasi;
            });
        } catch (\RuntimeException $e) {
            return $this->kembaliKeJadwal($paket, $r, $request, $e->getMessage());
        }

        return redirect()->route('bayar.show', $reservasi);
    }
}
