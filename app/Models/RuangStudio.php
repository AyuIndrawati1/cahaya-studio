<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RuangStudio extends Model
{
    protected $table = 'ruang_studio';
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }

    public function reservasi()
    {
        return $this->hasMany(Reservasi::class, 'ruang_id');
    }

    public function scopeAktif($query)
    {
        return $query->where('aktif', true);
    }
}