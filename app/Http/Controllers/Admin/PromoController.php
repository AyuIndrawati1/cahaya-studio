<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Paket;
use App\Models\Promo;
use App\Models\Reservasi;
use Illuminate\Http\Request;

class PromoController extends Controller
{
    public function index()
    {
        $daftar   = Promo::orderByDesc('selesai')->get();
        $kategori = Paket::where('aktif', true)->orderBy('kategori')->pluck('kategori')->unique()->values();

        // Berapa kali setiap promo terpakai & total potongannya
        $pemakaian = Reservasi::whereNotNull('promo_id')
            ->whereNotIn('status', ['Dibatalkan', 'Kedaluwarsa'])
            ->selectRaw('promo_id, COUNT(*) as jumlah, SUM(diskon) as total')
            ->groupBy('promo_id')->get()->keyBy('promo_id');

        return view('admin.promo', compact('daftar', 'kategori', 'pemakaian'));
    }

    private function validasi(Request $request): array
    {
        $data = $request->validate([
            'nama'       => 'required|string|max:80',
            'keterangan' => 'nullable|string|max:150',
            'jenis'      => 'required|in:persen,nominal',
            'nilai'      => ['required', 'numeric', 'min:1', $request->jenis === 'persen' ? 'max:100' : 'max:100000000'],
            'kategori'   => 'nullable|array',
            'kategori.*' => 'string|max:50',
            'mulai'      => 'required|date',
            'selesai'    => 'required|date|after_or_equal:mulai',
        ], [
            'nama.required'          => 'Nama promo wajib diisi.',
            'nilai.required'         => 'Besar diskon wajib diisi.',
            'nilai.max'              => 'Diskon persen maksimal 100.',
            'mulai.required'         => 'Tanggal mulai wajib diisi.',
            'selesai.required'       => 'Tanggal selesai wajib diisi.',
            'selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ]);

        // Tidak ada yang dicentang = berlaku untuk semua paket
        $data['kategori'] = array_values(array_unique($request->input('kategori', []))) ?: null;

        return $data;
    }

    public function simpan(Request $request)
    {
        $data = $this->validasi($request);
        Promo::create($data + ['aktif' => true]);

        return back()->with('sukses', 'Promo "'.$data['nama'].'" berhasil dibuat.');
    }

    public function perbarui(Request $request, Promo $promo)
    {
        $promo->update($this->validasi($request));

        return back()->with('sukses', 'Promo "'.$promo->nama.'" berhasil diperbarui.');
    }

    public function status(Promo $promo)
    {
        $promo->update(['aktif' => ! $promo->aktif]);

        return back()->with('sukses', 'Promo "'.$promo->nama.'" sekarang '.($promo->aktif ? 'aktif' : 'nonaktif').'.');
    }
}
