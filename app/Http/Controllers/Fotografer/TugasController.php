<?php

namespace App\Http\Controllers\Fotografer;

use App\Http\Controllers\Controller;
use App\Models\Reservasi;
use Carbon\Carbon;
use Illuminate\Http\Request;

class TugasController extends Controller
{
    // Jadwal pemotretan fotografer: tampilan per minggu (Senin–Minggu) atau per bulan
    public function index(Request $request)
    {
        $id = $request->user()->id;
        $tampilan = $request->tampilan === 'bulan' ? 'bulan' : 'minggu';

        if ($tampilan === 'bulan') {
            $awalBulan = $request->bulan && preg_match('/^\d{4}-\d{2}$/', $request->bulan)
                ? Carbon::createFromFormat('Y-m-d', $request->bulan.'-01')->startOfDay()
                : today()->startOfMonth();
            // Kalender dimulai Senin sebelum tanggal 1 dan berakhir Minggu setelah akhir bulan
            $senin  = $awalBulan->copy()->startOfWeek(Carbon::MONDAY);
            $minggu = $awalBulan->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY)->startOfDay();
        } else {
            $senin = $request->minggu && preg_match('/^\d{4}-\d{2}-\d{2}$/', $request->minggu)
                ? Carbon::parse($request->minggu)->startOfWeek(Carbon::MONDAY)
                : today()->startOfWeek(Carbon::MONDAY);
            $minggu = $senin->copy()->addDays(6);
            $awalBulan = $senin->copy()->startOfMonth();
        }

        $sesi = Reservasi::with(['pelanggan', 'paket', 'item.paket', 'tema.tema', 'addon.addon'])
            ->where('fotografer_id', $id)
            ->whereIn('status', ['Terkonfirmasi', 'Selesai'])
            ->whereBetween('tanggal', [$senin->toDateString(), $minggu->toDateString()])
            ->orderBy('tanggal')->orderBy('jam_mulai')
            ->get();

        // Semua hari yang ditampilkan beserta sesinya
        $jumlahHari = (int) $senin->diffInDays($minggu) + 1;
        $hari = collect(range(0, $jumlahHari - 1))->map(function ($i) use ($senin, $sesi, $awalBulan) {
            $tgl = $senin->copy()->addDays($i);

            return [
                'tanggal'  => $tgl,
                'diLuar'   => $tgl->month !== $awalBulan->month,
                'sesi'     => $sesi->filter(fn ($r) => $r->tanggal->isSameDay($tgl))->values(),
            ];
        });

        // Sesi lewat yang belum ditandai selesai
        $terlewat = Reservasi::with(['pelanggan', 'paket'])
            ->where('fotografer_id', $id)
            ->where('status', 'Terkonfirmasi')
            ->whereDate('tanggal', '<', today()->toDateString())
            ->orderBy('tanggal')->get();

        $riwayat = Reservasi::with(['pelanggan', 'paket'])
            ->where('fotografer_id', $id)
            ->where('status', 'Selesai')
            ->orderByDesc('tanggal')
            ->limit(8)
            ->get();

        return view('fotografer.jadwal', [
            'tampilan'  => $tampilan,
            'awalBulan' => $awalBulan,
            'hari'      => $hari,
            'senin'     => $senin,
            'minggu'    => $minggu,
            'jumlahSesi'=> $sesi->count(),
            'terlewat'  => $terlewat,
            'riwayat'   => $riwayat,
        ]);
    }

    // Fotografer menandai sesi pemotretan sudah selesai
    public function selesai(Request $request, Reservasi $reservasi)
    {
        abort_unless((int) $reservasi->fotografer_id === (int) $request->user()->id, 403);

        if ($reservasi->status !== 'Terkonfirmasi') {
            return back()->with('gagal', 'Hanya reservasi berstatus Terkonfirmasi yang bisa ditandai selesai.');
        }
        if ($reservasi->tanggal->isFuture()) {
            return back()->with('gagal', 'Sesi ini belum berlangsung.');
        }

        $reservasi->update(['status' => 'Selesai']);

        return redirect()->route('fotografer.unggah.form', $reservasi)
            ->with('sukses', "Sesi {$reservasi->kode_reservasi} selesai. Silakan unggah hasil fotonya.");
    }
}
