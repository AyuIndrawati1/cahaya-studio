<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Portofolio;
use App\Models\ProfilStudio;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProfilStudioController extends Controller
{
    public function edit()
    {
        $profil     = ProfilStudio::firstOrCreate(['id' => 1], ['nama_studio' => 'Studio Foto']);
        $portofolio = Portofolio::orderBy('urutan')->latest()->get();

        return view('admin.profil-studio', compact('profil', 'portofolio'));
    }

    public function perbarui(Request $request)
    {
        $profil = ProfilStudio::firstOrCreate(['id' => 1], ['nama_studio' => 'Studio Foto']);

        $data = $request->validate([
            'nama_studio'     => 'required|string|max:100',
            'slogan'          => 'nullable|string|max:150',
            'alamat'          => 'nullable|string',
            'no_kontak'       => ['nullable', 'regex:/^(\+62|62|0)[0-9]{8,13}$/'],
            'jam_operasional' => 'nullable|string|max:100',
            'tahun_berdiri'   => 'nullable|integer|min:1950|max:'.now()->year,
            'jumlah_pelanggan'=> 'nullable|integer|min:0|max:10000000',
            'tentang'         => 'nullable|string|max:2000',
            'fasilitas'       => 'nullable|string|max:1000',
            'instagram'       => 'nullable|string|max:150',
            'tiktok'          => 'nullable|string|max:150',
            'peta'            => 'nullable|string|max:2000',
            'logo'            => 'nullable|image|mimes:jpg,jpeg,png|max:1024',
            'foto_sampul'     => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ], [
            'nama_studio.required' => 'Nama studio wajib diisi.',
            'no_kontak.regex'      => 'Nomor kontak tidak valid. Contoh: 081234567890.',
            'tahun_berdiri.min'    => 'Tahun berdiri tidak valid.',
            'tahun_berdiri.max'    => 'Tahun berdiri tidak boleh melebihi tahun ini.',
            'logo.image'           => 'Logo harus berupa gambar.',
            'logo.mimes'           => 'Logo harus berformat JPG atau PNG.',
            'logo.max'             => 'Ukuran logo maksimal 1 MB.',
            'foto_sampul.image'    => 'Foto sampul harus berupa gambar.',
            'foto_sampul.max'      => 'Ukuran foto sampul maksimal 5 MB.',
        ]);

        if ($request->hasFile('logo')) {
            if ($profil->logo) {
                Storage::disk('public')->delete($profil->logo);
            }
            $data['logo'] = $request->file('logo')->store('logo', 'public');
        } else {
            unset($data['logo']);
        }

        if ($request->hasFile('foto_sampul')) {
            if ($profil->foto_sampul) {
                Storage::disk('public')->delete($profil->foto_sampul);
            }
            $data['foto_sampul'] = $this->simpanFoto($request->file('foto_sampul'), 'sampul', 1600);
        } else {
            unset($data['foto_sampul']);
        }

        $profil->update($data);

        return back()->with('sukses', 'Profil studio berhasil disimpan. Lihat hasilnya di halaman Beranda.');
    }

    // Unggah foto portofolio (bisa beberapa sekaligus)
    public function simpanPortofolio(Request $request)
    {
        $request->validate([
            'foto'   => 'required|array|max:10',
            'foto.*' => 'image|mimes:jpg,jpeg,png,webp|max:5120',
            'judul'  => 'nullable|string|max:100',
        ], [
            'foto.required' => 'Pilih minimal 1 foto.',
            'foto.max'      => 'Maksimal 10 foto sekali unggah.',
            'foto.*.image'  => 'File harus berupa gambar.',
            'foto.*.max'    => 'Ukuran setiap foto maksimal 5 MB.',
        ]);

        foreach ($request->file('foto') as $file) {
            Portofolio::create([
                'foto'  => $this->simpanFoto($file, 'portofolio', 1200),
                'judul' => $request->judul,
            ]);
        }

        return back()->with('sukses', count($request->file('foto')).' foto portofolio berhasil diunggah.');
    }

    public function hapusPortofolio(Portofolio $portofolio)
    {
        Storage::disk('public')->delete($portofolio->foto);
        $portofolio->delete();

        return back()->with('sukses', 'Foto portofolio dihapus.');
    }

    // Simpan foto: diperkecil & dikompres agar hemat penyimpanan
    private function simpanFoto(UploadedFile $file, string $folder, int $maks): string
    {
        $path = $folder.'/'.Str::random(24).'.jpg';
        $asli = function_exists('imagecreatefromstring') ? @imagecreatefromstring(file_get_contents($file->getRealPath())) : false;

        if (! $asli) {
            return $file->store($folder, 'public'); // GD tidak tersedia: simpan apa adanya
        }

        $lebar  = imagesx($asli);
        $tinggi = imagesy($asli);
        $skala  = min(1, $maks / max($lebar, $tinggi));
        $lb     = (int) round($lebar * $skala);
        $tg     = (int) round($tinggi * $skala);

        $baru = imagecreatetruecolor($lb, $tg);
        imagefill($baru, 0, 0, imagecolorallocate($baru, 255, 255, 255));
        imagecopyresampled($baru, $asli, 0, 0, 0, 0, $lb, $tg, $lebar, $tinggi);

        ob_start();
        imagejpeg($baru, null, 82);
        Storage::disk('public')->put($path, ob_get_clean());

        imagedestroy($asli);
        imagedestroy($baru);

        return $path;
    }
}
