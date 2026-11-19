<?php

namespace Database\Seeders;

use App\Models\Addon;
use App\Models\Paket;
use App\Models\ProfilStudio;
use App\Models\Tema;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data asli Cahaya Studio (dari pricelist studio, November 2026).
 * Jalankan: php artisan db:seed --class=CahayaStudioSeeder
 * Aman dijalankan ulang: data diperbarui berdasarkan nama, tidak dobel.
 */
class CahayaStudioSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $tema = $this->isiTema();
            $this->isiPaket($tema);
            $this->isiAddon();
            $this->isiProfil();
        });

        $this->command?->info('Data Cahaya Studio berhasil dimasukkan: 18 paket, 12 tema, 6 add-on, profil studio.');
    }

    // ================= TEMA / BACKGROUND =================
    private function isiTema(): array
    {
        $daftar = [
            // Warna background polos
            'Merah'          => ['tema/warna-merah.jpg', 'Warna polos (pas foto)'],
            'Biru'           => ['tema/warna-biru.jpg', 'Warna polos (pas foto & couple)'],
            'Putih'          => ['tema/warna-putih.jpg', 'Warna polos'],
            'Kuning'         => ['tema/warna-kuning.jpg', 'Warna polos (pas foto)'],
            'Coklat'         => ['tema/warna-coklat.jpg', 'Warna polos'],
            'Tosca'          => ['tema/warna-tosca.jpg', 'Warna polos'],
            'Hitam'          => ['tema/warna-hitam.jpg', 'Warna polos (pas foto)'],
            'Abu-abu'        => ['tema/warna-abu-abu.jpg', 'Warna polos'],
            // Set ruangan
            'Seamless Paper'        => ['tema/warna-seamless-paper.jpg', 'Latar kertas polos tanpa sambungan'],
            'Ruang Putih Klasik'    => ['tema/ruang-putih-klasik.jpg', 'Dinding panel putih, lampu & bunga'],
            'Ruang Hijau Panel Kayu'=> ['tema/ruang-hijau-panel-kayu.jpg', 'Dinding hijau sage & panel kayu'],
            'Ruang Lengkung Krem'   => ['tema/ruang-lengkung-krem.jpg', 'Lengkungan krem & aksen kayu'],
        ];

        $id = [];
        foreach ($daftar as $nama => [$foto, $ket]) {
            $t = Tema::updateOrCreate(['nama' => $nama], ['foto' => $foto, 'keterangan' => $ket, 'aktif' => true]);
            $id[$nama] = $t->id;
        }
        // Tema percobaan lama dinonaktifkan (tidak dihapus)
        Tema::whereNotIn('nama', array_keys($daftar))->update(['aktif' => false]);

        return $id;
    }

    // ================= PAKET =================
    private function isiPaket(array $tema): void
    {
        $warnaSelf    = ['Coklat', 'Tosca', 'Putih', 'Abu-abu'];
        $warnaPasFoto = ['Merah', 'Biru', 'Putih', 'Kuning', 'Coklat', 'Tosca', 'Hitam', 'Abu-abu'];
        $ruangan      = ['Seamless Paper', 'Ruang Putih Klasik', 'Ruang Hijau Panel Kayu', 'Ruang Lengkung Krem'];

        $selfStudio = fn ($menit) => "Durasi {$menit} menit\nMaksimal 3 orang\n1 warna background\nFree cetak 1 pcs foto 4R\nFree all soft file\nFree all property";
        $momen      = fn ($menit) => "Maksimal 5 orang\n{$menit} menit foto\n1 pcs cetak foto 10RS\nAll soft file (galeri digital)\n1 tema background";
        $couple     = "Maksimal 6 take pas foto\nSoft file\nCetak 12 pcs 2x3\nCetak 12 pcs 3x4\nCetak 8 pcs 4x6";

        // nama => [kategori, harga, menit, isi, maks orang, biaya lebih, cara, butuh fotografer, tema]
        $daftar = [
            'Self Studio Basic'      => ['Self Studio', 40000, 10, $selfStudio(10), 3, 10000, 'per_orang', false, $warnaSelf],
            'Self Studio Standart'   => ['Self Studio', 50000, 15, $selfStudio(15), 3, 10000, 'per_orang', false, $warnaSelf],
            'Self Studio Premium'    => ['Self Studio', 70000, 20, $selfStudio(20), 3, 10000, 'per_orang', false, $warnaSelf],

            'Pas Foto Setengah Badan'=> ['Pas Foto', 25000, 10, "Untuk 1 orang\n1 warna background\nMaksimal 3 take\nSoft file", 1, 0, 'per_orang', true, $warnaPasFoto],
            'Pas Foto Seluruh Badan' => ['Pas Foto', 35000, 10, "Untuk 1 orang\n1 warna background\nMaksimal 3 take\nSoft file", 1, 0, 'per_orang', true, $warnaPasFoto],
            'Pas Foto Portofolio'    => ['Pas Foto', 120000, 20, "Untuk 1 orang\n1 warna background\n5 file foto edit\nSoft file", 1, 0, 'per_orang', true, $warnaPasFoto],

            'Pas Foto Couple 1'      => ['Pas Foto Couple', 80000, 15, $couple, 2, 0, 'per_orang', true, ['Biru']],
            'Pas Foto Couple 2'      => ['Pas Foto Couple', 100000, 15, $couple."\n2 take foto bebas", 2, 0, 'per_orang', true, ['Biru']],
            'Pas Foto Couple 3'      => ['Pas Foto Couple', 150000, 20, $couple."\n10 take foto bebas\nCetak 1 pcs 4R", 2, 0, 'per_orang', true, ['Biru']],

            'Family Package 1'       => ['Family', 150000, 15, $momen(15), 5, 50000, 'sekali', true, $ruangan],
            'Family Package 2'       => ['Family', 200000, 25, $momen(25), 5, 50000, 'sekali', true, $ruangan],
            'Graduation Package 1'   => ['Graduation', 150000, 15, $momen(15), 5, 50000, 'sekali', true, $ruangan],
            'Graduation Package 2'   => ['Graduation', 200000, 25, $momen(25), 5, 50000, 'sekali', true, $ruangan],
            'Maternity Package 1'    => ['Maternity', 150000, 15, $momen(15), 5, 50000, 'sekali', true, $ruangan],
            'Maternity Package 2'    => ['Maternity', 200000, 25, $momen(25), 5, 50000, 'sekali', true, $ruangan],
            "Kid's Birthday Package 1" => ["Kid's Birthday", 200000, 20, $momen(20), 5, 50000, 'sekali', true, $ruangan],
            "Kid's Birthday Package 2" => ["Kid's Birthday", 250000, 30, $momen(30), 5, 50000, 'sekali', true, $ruangan],

            'Pre-Wedding Package'    => ['Pre-Wedding', 300000, 45, "Durasi foto 45 menit\nAll soft file (galeri digital)\n1 tema background", null, 0, 'per_orang', true, $ruangan],
        ];

        foreach ($daftar as $nama => [$kategori, $harga, $menit, $isi, $maks, $lebih, $cara, $fotografer, $temaPaket]) {
            $p = Paket::firstOrNew(['nama_paket' => $nama]);
            $p->forceFill([
                'nama_paket'         => $nama,
                'kategori'           => $kategori,
                'harga'              => $harga,
                'durasi_menit'       => $menit,
                'isi_paket'          => $isi,
                'aktif'              => true,
                'jumlah_tema_gratis' => 1,
                'maks_orang'         => $maks,
                'biaya_lebih_orang'  => $lebih,
                'cara_lebih_orang'   => $cara,
                'butuh_fotografer'   => $fotografer,
            ])->save();

            DB::table('paket_tema')->where('paket_id', $p->id)->delete();
            foreach ($temaPaket as $namaTema) {
                DB::table('paket_tema')->insert(['paket_id' => $p->id, 'tema_id' => $tema[$namaTema]]);
            }
        }

        // Paket percobaan lama dinonaktifkan (riwayat reservasinya tetap aman)
        Paket::whereNotIn('nama_paket', array_keys($daftar))->update(['aktif' => false]);
    }

    // ================= ADD-ON =================
    private function isiAddon(): void
    {
        $daftar = [
            'Cetak Foto 4R'              => [5000, 'lembar', null],
            'Cetak Foto 10RS'            => [15000, 'lembar', null],
            'Soft File DVD'              => [10000, 'pcs', 'Untuk pas foto'],
            'Cetak Pas Foto 4x6 (8 pcs)' => [10000, 'set', 'Doff kulit jeruk'],
            'Cetak Pas Foto 3x4 (9 pcs)' => [10000, 'set', 'Doff kulit jeruk'],
            'Cetak Pas Foto 2x3 (16 pcs)'=> [10000, 'set', 'Doff kulit jeruk'],
            'Aksesoris Foto'             => [0, 'set', 'Tulis aksesoris yang diinginkan di catatan'],
        ];

        foreach ($daftar as $nama => [$harga, $satuan, $ket]) {
            Addon::updateOrCreate(['nama' => $nama], ['harga' => $harga, 'satuan' => $satuan, 'keterangan' => $ket, 'aktif' => true]);
        }
        Addon::whereNotIn('nama', array_keys($daftar))->update(['aktif' => false]);
    }

    // ================= PROFIL STUDIO =================
    private function isiProfil(): void
    {
        $profil = ProfilStudio::firstOrCreate(['id' => 1], ['nama_studio' => 'Cahaya Studio']);

        $profil->update([
            'nama_studio'      => 'Cahaya Studio',
            'slogan'           => 'Abadikan Momen Indahmu',
            'alamat'           => 'Dusun Ngaren, Plosogenuk, Kabupaten Jombang, Jawa Timur 61461',
            'no_kontak'        => '085745993333',
            'jam_operasional'  => 'Senin–Sabtu 09.00–20.30 · Minggu 09.00–15.00',
            'tahun_berdiri'    => 2023,
            'jumlah_pelanggan' => 2000,
            'instagram'        => '_cahayastudio',
            'peta'             => 'https://maps.app.goo.gl/ZjvgTNAmnMX42FrA9',
            'logo'             => 'logo/cahaya-studio.png',
            'foto_sampul'      => 'sampul/ruang-putih-klasik.jpg',
            'tentang'          => "Cahaya Studio adalah studio foto di Plosogenuk, Jombang yang berdiri sejak 2023 dan telah melayani lebih dari 2.000 pelanggan.\n\nKami melayani pas foto, self studio, foto keluarga, wisuda, maternity, ulang tahun anak, hingga pre-wedding. Semua sesi dilakukan di dalam studio dengan pilihan set ruangan dan warna background, dan hasil foto diedit dengan warna standar Cahaya Studio.",
            'fasilitas'        => "Properti & aksesori gratis\nPilihan set ruangan & warna background\nCetak pas foto bisa ditunggu\nHasil edit selesai 1–7 hari kerja\nSemua soft file di galeri pribadi\nPesan & bayar online",
        ]);
    }
}
