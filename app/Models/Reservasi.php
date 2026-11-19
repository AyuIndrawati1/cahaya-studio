<?php

namespace App\Models;

use App\Services\FotograferService;
use App\Services\JadwalService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Reservasi extends Model
{
    protected $table = 'reservasi';
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'tanggal'           => 'date',
            'total_harga'       => 'decimal:2',
            'subtotal'          => 'decimal:2',
            'biaya_tambahan'    => 'decimal:2',
            'biaya_tema'        => 'decimal:2',
            'biaya_addon'       => 'decimal:2',
            'biaya_orang'       => 'decimal:2',
            'izin_publikasi'    => 'boolean',
            'diskon'            => 'decimal:2',
            'gaji'              => 'decimal:2',
            'batas_bayar'       => 'datetime',
            'gaji_dibayar_pada' => 'datetime',
            'checkin_pada'      => 'datetime',
            'dibatalkan_pada'   => 'datetime',
            'dikembalikan_pada' => 'datetime',
            'difollowup_pada'   => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Reservasi $r) {
            if (! $r->tanggal || ! $r->jam_mulai || ! $r->jam_selesai) {
                return;
            }

            $tanggal = Carbon::parse($r->tanggal)->toDateString();
            $mulai   = substr($r->jam_mulai, 0, 5);
            $selesai = substr($r->jam_selesai, 0, 5);

            // Lengkapi durasi & subtotal jika belum diisi
            if (! $r->durasi_menit) {
                $r->durasi_menit = Carbon::parse($mulai)->diffInMinutes(Carbon::parse($selesai));
            }
            if ($r->subtotal === null) {
                $r->subtotal = $r->total_harga;
            }

            // Ruang studio otomatis: ruang pertama yang kosong
            if (! $r->ruang_id) {
                $r->ruang_id = app(JadwalService::class)->ruangTersedia($tanggal, $mulai, $selesai);
            }

            // Fotografer otomatis: yang tersedia & tugasnya paling sedikit hari itu
            // (paket tanpa fotografer, misalnya Self Studio, dilewati)
            $butuhFotografer = (bool) (Paket::find($r->paket_id)?->butuh_fotografer ?? true);
            if (! $r->fotografer_id && $butuhFotografer) {
                $daftar   = app(FotograferService::class)->daftar($tanggal, $mulai, $selesai);
                $tersedia = collect($daftar)->filter(fn ($f) => data_get($f, 'bisa'));

                if ($tersedia->isNotEmpty()) {
                    $pilihan = $tersedia->sortBy(fn ($f) => static::where('fotografer_id', data_get($f, 'id'))
                        ->whereDate('tanggal', $tanggal)
                        ->whereNotIn('status', ['Dibatalkan', 'Kedaluwarsa'])
                        ->count()
                    )->first();

                    $r->fotografer_id = data_get($pilihan, 'id');
                }
            }
        });

        // Gaji fotografer tercatat otomatis saat status menjadi Selesai (sesuai cara gajinya)
        static::saving(function (Reservasi $r) {
            if ($r->status === 'Selesai' && $r->fotografer_id && $r->gaji === null) {
                $r->gaji = $r->fotografer?->gajiSesi($r) ?? 0;
            } elseif ($r->status !== 'Selesai' && $r->gaji_dibayar_pada === null) {
                $r->gaji = null; // batal selesai -> gaji tidak dihitung
            }
        });
    }

    public function pelanggan()
    {
        return $this->belongsTo(Pelanggan::class, 'pelanggan_id');
    }

    public function paket()
    {
        return $this->belongsTo(Paket::class, 'paket_id');
    }

    public function fotografer()
    {
        return $this->belongsTo(User::class, 'fotografer_id');
    }

    public function pembayaran()
    {
        return $this->hasMany(Pembayaran::class, 'reservasi_id');
    }

    public function galeri()
    {
        return $this->hasOne(Galeri::class, 'reservasi_id');
    }

    public function ruang()
    {
        return $this->belongsTo(RuangStudio::class, 'ruang_id');
    }

    public function item()
    {
        return $this->hasMany(ReservasiItem::class, 'reservasi_id');
    }

    // Tema / background yang dipilih (bisa lebih dari satu)
    public function tema()
    {
        return $this->hasMany(ReservasiTema::class, 'reservasi_id');
    }

    // Add-on yang dipilih
    public function addon()
    {
        return $this->hasMany(ReservasiAddon::class, 'reservasi_id');
    }

    // Membuat kode unik reservasi, contoh: CS-0001, CS-0002, ...
    public static function buatKode(): string
    {
        $berikutnya = (static::max('id') ?? 0) + 1;

        do {
            $kode = 'CS-' . str_pad($berikutnya, 4, '0', STR_PAD_LEFT);
            $berikutnya++;
        } while (static::where('kode_reservasi', $kode)->exists());

        return $kode;
    }

    // Reservasi online yang melewati batas bayar -> Kedaluwarsa (jadwal dibuka kembali)
    public static function batalkanKedaluwarsa(): int
    {
        return static::where('status', 'Menunggu Pembayaran')
            ->whereNotNull('batas_bayar')
            ->where('batas_bayar', '<', now())
            ->update(['status' => 'Kedaluwarsa', 'dibatalkan_pada' => now()]);
    }

    // Total yang sudah dibayar (online + di studio)
    public function sudahDibayar(): float
    {
        return (float) $this->pembayaran()->where('status', 'Berhasil')->sum('jumlah');
    }

    // Uang yang dikembalikan jika batal / tidak hadir (persen dari yang sudah dibayar)
    public function hitungPengembalian(): float
    {
        return round($this->sudahDibayar() * Pengaturan::persenPengembalian() / 100);
    }

    // Sisa yang harus dilunasi di studio
    public function sisaTagihan(): float
    {
        return max(0, (float) $this->total_harga - $this->sudahDibayar());
    }

    // Catat gaji untuk sesi Selesai yang belum tercatat (misalnya data lama)
    public static function catatGajiTertinggal(): void
    {
        static::with(['paket', 'fotografer'])
            ->where('status', 'Selesai')
            ->whereNotNull('fotografer_id')
            ->whereNull('gaji')
            ->get()
            ->each(function (Reservasi $r) {
                $r->gaji = $r->fotografer?->gajiSesi($r) ?? 0;
                $r->saveQuietly();
            });
    }
}