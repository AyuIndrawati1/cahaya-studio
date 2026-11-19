<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JadwalOperasional extends Model
{
    protected $table = 'jadwal_operasional';
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['libur' => 'boolean'];
    }
}