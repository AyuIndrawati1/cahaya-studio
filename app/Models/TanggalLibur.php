<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TanggalLibur extends Model
{
    protected $table = 'tanggal_libur';
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }

    public static function cekLibur(string $tanggal): bool
    {
        return static::whereDate('tanggal', $tanggal)->exists();
    }
}