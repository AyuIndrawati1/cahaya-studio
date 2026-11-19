<?php

namespace Database\Seeders;

use App\Models\JadwalOperasional;
use App\Models\Pelanggan;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ===== 1. Akun pengguna =====
        User::updateOrCreate(['email' => 'admin@cahayastudio.id'], [
            'nama' => 'Admin Cahaya Studio',
            'no_wa' => '081200000001',
            'password' => 'admin123',
            'peran' => 'Admin',
            'aktif' => true,
        ]);

        // Fotografer = pemilik studio (tidak digaji)
        User::updateOrCreate(['email' => 'fotografer@cahayastudio.id'], [
            'nama' => 'Fahrul Uzair',
            'no_wa' => '081200000002',
            'password' => 'foto123',
            'peran' => 'Fotografer',
            'aktif' => true,
            'skema_gaji' => 'tidak_digaji',
            'nilai_gaji' => 0,
        ]);

        $akunPelanggan = User::updateOrCreate(['email' => 'pelanggan@gmail.com'], [
            'nama' => 'Pelanggan Contoh',
            'no_wa' => '081200000003',
            'password' => 'pelanggan123',
            'peran' => 'Pelanggan',
            'aktif' => true,
        ]);

        Pelanggan::updateOrCreate(['pengguna_id' => $akunPelanggan->id], [
            'nama' => $akunPelanggan->nama,
            'no_wa' => $akunPelanggan->no_wa,
            'email' => $akunPelanggan->email,
        ]);

        // ===== 2. Jam operasional asli Cahaya Studio =====
        // Senin–Sabtu 09.00–20.30, Minggu 09.00–15.00
        $jadwal = [
            ['Senin',  '09:00', '20:30', false],
            ['Selasa', '09:00', '20:30', false],
            ['Rabu',   '09:00', '20:30', false],
            ['Kamis',  '09:00', '20:30', false],
            ['Jumat',  '09:00', '20:30', false],
            ['Sabtu',  '09:00', '20:30', false],
            ['Minggu', '09:00', '15:00', false],
        ];
        foreach ($jadwal as [$hari, $buka, $tutup, $libur]) {
            JadwalOperasional::updateOrCreate(['hari' => $hari], [
                'jam_buka' => $buka,
                'jam_tutup' => $tutup,
                'libur' => $libur,
            ]);
        }

        // ===== 3. Data asli studio: profil, tema, paket, add-on =====
        $this->call(CahayaStudioSeeder::class);
    }
}
