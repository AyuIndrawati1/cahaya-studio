<?php

namespace App\Services;

use App\Models\JadwalOperasional;
use App\Models\Paket;
use App\Models\Pengaturan;
use App\Models\Reservasi;
use App\Models\RuangStudio;
use App\Models\TanggalLibur;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class JadwalService
{
    const HARI = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    // Status yang tidak lagi menempati jadwal
    const STATUS_TIDAK_MENGUNCI = ['Dibatalkan', 'Kedaluwarsa'];

    // Jarak antar jam mulai (default 15 menit, bisa diubah di Pengaturan)
    public function interval(): int
    {
        return max(5, Pengaturan::angka('interval_slot_menit', 15));
    }

    // Jam buka & tutup pada tanggal tertentu, atau null jika studio libur
    public function jamOperasional(string $tanggal): ?array
    {
        $tgl = Carbon::parse($tanggal);

        if (TanggalLibur::cekLibur($tgl->toDateString())) {
            return null;
        }

        $jadwal = JadwalOperasional::where('hari', self::HARI[$tgl->dayOfWeekIso])->first();
        if (! $jadwal || $jadwal->libur) {
            return null;
        }

        return [$jadwal->jam_buka, $jadwal->jam_tutup];
    }

    // Durasi dari paket atau langsung angka menit
    private function durasi(Paket|int $paketAtauDurasi): int
    {
        return $paketAtauDurasi instanceof Paket ? (int) $paketAtauDurasi->durasi_menit : (int) $paketAtauDurasi;
    }

    // Daftar id ruang studio yang aktif
    public function daftarRuang(): Collection
    {
        return RuangStudio::aktif()->orderBy('id')->pluck('id');
    }

    // Reservasi yang masih menempati jadwal pada tanggal tsb
    // (yang menunggu bayar tapi sudah lewat batas bayarnya dianggap sudah lepas)
    private function reservasiAktif(string $tanggal, ?int $abaikanReservasiId = null): Collection
    {
        return Reservasi::whereDate('tanggal', $tanggal)
            ->whereNotIn('status', self::STATUS_TIDAK_MENGUNCI)
            ->where(function ($q) {
                $q->where('status', '!=', 'Menunggu Pembayaran')
                  ->orWhereNull('batas_bayar')
                  ->orWhere('batas_bayar', '>', now());
            })
            ->when($abaikanReservasiId, fn ($q) => $q->where('id', '!=', $abaikanReservasiId))
            ->get(['id', 'kode_reservasi', 'ruang_id', 'jam_mulai', 'jam_selesai', 'status', 'batas_bayar']);
    }

    // Reservasi yang bertabrakan dengan rentang jam (di ruang tertentu, atau semua ruang)
    private function yangBentrok(Collection $reservasi, string $mulai, string $selesai, ?int $ruangId = null): Collection
    {
        return $reservasi->filter(function ($r) use ($mulai, $selesai, $ruangId) {
            $tabrak = substr($r->jam_mulai, 0, 5) < $selesai && substr($r->jam_selesai, 0, 5) > $mulai;
            $ruangSama = $ruangId === null || $r->ruang_id === null || (int) $r->ruang_id === $ruangId;

            return $tabrak && $ruangSama;
        });
    }

    // Ruang pertama yang kosong pada rentang jam tsb
    private function ruangKosongDari(Collection $reservasi, Collection $ruang, string $mulai, string $selesai): ?int
    {
        foreach ($ruang as $id) {
            if ($this->yangBentrok($reservasi, $mulai, $selesai, (int) $id)->isEmpty()) {
                return (int) $id;
            }
        }

        return null;
    }

    // Ruang yang tersedia (dipakai saat menyimpan reservasi)
    public function ruangTersedia(string $tanggal, string $mulai, string $selesai, ?int $abaikanReservasiId = null): ?int
    {
        return $this->ruangKosongDari(
            $this->reservasiAktif(Carbon::parse($tanggal)->toDateString(), $abaikanReservasiId),
            $this->daftarRuang(),
            Carbon::parse($mulai)->format('H:i'),
            Carbon::parse($selesai)->format('H:i')
        );
    }

    // Ganti paket (tambah waktu): apakah sesi boleh diperpanjang sampai jam selesai baru?
    // Sesuai kebijakan studio, hanya boleh jika sesudahnya tidak ada antrean di ruang yang sama
    // dan tidak melewati jam tutup. Hasil: null = boleh, teks = alasan tidak boleh.
    public function cekPerpanjang(Reservasi $reservasi, string $selesaiBaru): ?string
    {
        $tanggal     = $reservasi->tanggal->toDateString();
        $selesaiLama = substr($reservasi->jam_selesai, 0, 5);
        $selesaiBaru = Carbon::parse($selesaiBaru)->format('H:i');

        if ($selesaiBaru <= $selesaiLama) {
            return null; // waktunya tidak bertambah
        }

        $operasional = $this->jamOperasional($tanggal);
        if ($operasional && $selesaiBaru > substr($operasional[1], 0, 5)) {
            return 'Melewati jam tutup studio ('.substr($operasional[1], 0, 5).').';
        }

        $antre = $this->yangBentrok(
            $this->reservasiAktif($tanggal, $reservasi->id),
            $selesaiLama,
            $selesaiBaru,
            $reservasi->ruang_id ? (int) $reservasi->ruang_id : null
        )->sortBy('jam_mulai')->first();

        if ($antre) {
            return 'Ada antrean sesudahnya ('.$antre->kode_reservasi.' jam '.substr($antre->jam_mulai, 0, 5).').';
        }

        return null;
    }

    // Apakah rentang jam ini bentrok di SEMUA ruang?
    public function bentrok(string $tanggal, string $mulai, string $selesai, ?int $abaikanReservasiId = null): bool
    {
        return $this->ruangTersedia($tanggal, $mulai, $selesai, $abaikanReservasiId) === null;
    }

    // Semua jam mulai pada tanggal tsb + statusnya:
    // kosong, ditahan (sedang dipesan, belum dibayar), terisi, lewat
    public function semuaSlot(Paket|int $paketAtauDurasi, string $tanggal, ?int $abaikanReservasiId = null): array
    {
        $durasi = $this->durasi($paketAtauDurasi);
        $tgl    = Carbon::parse($tanggal)->startOfDay();

        if ($tgl->lt(today()) || $durasi <= 0) {
            return [];
        }

        $operasional = $this->jamOperasional($tanggal);
        if (! $operasional) {
            return [];
        }

        $buka      = $tgl->copy()->setTimeFromTimeString($operasional[0]);
        $tutup     = $tgl->copy()->setTimeFromTimeString($operasional[1]);
        $interval  = $this->interval();
        $reservasi = $this->reservasiAktif($tgl->toDateString(), $abaikanReservasiId);
        $ruang     = $this->daftarRuang();

        $slot = [];
        for ($mulai = $buka->copy(); $mulai->copy()->addMinutes($durasi)->lte($tutup); $mulai->addMinutes($interval)) {
            $selesai = $mulai->copy()->addMinutes($durasi);
            $m = $mulai->format('H:i');
            $s = $selesai->format('H:i');

            if ($mulai->lte(now())) {
                $slot[] = ['jam' => $m, 'selesai' => $s, 'status' => 'lewat'];
                continue;
            }

            $ruangKosong = $this->ruangKosongDari($reservasi, $ruang, $m, $s);
            if ($ruangKosong) {
                $slot[] = ['jam' => $m, 'selesai' => $s, 'status' => 'kosong', 'ruang_id' => $ruangKosong];
                continue;
            }

            // Penuh: apakah hanya ditahan oleh pesanan yang belum dibayar?
            $penghalang = $this->yangBentrok($reservasi, $m, $s);
            if ($penghalang->isNotEmpty() && $penghalang->every(fn ($r) => $r->status === 'Menunggu Pembayaran' && $r->batas_bayar)) {
                $lepas = $penghalang->max(fn ($r) => Carbon::parse($r->batas_bayar));
                $slot[] = [
                    'jam' => $m, 'selesai' => $s, 'status' => 'ditahan',
                    'sisa_menit' => max(1, (int) ceil(now()->diffInSeconds($lepas) / 60)),
                ];
            } else {
                $slot[] = ['jam' => $m, 'selesai' => $s, 'status' => 'terisi'];
            }
        }

        return $slot;
    }

    // Hanya jam yang kosong (dipakai kasir & pemeriksaan simpan)
    public function slotKosong(Paket|int $paketAtauDurasi, string $tanggal, ?int $abaikanReservasiId = null): array
    {
        return collect($this->semuaSlot($paketAtauDurasi, $tanggal, $abaikanReservasiId))
            ->where('status', 'kosong')->pluck('jam')->values()->all();
    }

    // Pemeriksaan ulang tepat sebelum menyimpan
    public function tersedia(Paket|int $paketAtauDurasi, string $tanggal, string $mulai, ?int $abaikanReservasiId = null): bool
    {
        return in_array(Carbon::parse($mulai)->format('H:i'), $this->slotKosong($paketAtauDurasi, $tanggal, $abaikanReservasiId), true);
    }

    public function jamSelesai(Paket|int $paketAtauDurasi, string $mulai): string
    {
        return Carbon::parse($mulai)->addMinutes($this->durasi($paketAtauDurasi))->format('H:i');
    }

    // Saran jam kosong terdekat (hari yang sama dulu, lalu hari-hari berikutnya)
    public function saranTerdekat(Paket|int $paketAtauDurasi, string $tanggal, ?string $jam = null, int $jumlah = 3): array
    {
        $hasil = [];
        $acuan = $jam ? Carbon::parse($tanggal.' '.$jam) : null;

        for ($h = 0; $h <= 14 && count($hasil) < $jumlah; $h++) {
            $tgl    = Carbon::parse($tanggal)->addDays($h)->toDateString();
            $kosong = collect($this->semuaSlot($paketAtauDurasi, $tgl))->where('status', 'kosong');

            if ($h === 0 && $acuan) {
                $kosong = $kosong->sortBy(fn ($s) => abs(Carbon::parse($tgl.' '.$s['jam'])->diffInMinutes($acuan, false)));
            }

            foreach ($kosong as $s) {
                if (count($hasil) >= $jumlah) {
                    break;
                }
                $hasil[] = [
                    'tanggal' => $tgl,
                    'jam'     => $s['jam'],
                    'label'   => Carbon::parse($tgl)->translatedFormat('D, d M').' · '.$s['jam'],
                ];
            }
        }

        return $hasil;
    }

    // Kunci jadwal sementara saat menyimpan (anti double order).
    // WAJIB dipanggil di dalam DB::transaction()
    public function kunciJadwal(): void
    {
        RuangStudio::query()->lockForUpdate()->get();
    }

    // Pesan yang ditampilkan jika tidak ada jam kosong
    public function alasanTidakAdaSlot(string $tanggal, array $semua = []): string
    {
        if (Carbon::parse($tanggal)->lt(today())) {
            return 'Tanggal sudah lewat.';
        }

        if ($this->jamOperasional($tanggal) === null) {
            return 'Studio libur pada tanggal ini.';
        }

        $status = collect($semua)->pluck('status');

        if ($status->isNotEmpty() && $status->every(fn ($s) => $s === 'lewat')) {
            return 'Jam operasional hari ini sudah lewat. Silakan pilih tanggal lain.';
        }

        if ($status->contains('ditahan')) {
            return 'Semua jam sedang dipesan. Jam yang tidak dibayar akan terbuka kembali dalam beberapa menit.';
        }

        if ($status->contains('lewat')) {
            return 'Jam yang tersisa hari ini sudah terisi. Silakan pilih tanggal lain.';
        }

        return 'Semua jam pada tanggal ini sudah terisi.';
    }
}