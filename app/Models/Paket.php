<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Paket extends Model
{
    protected $table = 'paket';
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'harga'           => 'decimal:2',
            'gaji_fotografer' => 'decimal:2',
            'aktif'           => 'boolean',
        ];
    }

    public function reservasi()
    {
        return $this->hasMany(Reservasi::class, 'paket_id');
    }

    // Hanya paket yang masih ditampilkan ke pelanggan
    public function scopeAktif($query)
    {
        return $query->where('aktif', true);
    }
}