<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GajiBulanan extends Model
{
    protected $table = 'gaji_bulanan';
    protected $guarded = ['id'];

    protected $casts = [
        'jumlah'       => 'decimal:2',
        'dibayar_pada' => 'datetime',
    ];

    public function fotografer()
    {
        return $this->belongsTo(User::class, 'fotografer_id');
    }
}
