<?php

namespace App\Http\Controllers;

use App\Models\DaftarTunggu;
use App\Models\Paket;
use Illuminate\Http\Request;

// Daftar tunggu dari sisi pelanggan
class DaftarTungguController extends Controller
{
    const MAKS_AKTIF = 3; // satu pelanggan maksimal 3 daftar tunggu aktif

    public function simpan(Request $request)
    {
        $data = $request->validate([
            'paket_id' => 'required|exists:paket,id',
            'tanggal'  => 'required|date|after_or_equal:today',
            'jam'      => 'nullable|date_format:H:i',
        ]);

        $user      = $request->user();
        $pelanggan = $user->pelanggan()->firstOrCreate(
            ['pengguna_id' => $user->id],
            ['nama' => $user->nama, 'no_wa' => $user->no_wa ?? '-', 'email' => $user->email]
        );

        $sudahAda = DaftarTunggu::where('pelanggan_id', $pelanggan->id)->masihMenunggu()
            ->where('paket_id', $data['paket_id'])->whereDate('tanggal', $data['tanggal'])
            ->where('jam', $data['jam'] ?? null)->exists();
        if ($sudahAda) {
            return back()->with('sukses', 'Kamu sudah ada di daftar tunggu untuk jadwal ini.');
        }

        if (DaftarTunggu::where('pelanggan_id', $pelanggan->id)->masihMenunggu()->count() >= self::MAKS_AKTIF) {
            return back()->with('gagal', 'Maksimal '.self::MAKS_AKTIF.' daftar tunggu aktif. Batalkan salah satu di menu Pesanan Saya.');
        }

        DaftarTunggu::create($data + ['pelanggan_id' => $pelanggan->id, 'status' => 'Menunggu']);

        $paket = Paket::find($data['paket_id']);

        return redirect()->route('pesanan.index')->with('sukses',
            'Kamu masuk daftar tunggu '.$paket->nama_paket.' untuk '.\Carbon\Carbon::parse($data['tanggal'])->translatedFormat('d M Y')
            .(! empty($data['jam']) ? ' jam '.$data['jam'] : '').'. Studio akan menghubungimu lewat WhatsApp jika jadwalnya kosong.');
    }

    public function batal(Request $request, DaftarTunggu $daftarTunggu)
    {
        abort_unless((int) $daftarTunggu->pelanggan_id === (int) $request->user()->pelanggan?->id, 403);

        $daftarTunggu->update(['status' => 'Batal']);

        return back()->with('sukses', 'Daftar tunggu dibatalkan.');
    }
}
