<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class Promo extends Model
{
    protected $table = 'promo';

    protected $fillable = ['nama', 'keterangan', 'jenis', 'nilai', 'kategori', 'mulai', 'selesai', 'aktif'];

    protected $casts = [
        'nilai'   => 'float',
        'mulai'   => 'date',
        'selesai' => 'date',
        'aktif'   => 'boolean',
        'kategori'=> 'array', // bisa lebih dari satu kategori; kosong = semua paket
    ];

    // Apakah promo ini berlaku untuk kategori paket tersebut
    public function berlakuUntuk(?string $kategoriPaket): bool
    {
        return empty($this->kategori) || in_array($kategoriPaket, $this->kategori, true);
    }

    // Contoh: "Semua paket" atau "Pas Foto, Family"
    public function labelKategori(): string
    {
        return empty($this->kategori) ? 'Semua paket' : implode(', ', $this->kategori);
    }

    // Promo yang sedang berlaku pada tanggal tertentu (default: hari ini)
    public function scopeBerlaku($query, $tanggal = null)
    {
        $t = $tanggal ?? today()->toDateString();

        return $query->where('aktif', true)->whereDate('mulai', '<=', $t)->whereDate('selesai', '>=', $t);
    }

    // Besar potongan promo ini untuk sekumpulan paket
    public function potongan(Collection $semuaPaket): float
    {
        $berlakuUntuk = $semuaPaket->filter(fn ($p) => $this->berlakuUntuk($p->kategori));
        $dasar = (float) $berlakuUntuk->sum('harga');
        if ($dasar <= 0) {
            return 0;
        }

        return $this->jenis === 'nominal'
            ? min($this->nilai, $dasar)
            : round($dasar * $this->nilai / 100);
    }

    // Promo terbaik (potongan terbesar) untuk paket-paket ini
    public static function terbaik(Collection $semuaPaket): ?array
    {
        return static::berlaku()->get()
            ->map(fn ($p) => ['promo' => $p, 'potongan' => $p->potongan($semuaPaket)])
            ->filter(fn ($x) => $x['potongan'] > 0)
            ->sortByDesc('potongan')
            ->first();
    }

    // Label singkat, contoh: "10%" atau "Rp15.000"
    public function label(): string
    {
        return $this->jenis === 'nominal'
            ? 'Rp'.number_format($this->nilai, 0, ',', '.')
            : rtrim(rtrim(number_format($this->nilai, 2, ',', '.'), '0'), ',').'%';
    }

    // Data ringkas untuk JavaScript
    public static function untukJs(): array
    {
        return static::berlaku()->get()->map(fn ($p) => [
            'id' => $p->id, 'nama' => $p->nama, 'jenis' => $p->jenis, 'nilai' => (float) $p->nilai, 'kategori' => array_values($p->kategori ?? []),
        ])->values()->all();
    }
}
