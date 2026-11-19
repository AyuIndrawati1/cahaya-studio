<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Galeri;
use App\Models\Pembayaran;
use App\Models\ProfilStudio;
use App\Models\Reservasi;
use App\Services\JadwalService;

class DashboardController extends Controller
{
    // Link WhatsApp ke pelanggan dengan isi pesan
    private function linkWa(?string $noWa, string $teks): ?string
    {
        $no = preg_replace('/\D/', '', (string) $noWa);
        if ($no === '') {
            return null;
        }
        if (str_starts_with($no, '0')) {
            $no = '62'.substr($no, 1);
        }

        return 'https://wa.me/'.$no.'?text='.rawurlencode($teks);
    }

    public function index(JadwalService $jadwal)
    {
        Reservasi::batalkanKedaluwarsa();

        $hariIni = today()->toDateString();
        $tidakDihitung = ['Dibatalkan', 'Kedaluwarsa', 'Tidak Hadir'];
        $studio = ProfilStudio::ambilProfil()?->nama_studio ?? 'Cahaya Studio';

        // ===== Kartu ringkasan =====
        $ringkasan = [
            'reservasi_hari_ini' => Reservasi::whereDate('tanggal', $hariIni)->whereNotIn('status', $tidakDihitung)->count(),
            'reservasi_bulan'    => Reservasi::whereBetween('tanggal', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
                                        ->whereNotIn('status', $tidakDihitung)->count(),
            'menunggu_bayar'     => Reservasi::where('status', 'Menunggu Pembayaran')->count(),
            'galeri_aktif'       => Galeri::where('status_pengerjaan', 'Terkirim')->where('aktif_sampai', '>', now())->count(),
            'pendapatan_bulan'   => Pembayaran::where('status', 'Berhasil')
                                        ->whereBetween('dibayar_pada', [now()->startOfMonth(), now()->endOfMonth()])
                                        ->sum('jumlah'),
        ];

        // ===== Grafik pendapatan 6 bulan terakhir =====
        $grafikLabel = [];
        $grafikNilai = [];
        for ($i = 5; $i >= 0; $i--) {
            $bulan = now()->startOfMonth()->subMonths($i);
            $grafikLabel[] = $bulan->translatedFormat('M Y');
            $grafikNilai[] = (float) Pembayaran::where('status', 'Berhasil')
                ->whereBetween('dibayar_pada', [$bulan->copy()->startOfMonth(), $bulan->copy()->endOfMonth()])
                ->sum('jumlah');
        }

        // ===== Jadwal hari ini =====
        $jadwalHariIni = Reservasi::with(['pelanggan', 'paket', 'fotografer'])
            ->whereDate('tanggal', $hariIni)
            ->whereNotIn('status', $tidakDihitung)
            ->orderBy('jam_mulai')
            ->get();

        // ===== Pengingat H-1: pelanggan yang foto besok =====
        $besok = Reservasi::with(['pelanggan', 'paket', 'pembayaran'])
            ->whereDate('tanggal', today()->addDay()->toDateString())
            ->where('status', 'Terkonfirmasi')
            ->orderBy('jam_mulai')
            ->get()
            ->each(function ($r) use ($studio) {
                $sisa = $r->sisaTagihan();
                $r->linkPengingat = $this->linkWa($r->pelanggan->no_wa,
                    "Halo {$r->pelanggan->nama}, mengingatkan jadwal foto kamu di {$studio} besok, "
                    .$r->tanggal->translatedFormat('l, d F Y').' pukul '.substr($r->jam_mulai, 0, 5).' WIB '
                    ."({$r->paket->nama_paket}, kode {$r->kode_reservasi}). Mohon datang 10 menit lebih awal ya."
                    .($sisa > 0 ? ' Sisa pembayaran Rp'.number_format($sisa, 0, ',', '.').' dilunasi di studio.' : '')
                    .' Sampai jumpa!');
            });

        // ===== Follow-up: pesanan batal / kedaluwarsa 14 hari terakhir yang belum dihubungi =====
        $followUp = Reservasi::with(['pelanggan', 'paket'])
            ->whereIn('status', ['Dibatalkan', 'Kedaluwarsa'])
            ->whereNull('difollowup_pada')
            ->where('updated_at', '>=', now()->subDays(14))
            ->latest('updated_at')
            ->limit(6)
            ->get()
            ->each(function ($r) use ($studio) {
                $r->linkFollowUp = $this->linkWa($r->pelanggan->no_wa,
                    "Halo {$r->pelanggan->nama}, kami dari {$studio}. Pesanan {$r->paket->nama_paket} ({$r->kode_reservasi}) "
                    .'belum terselesaikan. Apakah ada kendala? Jadwal lain masih tersedia, kami siap membantu memesankan ulang. Terima kasih.');
            });

        // ===== Perlu perhatian =====
        $tanpaFotografer = Reservasi::with(['pelanggan', 'paket'])
            ->where('status', 'Terkonfirmasi')
            ->whereNull('fotografer_id')
            ->whereHas('paket', fn ($q) => $q->where('butuh_fotografer', true))
            ->whereDate('tanggal', '>=', $hariIni)
            ->orderBy('tanggal')
            ->orderBy('jam_mulai')
            ->limit(5)
            ->get();

        $galeriSiap = Galeri::with('reservasi.pelanggan')
            ->where('status_pengerjaan', 'Siap Dikirim')
            ->latest('updated_at')
            ->limit(5)
            ->get();

        // Daftar tunggu yang jadwalnya sekarang sudah kosong
        $tungguKosong = ReservasiController::daftarTunggu($jadwal)
            ->filter(fn ($w) => $w->kosong && $w->status === 'Menunggu')->count();

        return view('admin.dashboard', compact(
            'ringkasan', 'grafikLabel', 'grafikNilai', 'jadwalHariIni', 'besok', 'followUp', 'tanpaFotografer', 'galeriSiap', 'tungguKosong'
        ));
    }
}
