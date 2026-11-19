<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GajiBulanan;
use App\Models\Pembayaran;
use App\Models\ProfilStudio;
use App\Models\Reservasi;
use Carbon\Carbon;
use Illuminate\Http\Request;

class LaporanKeuanganController extends Controller
{
    // Mengumpulkan semua data laporan keuangan untuk periode yang dipilih
    private function data(Request $request): array
    {
        $dari   = $request->filled('dari') ? Carbon::parse($request->dari)->startOfDay() : now()->startOfMonth();
        $sampai = $request->filled('sampai') ? Carbon::parse($request->sampai)->endOfDay() : now()->endOfMonth();
        if ($sampai->lt($dari)) {
            [$dari, $sampai] = [$sampai->copy()->startOfDay(), $dari->copy()->endOfDay()];
        }
        $tglDari   = $dari->toDateString();
        $tglSampai = $sampai->toDateString();

        // Transaksi berhasil pada periode
        $transaksi = Pembayaran::with(['reservasi.pelanggan', 'reservasi.paket'])
            ->where('status', 'Berhasil')
            ->whereBetween('dibayar_pada', [$dari, $sampai])
            ->orderBy('dibayar_pada')
            ->get();

        // Uang yang dikembalikan ke pelanggan (batal / tidak hadir) pada periode
        $pengembalian = Reservasi::with(['pelanggan', 'paket'])
            ->where('pengembalian', '>', 0)
            ->whereBetween('dikembalikan_pada', [$dari, $sampai])
            ->orderBy('dikembalikan_pada')
            ->get();

        $total   = (float) $transaksi->sum('jumlah');
        $kembali = (float) $pengembalian->sum('pengembalian');

        // Gaji fotografer: per sesi (dari reservasi Selesai) + gaji tetap bulanan yang dibayar
        $gaji  = (float) Reservasi::where('status', 'Selesai')
            ->whereNotNull('gaji')
            ->whereBetween('tanggal', [$tglDari, $tglSampai])
            ->sum('gaji');
        $gaji += (float) GajiBulanan::whereBetween('periode', [$dari->format('Y-m'), $sampai->format('Y-m')])
            ->whereNotNull('dibayar_pada')
            ->sum('jumlah');

        $ringkasan = [
            'total'  => $total,
            'online' => (float) $transaksi->where('kanal', 'online')->sum('jumlah'),
            'kasir'  => (float) $transaksi->where('kanal', 'kasir')->sum('jumlah'),
            'jumlah' => $transaksi->count(),
            'kembali'=> $kembali,
            'gaji'   => $gaji,
            'bersih' => $total - $kembali - $gaji,
            'batal'  => Reservasi::whereIn('status', ['Dibatalkan', 'Tidak Hadir'])->whereBetween('tanggal', [$tglDari, $tglSampai])->count(),
        ];

        // Paket terlaris
        $terlaris = Reservasi::selectRaw('paket_id, COUNT(*) as jumlah')
            ->whereNotIn('status', ['Dibatalkan', 'Tidak Hadir', 'Kedaluwarsa'])
            ->whereBetween('tanggal', [$tglDari, $tglSampai])
            ->groupBy('paket_id')
            ->orderByDesc('jumlah')
            ->with('paket')
            ->limit(5)
            ->get();

        // Grafik pendapatan per bulan (tahun dari tanggal "sampai")
        $tahun = $sampai->year;
        $grafikLabel = [];
        $grafikNilai = [];
        for ($b = 1; $b <= 12; $b++) {
            $awalBulan = Carbon::create($tahun, $b, 1)->startOfMonth();
            $grafikLabel[] = $awalBulan->translatedFormat('M');
            $akhirBulan = $awalBulan->copy()->endOfMonth();
            $grafikNilai[] = (float) Pembayaran::where('status', 'Berhasil')
                ->whereBetween('dibayar_pada', [$awalBulan, $akhirBulan])
                ->sum('jumlah')
                - (float) Reservasi::whereBetween('dikembalikan_pada', [$awalBulan, $akhirBulan])->sum('pengembalian');
        }

        return compact('dari', 'sampai', 'transaksi', 'pengembalian', 'ringkasan', 'terlaris', 'tahun', 'grafikLabel', 'grafikNilai');
    }

    public function index(Request $request)
    {
        return view('admin.laporan-keuangan', $this->data($request));
    }

    // Halaman siap cetak (bisa disimpan sebagai PDF dari jendela cetak)
    public function cetak(Request $request)
    {
        $data = $this->data($request);
        $data['studio'] = ProfilStudio::ambilProfil();

        return view('admin.laporan-keuangan-cetak', $data);
    }

    // Unduh Excel (format CSV, langsung terbuka di Microsoft Excel)
    public function excel(Request $request)
    {
        $d = $this->data($request);
        $nama = 'laporan-keuangan-'.$d['dari']->format('Ymd').'-'.$d['sampai']->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($d) {
            $f = fopen('php://output', 'w');
            fwrite($f, "\xEF\xBB\xBF"); // agar huruf terbaca benar di Excel

            fputcsv($f, ['Laporan Keuangan'], ';');
            fputcsv($f, ['Periode', $d['dari']->format('d/m/Y').' - '.$d['sampai']->format('d/m/Y')], ';');
            fputcsv($f, [], ';');
            fputcsv($f, ['Total Pendapatan', $d['ringkasan']['total']], ';');
            fputcsv($f, ['Pendapatan Online', $d['ringkasan']['online']], ';');
            fputcsv($f, ['Pendapatan di Studio', $d['ringkasan']['kasir']], ';');
            fputcsv($f, ['Uang Dikembalikan', $d['ringkasan']['kembali']], ';');
            fputcsv($f, ['Gaji Fotografer', $d['ringkasan']['gaji']], ';');
            fputcsv($f, ['Pendapatan Bersih', $d['ringkasan']['bersih']], ';');
            fputcsv($f, ['Batal / Tidak Hadir', $d['ringkasan']['batal']], ';');
            fputcsv($f, [], ';');

            fputcsv($f, ['No', 'Waktu Bayar', 'Kode', 'Pelanggan', 'Paket', 'Bayar Lewat', 'Metode', 'Jumlah'], ';');
            foreach ($d['transaksi'] as $i => $t) {
                fputcsv($f, [
                    $i + 1,
                    Carbon::parse($t->dibayar_pada)->format('d/m/Y H:i'),
                    $t->reservasi->kode_reservasi ?? '-',
                    $t->reservasi->pelanggan->nama ?? '-',
                    $t->reservasi->paket->nama_paket ?? '-',
                    $t->kanal === 'online' ? 'Online' : 'Di Studio',
                    $t->metode,
                    (float) $t->jumlah,
                ], ';');
            }

            if ($d['pengembalian']->isNotEmpty()) {
                fputcsv($f, [], ';');
                fputcsv($f, ['Pengembalian Uang'], ';');
                fputcsv($f, ['No', 'Waktu Dikembalikan', 'Kode', 'Pelanggan', 'Status', 'Jumlah'], ';');
                foreach ($d['pengembalian'] as $i => $r) {
                    fputcsv($f, [
                        $i + 1,
                        $r->dikembalikan_pada->format('d/m/Y H:i'),
                        $r->kode_reservasi,
                        $r->pelanggan->nama ?? '-',
                        $r->status,
                        (float) $r->pengembalian,
                    ], ';');
                }
            }
            fclose($f);
        }, $nama, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}