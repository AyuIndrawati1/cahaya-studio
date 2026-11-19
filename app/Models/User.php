<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $table = 'pengguna';

    protected $fillable = ['nama', 'email', 'no_wa', 'password', 'peran', 'aktif', 'skema_gaji', 'nilai_gaji'];

    protected $hidden = ['password', 'remember_token'];

    // Pilihan cara gaji fotografer
    public const SKEMA_GAJI = [
        'tidak_digaji' => 'Tidak digaji',
        'per_paket'    => 'Per sesi menurut paket',
        'persen'       => 'Persentase harga paket',
        'bulanan'      => 'Gaji tetap bulanan',
    ];

    protected function casts(): array
    {
        return [
            'password'   => 'hashed',
            'aktif'      => 'boolean',
            'nilai_gaji' => 'decimal:2',
        ];
    }

    // Akun pelanggan terhubung dengan satu data pelanggan
    public function pelanggan()
    {
        return $this->hasOne(Pelanggan::class, 'pengguna_id');
    }

    // Fotografer punya banyak reservasi yang ditugaskan
    public function tugasReservasi()
    {
        return $this->hasMany(Reservasi::class, 'fotografer_id');
    }

    // Admin mencatat banyak pembayaran di kasir
    public function pembayaranDicatat()
    {
        return $this->hasMany(Pembayaran::class, 'admin_id');
    }

    // Fotografer punya banyak tanggal libur
    public function libur()
    {
        return $this->hasMany(LiburFotografer::class, 'fotografer_id');
    }

    // Catatan gaji bulanan (untuk skema gaji tetap bulanan)
    public function gajiBulanan()
    {
        return $this->hasMany(GajiBulanan::class, 'fotografer_id');
    }

    public function isAdmin(): bool      { return $this->peran === 'Admin'; }
    public function isFotografer(): bool { return $this->peran === 'Fotografer'; }
    public function isPelanggan(): bool  { return $this->peran === 'Pelanggan'; }

    public function skemaGaji(): string
    {
        return array_key_exists($this->skema_gaji, self::SKEMA_GAJI) ? $this->skema_gaji : 'per_paket';
    }

    // Contoh: "Persentase harga paket (20%)"
    public function labelSkemaGaji(): string
    {
        $nilai = (float) $this->nilai_gaji;

        return match ($this->skemaGaji()) {
            'persen'  => self::SKEMA_GAJI['persen'].' ('.rtrim(rtrim(number_format($nilai, 2, ',', '.'), '0'), ',').'%)',
            'bulanan' => self::SKEMA_GAJI['bulanan'].' (Rp'.number_format($nilai, 0, ',', '.').')',
            default   => self::SKEMA_GAJI[$this->skemaGaji()],
        };
    }

    // Gaji untuk satu sesi pemotretan, sesuai cara gaji fotografer ini
    public function gajiSesi(Reservasi $reservasi): float
    {
        $paket = $reservasi->paket;

        return match ($this->skemaGaji()) {
            'tidak_digaji', 'bulanan' => 0,
            'persen'  => round(((float) ($paket->harga ?? 0)) * (float) $this->nilai_gaji / 100),
            default   => (float) ($paket->gaji_fotografer ?? 0),
        };
    }
}
