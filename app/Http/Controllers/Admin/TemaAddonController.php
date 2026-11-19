<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Addon;
use App\Models\Pengaturan;
use App\Models\Tema;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TemaAddonController extends Controller
{
    public function index()
    {
        return view('admin.tema-addon', [
            'tema'      => Tema::orderByDesc('aktif')->orderBy('nama')->get(),
            'addon'     => Addon::orderByDesc('aktif')->orderBy('nama')->get(),
            'biayaTema' => Pengaturan::angka('biaya_tema_tambahan', 10000),
        ]);
    }

    // ================= TEMA =================

    public function simpanTema(Request $request)
    {
        $data = $request->validate([
            'nama'       => 'required|string|max:60',
            'keterangan' => 'nullable|string|max:150',
            'foto'       => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
        ], $this->pesanTema());

        Tema::create([
            'nama'       => $data['nama'],
            'keterangan' => $data['keterangan'] ?? null,
            'foto'       => $this->simpanFoto($request->file('foto')),
            'aktif'      => true,
        ]);

        return back()->with('sukses', 'Tema "'.$data['nama'].'" berhasil ditambahkan.');
    }

    public function perbaruiTema(Request $request, Tema $tema)
    {
        $data = $request->validate([
            'nama'       => 'required|string|max:60',
            'keterangan' => 'nullable|string|max:150',
            'foto'       => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ], $this->pesanTema());

        $ubah = [
            'nama'       => $data['nama'],
            'keterangan' => $data['keterangan'] ?? null,
        ];

        if ($request->hasFile('foto')) {
            if ($tema->foto) {
                Storage::disk('public')->delete($tema->foto);
            }
            $ubah['foto'] = $this->simpanFoto($request->file('foto'));
        }

        $tema->update($ubah);

        return back()->with('sukses', 'Tema "'.$tema->nama.'" berhasil diperbarui.');
    }

    public function statusTema(Tema $tema)
    {
        $tema->update(['aktif' => ! $tema->aktif]);

        return back()->with('sukses', 'Tema "'.$tema->nama.'" sekarang '.($tema->aktif ? 'aktif' : 'nonaktif').'.');
    }

    // ================= ADD-ON =================

    public function simpanAddon(Request $request)
    {
        $data = $request->validate($this->aturanAddon(), $this->pesanAddon());
        Addon::create($data + ['aktif' => true]);

        return back()->with('sukses', 'Add-on "'.$data['nama'].'" berhasil ditambahkan.');
    }

    public function perbaruiAddon(Request $request, Addon $addon)
    {
        $data = $request->validate($this->aturanAddon(), $this->pesanAddon());
        $addon->update($data);

        return back()->with('sukses', 'Add-on "'.$addon->nama.'" berhasil diperbarui.');
    }

    public function statusAddon(Addon $addon)
    {
        $addon->update(['aktif' => ! $addon->aktif]);

        return back()->with('sukses', 'Add-on "'.$addon->nama.'" sekarang '.($addon->aktif ? 'aktif' : 'nonaktif').'.');
    }

    // ================= BANTUAN =================

    private function aturanAddon(): array
    {
        return [
            'nama'       => 'required|string|max:80',
            'harga'      => 'required|numeric|min:0|max:100000000',
            'satuan'     => 'required|string|max:20',
            'keterangan' => 'nullable|string|max:150',
        ];
    }

    private function pesanTema(): array
    {
        return [
            'nama.required' => 'Nama tema wajib diisi.',
            'foto.required' => 'Foto contoh tema wajib diunggah.',
            'foto.image'    => 'File harus berupa gambar.',
            'foto.mimes'    => 'Foto harus berformat JPG, PNG, atau WEBP.',
            'foto.max'      => 'Ukuran foto maksimal 5 MB.',
        ];
    }

    private function pesanAddon(): array
    {
        return [
            'nama.required'   => 'Nama add-on wajib diisi.',
            'harga.required'  => 'Harga add-on wajib diisi.',
            'harga.numeric'   => 'Harga harus berupa angka.',
            'satuan.required' => 'Satuan wajib dipilih.',
        ];
    }

    // Simpan foto tema: diperkecil (maks. 1000 px) dan dikompres agar hemat penyimpanan
    private function simpanFoto(UploadedFile $file): string
    {
        $path = 'tema/'.Str::random(24).'.jpg';
        $asli = function_exists('imagecreatefromstring') ? @imagecreatefromstring(file_get_contents($file->getRealPath())) : false;

        if (! $asli) {
            return $file->store('tema', 'public'); // GD tidak tersedia: simpan apa adanya
        }

        $lebar  = imagesx($asli);
        $tinggi = imagesy($asli);
        $skala  = min(1, 1000 / max($lebar, $tinggi));
        $lb     = (int) round($lebar * $skala);
        $tg     = (int) round($tinggi * $skala);

        $baru = imagecreatetruecolor($lb, $tg);
        imagefill($baru, 0, 0, imagecolorallocate($baru, 255, 255, 255)); // latar putih untuk PNG transparan
        imagecopyresampled($baru, $asli, 0, 0, 0, 0, $lb, $tg, $lebar, $tinggi);

        ob_start();
        imagejpeg($baru, null, 80);
        Storage::disk('public')->put($path, ob_get_clean());

        imagedestroy($asli);
        imagedestroy($baru);

        return $path;
    }
}