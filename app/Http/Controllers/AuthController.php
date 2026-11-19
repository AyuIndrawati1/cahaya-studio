<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    // ===== Halaman Masuk pelanggan =====
    public function formMasuk()
    {
        return view('auth.masuk');
    }

    public function masuk(Request $request)
    {
        return $this->prosesLogin($request, ['Pelanggan']);
    }

    // ===== Halaman Masuk Admin dan Fotografer =====
    public function formMasukAdmin()
    {
        return view('auth.masuk-admin');
    }

    public function masukAdmin(Request $request)
    {
        return $this->prosesLogin($request, ['Admin', 'Fotografer']);
    }

    // ===== Logika login yang dipakai bersama =====
    private function prosesLogin(Request $request, array $peranBoleh)
    {
        $data = $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ], [
            'email.required'    => 'Email wajib diisi.',
            'email.email'       => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        if (! Auth::attempt($data)) {
            return back()->withErrors(['email' => 'Email atau password salah.'])->onlyInput('email');
        }

        $user = Auth::user();

        // Akun nonaktif atau peran tidak sesuai halaman: tolak
        if (! $user->aktif || ! in_array($user->peran, $peranBoleh)) {
            $pesan = ! $user->aktif
                ? 'Akun Anda sudah dinonaktifkan. Hubungi admin.'
                : 'Akun ini tidak bisa masuk melalui halaman ini.';
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return back()->withErrors(['email' => $pesan])->onlyInput('email');
        }

        $request->session()->regenerate();
        return redirect()->intended(self::halamanAwal($user));
    }

    // Halaman awal setelah login sesuai peran
    public static function halamanAwal(?User $user): string
    {
        return match ($user?->peran) {
            'Admin'      => route('admin.dashboard'),
            'Fotografer' => route('fotografer.jadwal'),
            default      => route('paket.index'),
        };
    }

    // ===== Keluar =====
    public function keluar(Request $request)
    {
        $pihakStudio = ! Auth::user()->isPelanggan();

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route($pihakStudio ? 'admin.masuk' : 'paket.index');
    }
}