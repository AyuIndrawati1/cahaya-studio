<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Pengaturan extends Model
{
    protected $table = 'pengaturan';
    protected $guarded = ['id'];

    // Contoh: Pengaturan::ambil('batas_bayar_menit', 15)
    public static function ambil(string $kunci, $bawaan = null)
    {
        return static::where('kunci', $kunci)->value('nilai') ?? $bawaan;
    }

    public static function angka(string $kunci, int $bawaan = 0): int
    {
        return (int) static::ambil($kunci, $bawaan);
    }

    // Untuk saklar aktif/nonaktif, contoh: Pengaturan::aktif('fitur_gaji')
    public static function aktif(string $kunci, bool $bawaan = true): bool
    {
        return (bool) static::angka($kunci, $bawaan ? 1 : 0);
    }

    // Persen uang yang dikembalikan saat batal / tidak hadir
    public static function persenPengembalian(): int
    {
        return max(0, min(100, static::angka('pengembalian_persen', 50)));
    }

    // Kalimat kebijakan pembatalan untuk ditampilkan ke pelanggan
    public static function kebijakanBatal(): string
    {
        $persen = static::persenPengembalian();
        $uang   = $persen > 0 ? "uang dikembalikan {$persen}%" : 'pembayaran tidak dikembalikan';

        return "Jika batal atau tidak hadir, {$uang}. Jadwal dapat dipindah (reschedule) dengan menghubungi admin.";
    }

    // Menyimpan / mengubah nilai pengaturan
    public static function simpan(string $kunci, $nilai): void
    {
        DB::table('pengaturan')->updateOrInsert(['kunci' => $kunci], ['nilai' => (string) $nilai]);
    }
}
