<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReservasiItem extends Model
{
    protected $table = 'reservasi_item';
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['harga' => 'decimal:2'];
    }

    public function reservasi()
    {
        return $this->belongsTo(Reservasi::class, 'reservasi_id');
    }

    public function paket()
    {
        return $this->belongsTo(Paket::class, 'paket_id');
    }
}