<?php

namespace App\Http\Controllers\Fotografer;

use App\Http\Controllers\Controller;
use App\Models\Foto;
use App\Models\Galeri;
use App\Models\Reservasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class UnggahController extends Controller
{
    // Boleh dibuka jika reservasi ini tugas fotografer yang login,
    // atau sesi "Foto sendiri" (tanpa fotografer, misalnya Self Studio)
    private function pastikanMilik(Request $request, Reservasi $reservasi): void
    {
        abort_unless(
            is_null($reservasi->fotografer_id)
            || (int) $reservasi->fotografer_id === (int) $request->user()->id,
            403
        );
    }

    // Galeri dibuat otomatis jika belum ada
    private function galeriUntuk(Reservasi $reservasi): Galeri
    {
        return Galeri::firstOrCreate(
            ['reservasi_id' => $reservasi->id],
            ['token' => Str::random(48), 'status_pengerjaan' => 'Diproses']
        );
    }

    public function index(Request $request)
    {
        $daftar = Reservasi::with(['pelanggan', 'paket'])
            ->where(function ($q) use ($request) {
                $q->where('fotografer_id', $request->user()->id)
                  ->orWhereNull('fotografer_id'); // sesi "Foto sendiri"
            })
            ->where('status', 'Selesai')
            ->orderByDesc('tanggal')
            ->get();

        $galeri = Galeri::withCount('foto')
            ->whereIn('reservasi_id', $daftar->pluck('id'))
            ->get()
            ->keyBy('reservasi_id');

        return view('fotografer.unggah', compact('daftar', 'galeri'));
    }

    public function form(Request $request, Reservasi $reservasi)
    {
        $this->pastikanMilik($request, $reservasi);

        if ($reservasi->status !== 'Selesai') {
            return redirect()->route('fotografer.jadwal')
                ->with('gagal', 'Tandai sesi sebagai selesai terlebih dahulu sebelum mengunggah foto.');
        }

        $reservasi->load(['pelanggan', 'paket']);
        $galeri = $this->galeriUntuk($reservasi)->load('foto');

        return view('fotografer.unggah-form', compact('reservasi', 'galeri'));
    }

    public function simpan(Request $request, Reservasi $reservasi)
    {
        $this->pastikanMilik($request, $reservasi);

        $request->validate([
            'foto'   => 'required|array|max:20',
            'foto.*' => 'image|mimes:jpg,jpeg,png|max:10240',
        ], [
            'foto.required' => 'Pilih minimal 1 foto.',
            'foto.max'      => 'Maksimal 20 foto sekali unggah.',
            'foto.*.image'  => 'File harus berupa gambar.',
            'foto.*.mimes'  => 'Format foto harus JPG atau PNG.',
            'foto.*.max'    => 'Ukuran setiap foto maksimal 10 MB.',
        ]);

        $galeri = $this->galeriUntuk($reservasi);

        // Unggah ulang: galeri yang fotonya sudah dihapus otomatis dibuka lagi.
        // Status kembali "Diproses", lalu alurnya sama seperti awal
        // (fotografer menandai siap -> admin mengirim PIN baru dengan masa aktif baru).
        $unggahUlang = $galeri->status_pengerjaan === 'Dihapus';
        if ($unggahUlang) {
            $galeri->update([
                'status_pengerjaan' => 'Diproses',
                'aktif_sampai'      => null,
                'hapus_pada'        => null,
                'percobaan_gagal'   => 0,
                'terkunci_sampai'   => null,
            ]);
        }

        foreach ($request->file('foto') as $file) {
            // Disimpan di storage/app/private (tidak bisa diakses langsung lewat URL)
            $path = $file->store('galeri/'.$galeri->id, 'local');

            $galeri->foto()->create([
                'nama_file' => $file->getClientOriginalName(),
                'path'      => $path,
                'ukuran'    => (int) ceil($file->getSize() / 1024),
            ]);
        }

        return back()->with('sukses', count($request->file('foto')).' foto berhasil diunggah.'
            .($unggahUlang ? ' Galeri dibuka lagi, tandai Siap Dikirim agar admin dapat mengirim PIN baru.' : ''));
    }

    public function hapus(Request $request, Foto $foto)
    {
        $this->pastikanMilik($request, $foto->galeri->reservasi);

        Storage::disk('local')->delete($foto->path);
        $foto->delete();

        return back()->with('sukses', 'Foto dihapus.');
    }

    // Fotografer selesai mengunggah, galeri siap dikirim admin
    public function siap(Request $request, Reservasi $reservasi)
    {
        $this->pastikanMilik($request, $reservasi);
        $galeri = $this->galeriUntuk($reservasi);

        if ($galeri->foto()->count() === 0) {
            return back()->with('gagal', 'Unggah minimal 1 foto terlebih dahulu.');
        }

        if ($galeri->status_pengerjaan === 'Diproses') {
            $galeri->update(['status_pengerjaan' => 'Siap Dikirim']);
        }

        return redirect()->route('fotografer.unggah.index')
            ->with('sukses', "Galeri {$reservasi->kode_reservasi} siap dikirim admin ke pelanggan.");
    }
}