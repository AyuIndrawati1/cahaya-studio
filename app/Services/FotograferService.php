<?php

namespace App\Services;

use App\Models\LiburFotografer;
use App\Models\Reservasi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class FotograferService
{
    // Mengembalikan alasan fotografer TIDAK bisa ditugaskan, atau null jika bisa
    public function alasanTidakBisa(User $fotografer, string $tanggal, string $mulai, string $selesai, ?int $abaikanReservasiId = null): ?string
    {
        if ($fotografer->peran !== 'Fotografer' || ! $fotografer->aktif) {
            return 'akun tidak aktif';
        }

        $libur = LiburFotografer::where('fotografer_id', $fotografer->id)
            ->whereDate('tanggal', $tanggal)
            ->first();
        if ($libur) {
            return 'libur' . ($libur->keterangan ? " ({$libur->keterangan})" : '');
        }

        $mulai   = Carbon::parse($mulai)->format('H:i:s');
        $selesai = Carbon::parse($selesai)->format('H:i:s');

        $bentrok = Reservasi::where('fotografer_id', $fotografer->id)
            ->whereDate('tanggal', $tanggal)
            ->where('status', '!=', 'Dibatalkan')
            ->when($abaikanReservasiId, fn ($q) => $q->where('id', '!=', $abaikanReservasiId))
            ->where('jam_mulai', '<', $selesai)
            ->where('jam_selesai', '>', $mulai)
            ->first();
        if ($bentrok) {
            return "bertugas di {$bentrok->kode_reservasi}";
        }

        return null;
    }

    // Daftar semua fotografer aktif beserta status bisa/tidaknya
    public function daftar(string $tanggal, string $mulai, string $selesai, ?int $abaikanReservasiId = null): Collection
    {
        return User::where('peran', 'Fotografer')->where('aktif', true)->orderBy('nama')->get()
            ->map(function ($f) use ($tanggal, $mulai, $selesai, $abaikanReservasiId) {
                $alasan = $this->alasanTidakBisa($f, $tanggal, $mulai, $selesai, $abaikanReservasiId);

                return [
                    'id'     => $f->id,
                    'nama'   => $f->nama,
                    'bisa'   => $alasan === null,
                    'alasan' => $alasan,
                ];
            });
    }

    // Untuk validasi saat menyimpan: null jika boleh, atau pesan kesalahan
    public function cekPenugasan(?int $fotograferId, string $tanggal, string $mulai, string $selesai, ?int $abaikanReservasiId = null): ?string
    {
        if (! $fotograferId) {
            return null; // belum ditugaskan, boleh
        }

        $fotografer = User::find($fotograferId);
        if (! $fotografer) {
            return 'Fotografer tidak ditemukan.';
        }

        $alasan = $this->alasanTidakBisa($fotografer, $tanggal, $mulai, $selesai, $abaikanReservasiId);

        return $alasan ? "{$fotografer->nama} tidak bisa ditugaskan: {$alasan}." : null;
    }
}