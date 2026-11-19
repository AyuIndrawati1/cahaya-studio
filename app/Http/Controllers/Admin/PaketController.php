<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Paket;
use App\Models\Tema;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PaketController extends Controller
{
    // Kolom aturan yang disimpan terpisah (aman walau belum terdaftar di $fillable model Paket)
    const KOLOM_ATURAN = ['jumlah_tema_gratis', 'maks_orang', 'biaya_lebih_orang', 'cara_lebih_orang', 'butuh_fotografer'];

    // Daftar paket (formulir tambah/ubah tampil sebagai pop up)
    public function index()
    {
        $daftar    = Paket::orderByDesc('aktif')->orderBy('kategori')->orderBy('harga')->get();
        $tema      = Tema::orderByDesc('aktif')->orderBy('nama')->get();
        $temaPaket = DB::table('paket_tema')->get()->groupBy('paket_id')->map(fn ($b) => $b->pluck('tema_id')->map(fn ($i) => (int) $i)->values());

        return view('admin.paket', compact('daftar', 'tema', 'temaPaket'));
    }

    private function validasi(Request $request): array
    {
        return $request->validate([
            'nama_paket'         => 'required|string|max:100',
            'kategori'           => 'required|string|max:50',
            'harga'              => 'required|numeric|min:0',
            'durasi_menit'       => 'required|integer|min:5|max:480',
            'jumlah_tema_gratis' => 'required|integer|min:1|max:10',
            'maks_orang'         => 'nullable|integer|min:1|max:50',
            'biaya_lebih_orang'  => 'nullable|numeric|min:0',
            'cara_lebih_orang'   => 'required|in:per_orang,sekali',
            'butuh_fotografer'   => 'nullable|boolean',
            'tema'               => 'nullable|array',
            'tema.*'             => 'integer|exists:tema,id',
            'isi_paket'          => 'nullable|string',
            'foto_contoh'        => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ], [
            'nama_paket.required'         => 'Nama paket wajib diisi.',
            'kategori.required'           => 'Kategori wajib diisi.',
            'harga.required'              => 'Harga wajib diisi.',
            'harga.numeric'               => 'Harga harus berupa angka.',
            'durasi_menit.required'       => 'Durasi wajib diisi.',
            'durasi_menit.integer'        => 'Durasi harus berupa angka menit.',
            'durasi_menit.min'            => 'Durasi minimal 5 menit.',
            'jumlah_tema_gratis.required' => 'Jumlah tema gratis wajib diisi.',
            'jumlah_tema_gratis.min'      => 'Jumlah tema gratis minimal 1.',
            'maks_orang.min'              => 'Maksimal orang minimal 1.',
            'foto_contoh.image'           => 'Foto contoh harus berupa gambar.',
            'foto_contoh.mimes'           => 'Foto contoh harus berformat JPG atau PNG.',
            'foto_contoh.max'             => 'Ukuran foto contoh maksimal 2 MB.',
        ]);
    }

    // Pisahkan data utama paket dan data aturan
    private function pisahkan(array $data, Request $request): array
    {
        $aturan = [
            'jumlah_tema_gratis' => (int) $data['jumlah_tema_gratis'],
            'maks_orang'         => $data['maks_orang'] ?? null,
            'biaya_lebih_orang'  => (float) ($data['biaya_lebih_orang'] ?? 0),
            'cara_lebih_orang'   => $data['cara_lebih_orang'],
            'butuh_fotografer'   => $request->boolean('butuh_fotografer'),
        ];
        foreach (array_merge(self::KOLOM_ATURAN, ['tema']) as $k) {
            unset($data[$k]);
        }

        return [$data, $aturan];
    }

    private function simpanTema(Paket $paket, array $temaIds): void
    {
        DB::table('paket_tema')->where('paket_id', $paket->id)->delete();
        foreach (array_unique($temaIds) as $id) {
            DB::table('paket_tema')->insert(['paket_id' => $paket->id, 'tema_id' => (int) $id]);
        }
    }

    public function simpan(Request $request)
    {
        $data = $this->validasi($request);

        if ($request->hasFile('foto_contoh')) {
            $data['foto_contoh'] = $request->file('foto_contoh')->store('paket', 'public');
        }
        $data['aktif'] = true;

        [$data, $aturan] = $this->pisahkan($data, $request);

        $paket = Paket::create($data); // gaji fotografer diatur di menu Gaji Fotografer
        $paket->forceFill($aturan)->save();
        $this->simpanTema($paket, (array) $request->input('tema', []));

        return redirect()->route('admin.paket.index')->with('sukses', 'Paket berhasil ditambahkan. Jangan lupa atur gaji fotografernya di menu Gaji Fotografer.');
    }

    public function perbarui(Request $request, Paket $paket)
    {
        $data = $this->validasi($request);

        if ($request->hasFile('foto_contoh')) {
            if ($paket->foto_contoh) {
                Storage::disk('public')->delete($paket->foto_contoh);
            }
            $data['foto_contoh'] = $request->file('foto_contoh')->store('paket', 'public');
        } else {
            unset($data['foto_contoh']);
        }

        [$data, $aturan] = $this->pisahkan($data, $request);

        $paket->update($data);
        $paket->forceFill($aturan)->save();
        $this->simpanTema($paket, (array) $request->input('tema', []));

        return redirect()->route('admin.paket.index')->with('sukses', 'Paket berhasil diperbarui.');
    }

    // Nonaktifkan / aktifkan kembali (paket tidak pernah dihapus)
    public function ubahStatus(Paket $paket)
    {
        $paket->update(['aktif' => ! $paket->aktif]);

        return back()->with('sukses', $paket->aktif
            ? 'Paket diaktifkan kembali dan tampil ke pelanggan.'
            : 'Paket dinonaktifkan dan tidak lagi tampil ke pelanggan.');
    }
}
