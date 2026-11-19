<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Portofolio extends Model
{
    protected $table = 'portofolio';

    protected $fillable = ['foto', 'judul', 'urutan'];

    public function urlFoto(): string
    {
        return asset('storage/'.$this->foto);
    }
}
