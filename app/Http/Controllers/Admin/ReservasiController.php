<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DaftarTunggu;
use App\Models\Paket;
use App\Models\Pembayaran;
use App\Models\Pengaturan;
use App\Models\ProfilStudio;
use App\Models\Reservasi;
use App\Services\FotograferService;
use App\Services\JadwalService;
use App\Services\RincianPesananService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReservasiController extends Controller
{
    const STATUS = ['Menunggu Pembayaran', 'Terkonfirmasi', 'Selesai', 'Dibatalkan', 'Kedaluwarsa', 'Tidak Hadir'];
    const STATUS_BATAL = ['Dibatalkan', 'Kedaluwarsa', 'Tidak Hadir'];

    // Tab daftar reservasi: kode => [judul, ikon]
    const TAB = [
        'hari-ini'    => ['Hari Ini', 'bi-sun'],
        'akan-datang' => ['Akan Datang', 'bi-calendar-event'],
        'menunggu'    => ['Menunggu Bayar', 'bi-hourglass-split'],
        'selesai'     => ['Selesai', 'bi-check2-circle'],
        'batal'       => ['Batal / Tidak Hadir', 'bi-x-circle'],
        'semua'       => ['Semua', 'bi-list-ul'],
    ];

    // Saring query sesuai tab
    private function saringTab($query, string $tab)
    {
        $hariIni = today()->toDateString();

        return match ($tab) {
            'hari-ini'    => $query->whereDate('tanggal', $hariIni)->whereNotIn('status', self::STATUS_BATAL),
            'akan-datang' => $query->whereDate('tanggal', '>', $hariIni)->where('status', 'Terkonfirmasi'),
            'menunggu'    => $query->where('status', 'Menunggu Pembayaran'),
            'selesai'     => $query->where('status', 'Selesai'),
            'batal'       => $query->whereIn('status', self::STATUS_BATAL),
            default       => $query,
        };
    }

    // Daftar tunggu + jam yang sudah kosong + pesan WhatsApp siap kirim
    public static function daftarTunggu(JadwalService $jadwal, bool $semua = false)
    {
        $studio = ProfilStudio::ambilProfil()?->nama_studio ?? 'Cahaya Studio';

        return DaftarTunggu::with(['pelanggan', 'paket'])
            ->when(! $semua, fn ($q) => $q->masihMenunggu())
            ->orderBy('tanggal')->orderBy('jam')->orderBy('created_at')
            ->get()
            ->each(function ($w) use ($jadwal, $studio) {
                $w->kosong = $w->jamKosong($jadwal);

                $no = preg_replace('/\D/', '', (string) $w->pelanggan?->no_wa);
                $no = str_starts_with($no, '0') ? '62'.substr($no, 1) : $no;
                $teks = "Halo {$w->pelanggan?->nama}, kabar baik dari {$studio}! Jadwal {$w->paket?->nama_paket} pada "
                    .$w->tanggal->translatedFormat('l, d F Y')
                    .($w->kosong ? ' jam '.implode(' / ', $w->kosong) : '')
                    .' sekarang tersedia. Silakan pesan lewat website sebelum diambil orang lain ya: '.route('paket.index');
                $w->linkWa = $no ? 'https://wa.me/'.$no.'?text='.rawurlencode($teks) : null;
            });
    }

    public function index(Request $request, FotograferService $fotografer, JadwalService $jadwal)
    {
        Reservasi::batalkanKedaluwarsa();

        $tab = array_key_exists($request->tab, self::TAB) ? $request->tab : 'hari-ini';

        // Jumlah per tab
        $jumlah = collect(self::TAB)->keys()->mapWithKeys(fn ($k) => [$k => $this->saringTab(Reservasi::query(), $k)->count()]);

        $daftar = $this->saringTab(Reservasi::with(['pelanggan', 'paket', 'fotografer', 'pembayaran']), $tab)
            ->when($request->cari, fn ($q, $cari) => $q->where(fn ($w) =>
                $w->where('kode_reservasi', 'like', "%$cari%")
                  ->orWhereHas('pelanggan', fn ($p) => $p->where('nama', 'like', "%$cari%"))))
            ->when($request->tanggal, fn ($q, $tgl) => $q->whereDate('tanggal', $tgl))
            ->when(in_array($tab, ['hari-ini', 'akan-datang']), fn ($q) => $q->orderBy('tanggal')->orderBy('jam_mulai'),
                fn ($q) => $q->orderByDesc('tanggal')->orderByDesc('jam_mulai'))
            ->paginate(15)
            ->withQueryString();

        // Fotografer yang bisa ditugaskan untuk setiap reservasi
        $daftar->getCollection()->each(function ($r) use ($fotografer) {
            $r->pilihanFotografer = $fotografer->daftar($r->tanggal->toDateString(), $r->jam_mulai, $r->jam_selesai, $r->id);
        });

        return view('admin.reservasi', [
            'daftar'    => $daftar,
            'tab'       => $tab,
            'daftarTab' => self::TAB,
            'jumlah'    => $jumlah,
            'toleransi' => Pengaturan::angka('toleransi_tidak_hadir_menit', 15),
            // Kotak Daftar Tunggu (terpisah dari tab reservasi)
            'daftarTunggu' => self::daftarTunggu($jadwal),
        ]);
    }

    public function detail(Reservasi $reservasi, JadwalService $jadwal, FotograferService $fotografer)
    {
        $reservasi->load(['pelanggan', 'paket', 'fotografer', 'ruang', 'pembayaran.admin', 'item.paket', 'tema.tema', 'addon.addon']);

        // Pilihan paket pengganti (untuk tambah waktu) beserta keterangan bisa / tidaknya
        $pilihanPaket = collect();
        if ($reservasi->status === 'Terkonfirmasi' && $reservasi->paket) {
            $pilihanPaket = $this->paketPengganti($reservasi)->map(function ($p) use ($reservasi, $jadwal, $fotografer) {
                $hasil = $this->hitungGantiPaket($reservasi, $p, $jadwal, $fotografer);

                return ['paket' => $p, 'selisih' => $hasil['selisih'], 'alasan' => $hasil['alasan']];
            });
        }

        return view('admin.reservasi-detail', [
            'r'            => $reservasi,
            'status'       => self::STATUS,
            'pilihanPaket' => $pilihanPaket,
        ]);
    }

    // Paket yang boleh dipilih saat ganti paket: kategori sama, aktif, durasinya lebih lama, harganya tidak lebih murah
    // (contoh: Self Studio Basic -> Self Studio Standart / Premium)
    private function paketPengganti(Reservasi $reservasi)
    {
        $lama = $reservasi->paket;

        return Paket::aktif()
            ->where('kategori', $lama->kategori)
            ->where('id', '!=', $lama->id)
            ->where('durasi_menit', '>', $lama->durasi_menit)
            ->where('harga', '>=', $lama->harga)
            ->orderBy('durasi_menit')->orderBy('harga')
            ->get();
    }

    // Hitung hasil ganti paket: durasi, jam selesai, harga baru, dan alasan jika tidak bisa
    private function hitungGantiPaket(Reservasi $reservasi, Paket $baru, JadwalService $jadwal, FotograferService $fotografer): array
    {
        $lama     = $reservasi->paket;
        $interval = $jadwal->interval();

        // Durasi baru = durasi semua paket dengan paket utama diganti (dibulatkan ke kelipatan slot)
        $menitLama = $reservasi->item->isNotEmpty() ? (int) $reservasi->item->sum('durasi_menit') : (int) $lama->durasi_menit;
        $menitBaru = $menitLama - (int) $lama->durasi_menit + (int) $baru->durasi_menit;
        $lebih     = max(0, (int) $reservasi->durasi_menit - (int) (ceil($menitLama / $interval) * $interval)); // waktu tambahan lama (data lama)
        $durasi    = (int) (ceil($menitBaru / $interval) * $interval) + $lebih;
        $selesai   = Carbon::parse($reservasi->jam_mulai)->addMinutes($durasi)->format('H:i');

        // Harga baru: harga paket utama diganti, biaya orang dihitung ulang
        $biayaOrang = app(RincianPesananService::class)->biayaOrang($baru, max(1, (int) $reservasi->jumlah_orang));
        $subtotal   = (float) $reservasi->subtotal - (float) $lama->harga + (float) $baru->harga;
        $total      = max(0, $subtotal + (float) $reservasi->biaya_tambahan + (float) $reservasi->biaya_tema
                        + (float) $reservasi->biaya_addon + (float) ($biayaOrang ?? 0) - (float) $reservasi->diskon);

        $alasan = $jadwal->cekPerpanjang($reservasi, $selesai);
        if (! $alasan && $biayaOrang === null) {
            $alasan = 'Paket ini maksimal '.$baru->maks_orang.' orang.';
        }
        if (! $alasan && $reservasi->fotografer_id) {
            $alasan = $fotografer->cekPenugasan($reservasi->fotografer_id, $reservasi->tanggal->toDateString(),
                substr($reservasi->jam_mulai, 0, 5), $selesai, $reservasi->id);
        }

        return [
            'durasi'     => $durasi,
            'selesai'    => $selesai,
            'subtotal'   => $subtotal,
            'biayaOrang' => (float) ($biayaOrang ?? 0),
            'total'      => $total,
            'selisih'    => $total - (float) $reservasi->total_harga,
            'alasan'     => $alasan,
        ];
    }

    // Ganti paket = cara studio menambah waktu sesi.
    // Hanya bisa jika sesudahnya tidak ada antrean. Kekurangan bayar dilunasi lewat tombol Lunasi.
    public function gantiPaket(Request $request, Reservasi $reservasi, JadwalService $jadwal, FotograferService $fotografer)
    {
        $data = $request->validate(['paket_id' => 'required|exists:paket,id'], ['paket_id.required' => 'Pilih paket pengganti.']);

        if ($reservasi->status !== 'Terkonfirmasi') {
            return back()->with('gagal', "Reservasi berstatus {$reservasi->status} tidak bisa ganti paket.");
        }

        $reservasi->load(['paket', 'item']);
        $baru = $this->paketPengganti($reservasi)->firstWhere('id', (int) $data['paket_id']);
        if (! $baru) {
            return back()->with('gagal', 'Paket tersebut tidak bisa dipilih. Pilih paket yang waktunya lebih lama.');
        }

        try {
            $hasil = DB::transaction(function () use ($reservasi, $baru, $jadwal, $fotografer) {
                $jadwal->kunciJadwal(); // periksa ulang tepat sebelum menyimpan (anti bentrok)
                $hasil = $this->hitungGantiPaket($reservasi, $baru, $jadwal, $fotografer);
                if ($hasil['alasan']) {
                    throw new \RuntimeException('Tidak bisa ganti paket: '.$hasil['alasan']);
                }

                $lama    = $reservasi->paket;
                $catatan = trim(($reservasi->catatan ? $reservasi->catatan."\n" : '')
                    .'Ganti paket '.now()->format('d/m H:i').': '.$lama->nama_paket.' ('.$lama->durasi_menit.' mnt) → '
                    .$baru->nama_paket.' ('.$baru->durasi_menit.' mnt).');

                // Paket utama di daftar item ikut diganti
                $item = $reservasi->item->firstWhere('paket_id', $lama->id);
                $item?->update(['paket_id' => $baru->id, 'durasi_menit' => $baru->durasi_menit, 'harga' => $baru->harga]);

                $reservasi->update([
                    'paket_id'     => $baru->id,
                    'durasi_menit' => $hasil['durasi'],
                    'jam_selesai'  => $hasil['selesai'],
                    'subtotal'     => $hasil['subtotal'],
                    'biaya_orang'  => $hasil['biayaOrang'],
                    'total_harga'  => $hasil['total'],
                    'catatan'      => $catatan,
                ]);

                return $hasil;
            });
        } catch (\RuntimeException $e) {
            return back()->with('gagal', $e->getMessage());
        }

        $sisa = $reservasi->fresh()->sisaTagihan();

        return back()->with('sukses', "{$reservasi->kode_reservasi} diganti ke paket {$baru->nama_paket}. Sesi selesai jam {$hasil['selesai']}."
            .($sisa > 0 ? ' Kekurangan bayar Rp'.number_format($sisa, 0, ',', '.').', klik Catat Pelunasan.' : ''));
    }

    public function tugaskan(Request $request, Reservasi $reservasi, FotograferService $fotografer)
    {
        $request->validate(['fotografer_id' => 'nullable|exists:pengguna,id']);

        $galat = $fotografer->cekPenugasan(
            $request->fotografer_id ? (int) $request->fotografer_id : null,
            $reservasi->tanggal->toDateString(), $reservasi->jam_mulai, $reservasi->jam_selesai, $reservasi->id
        );
        if ($galat) {
            return back()->withErrors(['fotografer' => $galat]);
        }

        $reservasi->update(['fotografer_id' => $request->fotografer_id ?: null]);

        return back()->with('sukses', "Fotografer untuk {$reservasi->kode_reservasi} berhasil disimpan.");
    }

    // Ubah status manual (dari halaman detail)
    public function ubahStatus(Request $request, Reservasi $reservasi)
    {
        $request->validate(['status' => 'required|in:' . implode(',', self::STATUS)]);

        $data = ['status' => $request->status];
        if (in_array($request->status, self::STATUS_BATAL) && ! $reservasi->dibatalkan_pada) {
            $data['dibatalkan_pada'] = now();
        }
        $reservasi->update($data);

        return back()->with('sukses', "Status {$reservasi->kode_reservasi} diubah menjadi {$request->status}.");
    }

    // Pelanggan datang ke studio
    public function checkin(Reservasi $reservasi)
    {
        if ($reservasi->status !== 'Terkonfirmasi') {
            return back()->with('gagal', 'Hanya reservasi Terkonfirmasi yang bisa check-in.');
        }

        $reservasi->update(['checkin_pada' => now()]);
        $sisa = $reservasi->sisaTagihan();

        return back()->with('sukses', "{$reservasi->kode_reservasi} sudah check-in."
            . ($sisa > 0 ? ' Sisa pembayaran Rp' . number_format($sisa, 0, ',', '.') . ' — klik Lunasi.' : ''));
    }

    // Pelunasan sisa pembayaran di studio
    public function lunasi(Request $request, Reservasi $reservasi)
    {
        $data = $request->validate([
            'metode' => 'required|in:Tunai,QRIS,Transfer',
        ], ['metode.required' => 'Pilih metode pelunasan.']);

        if (! in_array($reservasi->status, ['Terkonfirmasi', 'Selesai'])) {
            return back()->with('gagal', "Reservasi berstatus {$reservasi->status} tidak bisa dilunasi.");
        }

        $sisa = $reservasi->sisaTagihan();
        if ($sisa <= 0) {
            return back()->with('gagal', 'Reservasi ini sudah lunas.');
        }

        Pembayaran::create([
            'reservasi_id' => $reservasi->id,
            'admin_id'     => $request->user()->id,
            'kanal'        => 'kasir',
            'metode'       => $data['metode'],
            'jumlah'       => $sisa,
            'status'       => 'Berhasil',
            'dibayar_pada' => now(),
        ]);

        return back()->with('sukses', "Pelunasan {$reservasi->kode_reservasi} sebesar Rp" . number_format($sisa, 0, ',', '.') . ' tercatat. Status: LUNAS.');
    }

    // Pelanggan tidak datang (lewat toleransi) -> uang dikembalikan sesuai persen pengembalian
    public function tidakHadir(Reservasi $reservasi)
    {
        if ($reservasi->status !== 'Terkonfirmasi' || $reservasi->checkin_pada) {
            return back()->with('gagal', 'Reservasi ini tidak bisa ditandai tidak hadir.');
        }

        $kembali = $reservasi->hitungPengembalian();
        $reservasi->forceFill([
            'status'          => 'Tidak Hadir',
            'dibatalkan_pada' => now(),
            'alasan_batal'    => 'Pelanggan tidak hadir (melewati toleransi '.Pengaturan::angka('toleransi_tidak_hadir_menit', 15).' menit).',
            'pengembalian'    => $kembali,
        ])->save();

        return back()->with('sukses', "{$reservasi->kode_reservasi} ditandai Tidak Hadir. Jadwalnya dibuka kembali."
            .($kembali > 0 ? ' Uang yang perlu dikembalikan: Rp'.number_format($kembali, 0, ',', '.').'.' : ''));
    }

    // Pembatalan oleh admin (atas permintaan pelanggan) -> uang dikembalikan sesuai persen pengembalian
    public function batalkan(Request $request, Reservasi $reservasi)
    {
        $data = $request->validate(['alasan_batal' => 'nullable|string|max:255']);

        if (! in_array($reservasi->status, ['Menunggu Pembayaran', 'Terkonfirmasi'])) {
            return back()->with('gagal', 'Reservasi ini tidak bisa dibatalkan.');
        }

        $kembali = $reservasi->hitungPengembalian();
        $reservasi->forceFill([
            'status'          => 'Dibatalkan',
            'dibatalkan_pada' => now(),
            'alasan_batal'    => $data['alasan_batal'] ?: 'Dibatalkan oleh admin',
            'pengembalian'    => $kembali,
        ])->save();

        return back()->with('sukses', "{$reservasi->kode_reservasi} dibatalkan."
            .($kembali > 0 ? ' Uang yang perlu dikembalikan: Rp'.number_format($kembali, 0, ',', '.').'.' : ''));
    }

    // Admin sudah mengembalikan uang ke pelanggan (tunai / transfer)
    public function kembalikan(Reservasi $reservasi)
    {
        if ($reservasi->pengembalian <= 0 || $reservasi->dikembalikan_pada) {
            return back()->with('gagal', 'Tidak ada uang yang perlu dikembalikan.');
        }

        $reservasi->forceFill(['dikembalikan_pada' => now()])->save();

        return back()->with('sukses', 'Pengembalian Rp'.number_format($reservasi->pengembalian, 0, ',', '.')." untuk {$reservasi->kode_reservasi} dicatat sudah diberikan.");
    }

    // Ubah status daftar tunggu (Dihubungi / Selesai / Batal)
    public function statusTunggu(Request $request, DaftarTunggu $daftarTunggu)
    {
        $data = $request->validate(['status' => 'required|in:Menunggu,Dihubungi,Selesai,Batal']);

        $daftarTunggu->update($data + ($data['status'] === 'Dihubungi' ? ['dihubungi_pada' => now()] : []));

        return back()->with('sukses', 'Daftar tunggu '.$daftarTunggu->pelanggan?->nama.' ditandai '.$data['status'].'.');
    }

    // Tandai pesanan batal/kedaluwarsa sudah dihubungi kembali
    public function followup(Reservasi $reservasi)
    {
        $reservasi->update(['difollowup_pada' => now()]);

        return back()->with('sukses', "{$reservasi->kode_reservasi} ditandai sudah di-follow-up.");
    }

    public function jadwalUlang(Request $request, Reservasi $reservasi, JadwalService $jadwal, FotograferService $fotografer)
    {
        $data = $request->validate([
            'tanggal'   => 'required|date|after_or_equal:today',
            'jam_mulai' => 'required|date_format:H:i',
        ], [
            'tanggal.after_or_equal' => 'Tanggal baru tidak boleh yang sudah lewat.',
            'jam_mulai.required'     => 'Jam mulai baru wajib dipilih.',
        ]);

        // Durasi mengikuti pesanan (bisa gabungan beberapa paket)
        $durasi = (int) $reservasi->durasi_menit ?: $reservasi->paket;

        // 1. Cek bentrok jadwal studio (reservasi ini sendiri diabaikan)
        if (! $jadwal->tersedia($durasi, $data['tanggal'], $data['jam_mulai'], $reservasi->id)) {
            return back()->withInput()->withErrors(['jam_mulai' => 'Jadwal bentrok. Jam tersebut sudah terisi, silakan pilih jam lain.']);
        }

        $jamSelesai = $jadwal->jamSelesai($durasi, $data['jam_mulai']);
        $perubahan  = ['tanggal' => $data['tanggal'], 'jam_mulai' => $data['jam_mulai'], 'jam_selesai' => $jamSelesai, 'checkin_pada' => null];
        $pesan      = "Jadwal {$reservasi->kode_reservasi} berhasil dipindah (reschedule).";

        // 2. Cek fotografer: jika tidak bisa di jadwal baru, penugasan dikosongkan
        if ($reservasi->fotografer_id) {
            $galat = $fotografer->cekPenugasan($reservasi->fotografer_id, $data['tanggal'], $data['jam_mulai'], $jamSelesai, $reservasi->id);
            if ($galat) {
                $perubahan['fotografer_id'] = null;
                $pesan .= " Catatan: {$galat} Penugasan fotografer dikosongkan, silakan pilih fotografer lain.";
            }
        }

        $reservasi->update($perubahan);

        return back()->with('sukses', $pesan);
    }

    // Daftar fotografer untuk tanggal & jam tertentu (dipakai halaman Registrasi)
    public function fotograferTersedia(Request $request, JadwalService $jadwal, FotograferService $fotografer)
    {
        $request->validate([
            'tanggal'   => 'required|date',
            'jam_mulai' => 'required|date_format:H:i',
            'paket_id'  => 'required|exists:paket,id',
        ]);

        $paket   = Paket::findOrFail($request->paket_id);
        $selesai = $jadwal->jamSelesai($paket, $request->jam_mulai);

        return response()->json(
            $fotografer->daftar($request->tanggal, $request->jam_mulai, $selesai, $request->integer('abaikan') ?: null)->values()
        );
    }
}
