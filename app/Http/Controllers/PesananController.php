<?php

namespace App\Http\Controllers;

use App\Models\DaftarTunggu;
use App\Models\Galeri;
use App\Models\Reservasi;
use Illuminate\Http\Request;

class PesananController extends Controller
{
    public function index(Request $request)
    {
        // Pastikan status yang lewat batas bayar sudah diperbarui
        Reservasi::batalkanKedaluwarsa();

        $pelanggan = $request->user()->pelanggan;

        $daftar = $pelanggan
            ? Reservasi::with(['paket', 'fotografer', 'pembayaran'])
                ->where('pelanggan_id', $pelanggan->id)
                ->orderByDesc('tanggal')
                ->orderByDesc('jam_mulai')
                ->get()
            : collect();

        $aktif   = $daftar->whereIn('status', ['Menunggu Pembayaran', 'Terkonfirmasi']);
        $riwayat = $daftar->whereIn('status', ['Selesai', 'Dibatalkan', 'Kedaluwarsa', 'Tidak Hadir']);

        // Galeri milik reservasi pelanggan ini (untuk PIN & tombol "Lihat Hasil Foto")
        $galeri = Galeri::whereIn('reservasi_id', $daftar->pluck('id'))->get()->keyBy('reservasi_id');

        // Daftar tunggu yang masih aktif
        $tunggu = $pelanggan
            ? DaftarTunggu::with('paket')->where('pelanggan_id', $pelanggan->id)->masihMenunggu()->orderBy('tanggal')->get()
            : collect();

        return view('pelanggan.pesanan', compact('aktif', 'riwayat', 'galeri', 'tunggu'));
    }
}
