<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengaturan;
use Illuminate\Http\Request;

class PengaturanController extends Controller
{
    // Daftar pengaturan: kunci => [label, nilai bawaan, min, maks]
    public const DAFTAR = [
        'batas_bayar_menit'           => ['Batas waktu bayar', 15, 5, 120],
        'pengembalian_persen'         => ['Uang kembali jika batal / tidak hadir', 50, 0, 100],
        'biaya_per_15_menit'          => ['Biaya tambah waktu per 15 menit', 10000, 0, 1000000],
        'toleransi_tidak_hadir_menit' => ['Toleransi terlambat', 15, 0, 120],
        'maks_tema_per_pesanan'       => ['Maksimal tema per pesanan', 1, 1, 10],
        'biaya_tema_tambahan'         => ['Biaya tiap tema tambahan', 10000, 0, 1000000],
    ];

    public function index()
    {
        $nilai = collect(self::DAFTAR)->map(fn ($d, $kunci) => Pengaturan::angka($kunci, $d[1]));

        return view('admin.pengaturan', [
            'nilai'     => $nilai,
            'daftar'    => self::DAFTAR,
            'fiturGaji' => Pengaturan::aktif('fitur_gaji'),
        ]);
    }

    public function simpan(Request $request)
    {
        $aturan = [];
        $pesan  = [];
        foreach (self::DAFTAR as $kunci => [$label, , $min, $maks]) {
            $aturan[$kunci] = "required|integer|min:$min|max:$maks";
            $pesan["$kunci.required"] = "$label wajib diisi.";
            $pesan["$kunci.integer"]  = "$label harus berupa angka bulat.";
            $pesan["$kunci.min"]      = "$label minimal $min.";
            $pesan["$kunci.max"]      = "$label maksimal $maks.";
        }
        $data = $request->validate($aturan, $pesan);

        foreach ($data as $kunci => $nilai) {
            Pengaturan::simpan($kunci, (int) $nilai);
        }
        Pengaturan::simpan('fitur_gaji', $request->boolean('fitur_gaji') ? 1 : 0);

        return back()->with('sukses', 'Pengaturan sistem berhasil disimpan.');
    }
}
