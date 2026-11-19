<?php

namespace App\Http\Controllers;

use App\Models\Pelanggan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RegistrasiController extends Controller
{
    public function formDaftar()
    {
        return view('auth.daftar');
    }

    public function daftar(Request $request)
    {
        $data = $request->validate([
            'nama'     => 'required|string|max:100',
            'email'    => 'required|email|max:100|unique:pengguna,email',
            'no_wa'    => ['required', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'password' => 'required|min:8|confirmed',
        ], [
            'nama.required'      => 'Nama lengkap wajib diisi.',
            'email.required'     => 'Email wajib diisi.',
            'email.email'        => 'Format email tidak valid.',
            'email.unique'       => 'Email ini sudah terdaftar. Silakan masuk.',
            'no_wa.required'     => 'Nomor WhatsApp wajib diisi.',
            'no_wa.regex'        => 'Nomor WhatsApp tidak valid. Contoh: 081234567890.',
            'password.required'  => 'Password wajib diisi.',
            'password.min'       => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
        ]);

        // Simpan akun dan data pelanggan sekaligus
        $akun = DB::transaction(function () use ($data) {
            $akun = User::create([
                'nama'     => $data['nama'],
                'email'    => $data['email'],
                'no_wa'    => $data['no_wa'],
                'password' => $data['password'], // otomatis di-hash oleh Model
                'peran'    => 'Pelanggan',
                'aktif'    => true,
            ]);

            Pelanggan::create([
                'pengguna_id' => $akun->id,
                'nama'        => $data['nama'],
                'no_wa'       => $data['no_wa'],
                'email'       => $data['email'],
            ]);

            return $akun;
        });

        // Langsung masuk ke akun yang baru dibuat
        Auth::login($akun);
        $request->session()->regenerate();

        return redirect()->route('paket.index')
            ->with('sukses', 'Akun berhasil dibuat. Selamat datang, '.$akun->nama.'! Silakan pilih paket yang kamu inginkan.');
    }
}