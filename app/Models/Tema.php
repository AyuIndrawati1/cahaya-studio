<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tema extends Model
{
    protected $table = 'tema';

    protected $fillable = ['nama', 'foto', 'keterangan', 'aktif'];

    protected $casts = ['aktif' => 'boolean'];

    public function scopeAktif($query)
    {
        return $query->where('aktif', true);
    }

    // Alamat foto contoh tema (null jika belum ada foto)
    public function urlFoto(): ?string
    {
        return $this->foto ? asset('storage/'.$this->foto) : null;
    }
}