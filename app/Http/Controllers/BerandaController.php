<?php

namespace App\Http\Controllers;

use App\Models\Paket;
use App\Models\Pelanggan;
use App\Models\Pengaturan;
use App\Models\Portofolio;
use App\Models\ProfilStudio;
use App\Models\Reservasi;
use App\Models\Tema;

class BerandaController extends Controller
{
    // Landing page: halaman pertama yang dilihat pengunjung
    public function index()
    {
        return view('pelanggan.beranda', [
            'profil'     => ProfilStudio::ambilProfil(),
            'paket'      => Paket::aktif()->orderBy('harga')->take(4)->get(),
            'jumlahPaket'=> Paket::aktif()->count(),
            'tema'       => Tema::aktif()->orderBy('nama')->get(),
            'portofolio' => Portofolio::orderBy('urutan')->latest()->take(12)->get(),
            'statistik'  => [
                // angka dari Profil Studio (pelanggan sebelum sistem) atau jumlah di database, mana yang lebih besar
                'pelanggan' => max((int) (ProfilStudio::ambilProfil()?->jumlah_pelanggan ?? 0), Pelanggan::count()),
                'sesi'      => Reservasi::where('status', 'Selesai')->count(),
            ],
            'kebijakan'  => [
                'batasBayar' => Pengaturan::angka('batas_bayar_menit', 15),
                'toleransi'  => Pengaturan::angka('toleransi_tidak_hadir_menit', 15),
            ],
        ]);
    }
}
