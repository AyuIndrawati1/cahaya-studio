<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReservasiAddon extends Model
{
    protected $table = 'reservasi_addon';

    protected $fillable = ['reservasi_id', 'addon_id', 'jumlah', 'harga'];

    protected $casts = [
        'jumlah' => 'integer',
        'harga'  => 'float',
    ];

    public function reservasi()
    {
        return $this->belongsTo(Reservasi::class);
    }

    public function addon()
    {
        return $this->belongsTo(Addon::class);
    }

    // Harga satuan x jumlah
    public function getSubtotalAttribute(): float
    {
        return $this->harga * $this->jumlah;
    }
}