<?php

namespace App\Http\Controllers;

use App\Models\Paket;
use App\Services\JadwalService;
use Illuminate\Http\Request;

class SlotController extends Controller
{
    // Contoh: /slot?paket_id=1&tanggal=2026-11-12            (durasi = durasi paket)
    //         /slot?paket_id=1&durasi=60&tanggal=2026-11-12  (durasi dipilih sendiri)
    //         ...&jam=10:00                                  (minta saran jam terdekat)
    public function index(Request $request, JadwalService $jadwal)
    {
        $request->validate([
            'paket_id' => 'required|exists:paket,id',
            'tanggal'  => 'required|date',
            'durasi'   => 'nullable|integer|min:5|max:600',
            'jam'      => 'nullable|date_format:H:i',
        ]);

        $paket   = Paket::findOrFail($request->paket_id);
        $durasi  = max((int) $paket->durasi_menit, $request->integer('durasi') ?: 0);
        $abaikan = $request->integer('abaikan') ?: null;

        $semua  = $jadwal->semuaSlot($durasi, $request->tanggal, $abaikan);
        $kosong = collect($semua)->where('status', 'kosong')->pluck('jam')->values()->all();

        // Saran jam terdekat jika jam yang diminta tidak kosong, atau tidak ada jam kosong sama sekali
        $saran = [];
        if (($request->filled('jam') && ! in_array($request->jam, $kosong, true)) || ! $kosong) {
            $saran = $jadwal->saranTerdekat($durasi, $request->tanggal, $request->jam, 3);
        }

        return response()->json([
            'durasi' => $durasi,
            'harga'  => (int) $paket->harga,
            'slot'   => $kosong,   // hanya jam kosong (dipakai kasir)
            'semua'  => $semua,    // semua jam + status (dipakai halaman pilih jadwal)
            'saran'  => $saran,    // jam kosong terdekat
            'pesan'  => $kosong ? null : $jadwal->alasanTidakAdaSlot($request->tanggal, $semua),
        ]);
    }
}