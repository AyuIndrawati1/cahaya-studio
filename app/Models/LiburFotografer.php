<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LiburFotografer extends Model
{
    protected $table = 'libur_fotografer';
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }

    public function fotografer()
    {
        return $this->belongsTo(User::class, 'fotografer_id');
    }
}