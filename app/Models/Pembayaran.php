<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pembayaran extends Model
{
    protected $table = 'pembayaran';
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'jumlah'       => 'decimal:2',
            'dibayar_pada' => 'datetime',
        ];
    }

    public function reservasi()
    {
        return $this->belongsTo(Reservasi::class, 'reservasi_id');
    }

    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}