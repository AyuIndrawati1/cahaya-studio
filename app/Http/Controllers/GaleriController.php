<?php

namespace App\Http\Controllers;

use App\Models\Foto;
use App\Models\Galeri;
use App\Models\Reservasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/**
 * Galeri Digital Privat — hanya bisa dibuka dari akun pelanggan pemilik reservasi,
 * dengan PIN sebagai kunci kedua (PIN dapat dilihat di menu Galeri Foto).
 */
class GaleriController extends Controller
{
    const BATAS_SALAH = 5;      // salah PIN 5x -> dikunci
    const LAMA_KUNCI_MENIT = 15;

    // Hanya pelanggan pemilik reservasi
    private function pastikanPemilik(Request $request, Galeri $galeri): void
    {
        $pelanggan = $request->user()->pelanggan;

        abort_unless($pelanggan && (int) $galeri->reservasi->pelanggan_id === (int) $pelanggan->id, 403, 'Ini bukan galeri Anda.');
    }

    // Sudah memasukkan PIN benar pada sesi login ini
    private function sudahBukaPin(Request $request, Galeri $galeri): bool
    {
        return in_array($galeri->id, $request->session()->get('galeri_akses', []));
    }

    // Menu Galeri Foto: daftar galeri dari setiap sesi foto pelanggan
    public function index(Request $request)
    {
        $pelanggan = $request->user()->pelanggan;

        $daftar = $pelanggan
            ? Reservasi::with('paket')
                ->where('pelanggan_id', $pelanggan->id)
                ->whereIn('status', ['Terkonfirmasi', 'Selesai'])
                ->orderByDesc('tanggal')->orderByDesc('jam_mulai')
                ->get()
            : collect();

        $galeri = Galeri::withCount('foto')
            ->whereIn('reservasi_id', $daftar->pluck('id'))
            ->get()->keyBy('reservasi_id');

        return view('galeri.index', compact('daftar', 'galeri'));
    }

    // Form PIN
    public function formPin(Request $request, Galeri $galeri)
    {
        $galeri->load(['reservasi.paket', 'reservasi.pelanggan']);
        $this->pastikanPemilik($request, $galeri);

        if (! $galeri->bisaDibuka()) {
            return redirect()->route('galeri.index')->with('gagal', 'Galeri belum tersedia atau masa aktifnya sudah berakhir.');
        }
        if ($this->sudahBukaPin($request, $galeri)) {
            return redirect()->route('galeri.show', $galeri);
        }

        return view('galeri.pin', compact('galeri'));
    }

    public function cekPin(Request $request, Galeri $galeri)
    {
        $galeri->load('reservasi');
        $this->pastikanPemilik($request, $galeri);

        $data = $request->validate(['pin' => 'required|digits:6'], [
            'pin.required' => 'PIN wajib diisi.',
            'pin.digits'   => 'PIN terdiri dari 6 angka.',
        ]);

        $gagal = fn ($pesan) => back()->withErrors(['pin' => $pesan]);

        if (! $galeri->bisaDibuka() || ! $galeri->pin_hash) {
            return redirect()->route('galeri.index')->with('gagal', 'Galeri belum tersedia atau masa aktifnya sudah berakhir.');
        }

        if ($galeri->terkunci_sampai && now()->lt($galeri->terkunci_sampai)) {
            return $gagal('Terlalu banyak percobaan salah. Galeri terkunci sampai pukul '.$galeri->terkunci_sampai->format('H:i').' WIB.');
        }

        if (! Hash::check($data['pin'], $galeri->pin_hash)) {
            $salah = $galeri->percobaan_gagal + 1;

            if ($salah >= self::BATAS_SALAH) {
                $galeri->update(['percobaan_gagal' => 0, 'terkunci_sampai' => now()->addMinutes(self::LAMA_KUNCI_MENIT)]);

                return $gagal('PIN salah '.self::BATAS_SALAH.' kali. Galeri dikunci selama '.self::LAMA_KUNCI_MENIT.' menit.');
            }

            $galeri->update(['percobaan_gagal' => $salah]);

            return $gagal('PIN salah. Sisa percobaan: '.(self::BATAS_SALAH - $salah).'.');
        }

        // Berhasil
        $galeri->update(['percobaan_gagal' => 0, 'terkunci_sampai' => null]);
        $request->session()->push('galeri_akses', $galeri->id);

        return redirect()->route('galeri.show', $galeri);
    }

    public function show(Request $request, Galeri $galeri)
    {
        $galeri->load(['reservasi.pelanggan', 'reservasi.paket', 'foto']);
        $this->pastikanPemilik($request, $galeri);

        if (! $galeri->bisaDibuka()) {
            return redirect()->route('galeri.index')->with('gagal', 'Galeri belum tersedia atau masa aktifnya sudah berakhir.');
        }
        if (! $this->sudahBukaPin($request, $galeri)) {
            return redirect()->route('galeri.pin', $galeri);
        }

        return view('galeri.show', compact('galeri'));
    }

    // Menampilkan foto (untuk thumbnail)
    public function foto(Request $request, Galeri $galeri, Foto $foto)
    {
        abort_unless((int) $foto->galeri_id === (int) $galeri->id, 404);
        $this->pastikanPemilik($request, $galeri);
        abort_unless($this->sudahBukaPin($request, $galeri) && $galeri->masihAktif(), 403);

        return Storage::disk('local')->response($foto->path);
    }

    // Mengunduh foto asli
    public function unduh(Request $request, Galeri $galeri, Foto $foto)
    {
        abort_unless((int) $foto->galeri_id === (int) $galeri->id, 404);
        $this->pastikanPemilik($request, $galeri);
        abort_unless($this->sudahBukaPin($request, $galeri) && $galeri->masihAktif(), 403);

        return Storage::disk('local')->download($foto->path, $foto->nama_file);
    }

    public function keluar(Request $request)
    {
        $request->session()->forget('galeri_akses');

        return redirect()->route('galeri.index')->with('sukses', 'Galeri ditutup. Masukkan PIN lagi untuk membukanya.');
    }
}
