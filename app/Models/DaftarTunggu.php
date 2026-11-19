<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DaftarTunggu extends Model
{
    protected $table = 'daftar_tunggu';

    protected $fillable = ['pelanggan_id', 'paket_id', 'tanggal', 'jam', 'status', 'dihubungi_pada'];

    protected $casts = [
        'tanggal'        => 'date',
        'dihubungi_pada' => 'datetime',
    ];

    public function pelanggan()
    {
        return $this->belongsTo(Pelanggan::class);
    }

    public function paket()
    {
        return $this->belongsTo(Paket::class);
    }

    // Jam yang sekarang sudah kosong untuk permintaan ini (dipakai admin)
    public function jamKosong(\App\Services\JadwalService $jadwal): array
    {
        if (! $this->paket || $this->tanggal->lt(today())) {
            return [];
        }
        $tanggal = $this->tanggal->toDateString();

        if ($this->jam) {
            return $jadwal->tersedia($this->paket, $tanggal, substr($this->jam, 0, 5)) ? [substr($this->jam, 0, 5)] : [];
        }

        return collect($jadwal->semuaSlot($this->paket, $tanggal))
            ->filter(fn ($s) => ($s['status'] ?? null) === 'kosong')->pluck('jam')->take(4)->values()->all();
    }

    public function scopeMasihMenunggu($query)
    {
        return $query->whereIn('status', ['Menunggu', 'Dihubungi'])->whereDate('tanggal', '>=', today()->toDateString());
    }
}
