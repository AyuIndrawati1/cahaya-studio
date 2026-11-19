<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProfilController extends Controller
{
    public function edit(Request $request)
    {
        return view('pelanggan.profil', ['user' => $request->user()]);
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'nama'  => 'required|string|max:100',
            'email' => ['required', 'email', 'max:100', Rule::unique('pengguna', 'email')->ignore($user->id)],
            'no_wa' => ['required', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
        ], [
            'nama.required'  => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email'    => 'Format email tidak valid.',
            'email.unique'   => 'Email ini sudah dipakai akun lain.',
            'no_wa.required' => 'Nomor WhatsApp wajib diisi.',
            'no_wa.regex'    => 'Nomor WhatsApp tidak valid. Contoh: 081234567890.',
        ]);

        // Perbarui data akun dan data pelanggan
        DB::transaction(function () use ($user, $data) {
            $user->update($data);
            $user->pelanggan()->updateOrCreate(['pengguna_id' => $user->id], $data);
        });

        return back()->with('sukses', 'Profil berhasil diperbarui.');
    }

    public function ubahPassword(Request $request)
    {
        $request->validate([
            'password_lama' => 'required|current_password',
            'password_baru' => 'required|min:8|different:password_lama',
        ], [
            'password_lama.required'         => 'Password lama wajib diisi.',
            'password_lama.current_password' => 'Password lama salah.',
            'password_baru.required'         => 'Password baru wajib diisi.',
            'password_baru.min'              => 'Password baru minimal 8 karakter.',
            'password_baru.different'        => 'Password baru harus berbeda dengan password lama.',
        ]);

        $request->user()->update(['password' => $request->password_baru]);

        return back()->with('sukses', 'Password berhasil diubah.');
    }
}