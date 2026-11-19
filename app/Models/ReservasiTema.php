<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReservasiTema extends Model
{
    protected $table = 'reservasi_tema';

    protected $fillable = ['reservasi_id', 'tema_id', 'harga'];

    protected $casts = ['harga' => 'float'];

    public function reservasi()
    {
        return $this->belongsTo(Reservasi::class);
    }

    public function tema()
    {
        return $this->belongsTo(Tema::class);
    }
}