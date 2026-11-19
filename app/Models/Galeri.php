<?php

namespace App\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class Galeri extends Model
{
    protected $table = 'galeri';
    protected $guarded = ['id'];
    protected $hidden = ['pin_hash', 'pin_terenkripsi'];

    protected function casts(): array
    {
        return [
            'aktif_sampai'    => 'datetime',
            'hapus_pada'      => 'datetime',
            'terkunci_sampai' => 'datetime',
        ];
    }

    public function reservasi()
    {
        return $this->belongsTo(Reservasi::class, 'reservasi_id');
    }

    public function foto()
    {
        return $this->hasMany(Foto::class, 'galeri_id');
    }

    // Galeri masih bisa dibuka jika sudah dikirim dan belum lewat masa aktif
    public function masihAktif(): bool
    {
        return $this->aktif_sampai !== null && now()->lt($this->aktif_sampai);
    }

    // Galeri sudah dikirim ke akun pelanggan dan masih aktif
    public function bisaDibuka(): bool
    {
        return $this->status_pengerjaan === 'Terkirim' && $this->masihAktif();
    }

    // PIN asli untuk ditampilkan di akun pemilik (null jika PIN lama/belum dibuat)
    public function pinAsli(): ?string
    {
        if (! $this->pin_terenkripsi) {
            return null;
        }

        try {
            return Crypt::decryptString($this->pin_terenkripsi);
        } catch (DecryptException $e) {
            return null;
        }
    }
}
