<?php

namespace App\Http\Controllers\Fotografer;

use App\Http\Controllers\Controller;
use App\Models\GajiBulanan;
use App\Models\Pengaturan;
use App\Models\Reservasi;
use Carbon\Carbon;
use Illuminate\Http\Request;

class GajiController extends Controller
{
    public function index(Request $request)
    {
        if (! Pengaturan::aktif('fitur_gaji')) {
            return redirect()->route('fotografer.jadwal');
        }

        Reservasi::catatGajiTertinggal();

        $saya  = $request->user();
        $bulan = $request->bulan && preg_match('/^\d{4}-\d{2}$/', $request->bulan) ? $request->bulan : now()->format('Y-m');
        $awal  = Carbon::createFromFormat('Y-m-d', $bulan.'-01')->startOfMonth();
        $akhir = $awal->copy()->endOfMonth();

        $sesi = Reservasi::with(['pelanggan', 'paket'])
            ->where('fotografer_id', $saya->id)
            ->where('status', 'Selesai')
            ->whereBetween('tanggal', [$awal->toDateString(), $akhir->toDateString()])
            ->orderBy('tanggal')->orderBy('jam_mulai')
            ->get();

        $skema = $saya->skemaGaji();

        if ($skema === 'bulanan') {
            $catatan = GajiBulanan::where('fotografer_id', $saya->id)->where('periode', $bulan)->first();
            $total   = $catatan ? (float) $catatan->jumlah : (float) $saya->nilai_gaji;
            $dibayar = $catatan?->dibayar_pada ? $total : 0;
        } else {
            $total   = (float) $sesi->sum('gaji');
            $dibayar = (float) $sesi->whereNotNull('gaji_dibayar_pada')->sum('gaji');
        }

        return view('fotografer.gaji', [
            'bulan'   => $bulan,
            'awal'    => $awal,
            'sesi'    => $sesi,
            'skema'   => $skema,
            'label'   => $saya->labelSkemaGaji(),
            'total'   => $total,
            'dibayar' => $dibayar,
            'belum'   => max(0, $total - $dibayar),
        ]);
    }
}
