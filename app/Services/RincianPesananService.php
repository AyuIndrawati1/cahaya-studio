<?php

namespace App\Services;

use App\Models\Addon;
use App\Models\Paket;
use App\Models\Pengaturan;
use App\Models\Promo;
use App\Models\Tema;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Satu tempat untuk menghitung isi & biaya pesanan.
 * Dipakai oleh pemesanan online dan Registrasi admin, jadi hasil hitungannya selalu sama.
 */
class RincianPesananService
{
    const MAKS_PAKET_TAMBAHAN = 4;

    public function __construct(private JadwalService $jadwal)
    {
    }

    // Maksimal tema per pesanan (studio saat ini: 1)
    public function maksTema(): int
    {
        return max(1, Pengaturan::angka('maks_tema_per_pesanan', 1));
    }

    // Tema yang boleh dipilih untuk daftar paket ini (gabungan semua paket)
    public function temaTersedia(Collection $semuaPaket): Collection
    {
        $ids = [];
        foreach ($semuaPaket as $p) {
            $milikPaket = DB::table('paket_tema')->where('paket_id', $p->id)->pluck('tema_id');
            if ($milikPaket->isEmpty()) {
                return Tema::aktif()->orderBy('nama')->get(); // paket tanpa pengaturan tema = semua tema boleh
            }
            $ids = array_merge($ids, $milikPaket->all());
        }

        return Tema::aktif()->whereIn('id', array_unique($ids))->orderBy('nama')->get();
    }

    // Data aturan orang dari paket utama (untuk tampilan & JavaScript)
    public function aturanOrang(Paket $paket): array
    {
        return [
            'maks'  => $paket->maks_orang ? (int) $paket->maks_orang : null,
            'biaya' => (int) ($paket->biaya_lebih_orang ?? 0),
            'cara'  => $paket->cara_lebih_orang ?: 'per_orang',
        ];
    }

    // Biaya kelebihan orang. null = jumlah orang melebihi batas yang diizinkan.
    public function biayaOrang(Paket $paket, int $jumlahOrang): ?int
    {
        $aturan = $this->aturanOrang($paket);
        if (! $aturan['maks'] || $jumlahOrang <= $aturan['maks']) {
            return 0;
        }
        if ($aturan['biaya'] <= 0) {
            return null; // paket ini tidak boleh lebih dari maks_orang
        }
        $lebih = $jumlahOrang - $aturan['maks'];

        return $aturan['cara'] === 'sekali' ? $aturan['biaya'] : $lebih * $aturan['biaya'];
    }

    public function hitung(Paket $paket, array $tambahanIds, ?int $durasiDiminta, array $temaIds, array $addonQty, int $jumlahOrang = 1): array
    {
        // ----- Paket -----
        $tambahan = collect($tambahanIds)->filter()->take(self::MAKS_PAKET_TAMBAHAN)
            ->map(fn ($id) => Paket::aktif()->find($id))
            ->filter()->values();

        $semuaPaket = collect([$paket])->merge($tambahan);
        $interval   = $this->jadwal->interval();

        // ----- Durasi: minimal = jumlah durasi semua paket, dibulatkan ke kelipatan slot -----
        $durasiMin   = (int) $semuaPaket->sum('durasi_menit');
        $durasiDasar = (int) (ceil($durasiMin / $interval) * $interval);
        $durasi      = max($durasiDasar, (int) $durasiDiminta);
        $durasi      = (int) (ceil($durasi / $interval) * $interval);

        $tambahMenit   = $durasi - $durasiDasar;
        $biayaTambahan = (int) ceil($tambahMenit / 15) * Pengaturan::angka('biaya_per_15_menit', 10000);
        $subtotal      = (float) $semuaPaket->sum('harga');

        // ----- Tema: hanya yang tersedia untuk paket, maksimal sesuai pengaturan -----
        $biayaPerTema = Pengaturan::angka('biaya_tema_tambahan', 10000);
        $jatahGratis  = (int) $semuaPaket->sum(fn ($p) => $p->jumlah_tema_gratis ?: 1);
        $tersedia     = $this->temaTersedia($semuaPaket)->keyBy('id');

        $tema = collect($temaIds)->map(fn ($id) => (int) $id)->unique()
            ->filter(fn ($id) => $tersedia->has($id))
            ->take($this->maksTema())->values()
            ->map(fn ($id, $urutan) => [
                'tema'  => $tersedia[$id],
                'harga' => $urutan < $jatahGratis ? 0 : $biayaPerTema,
            ]);
        $biayaTema = (float) $tema->sum('harga');

        // ----- Add-on -----
        $qty   = collect($addonQty)->map(fn ($j) => min(max((int) $j, 0), 20))->filter();
        $addon = Addon::aktif()->whereIn('id', $qty->keys())->orderBy('nama')->get()
            ->map(fn ($a) => ['addon' => $a, 'jumlah' => $qty[$a->id], 'harga' => (float) $a->harga])
            ->values();
        $biayaAddon = (float) $addon->sum(fn ($x) => $x['jumlah'] * $x['harga']);

        // ----- Orang -----
        $biayaOrang = $this->biayaOrang($paket, max(1, $jumlahOrang));

        // ----- Promo musiman: otomatis, dipilih yang paling menguntungkan -----
        $promo  = Promo::terbaik($semuaPaket);
        $diskon = (float) ($promo['potongan'] ?? 0);

        $total = max(0, $subtotal + $biayaTambahan + $biayaTema + $biayaAddon + (float) ($biayaOrang ?? 0) - $diskon);

        return [
            'semuaPaket'    => $semuaPaket,
            'tambahanIds'   => $tambahan->pluck('id')->all(),
            'durasiMin'     => $durasiMin,
            'durasi'        => $durasi,
            'tambahMenit'   => $tambahMenit,
            'subtotal'      => $subtotal,
            'biayaTambahan' => $biayaTambahan,
            'jatahGratis'   => $jatahGratis,
            'tema'          => $tema,
            'temaIds'       => $tema->map(fn ($t) => $t['tema']->id)->all(),
            'biayaTema'     => $biayaTema,
            'addon'         => $addon,
            'addonQty'      => $addon->mapWithKeys(fn ($a) => [$a['addon']->id => $a['jumlah']])->all(),
            'biayaAddon'    => $biayaAddon,
            'jumlahOrang'   => max(1, $jumlahOrang),
            'biayaOrang'    => (float) ($biayaOrang ?? 0),
            'orangMelebihi' => $biayaOrang === null,
            'aturanOrang'   => $this->aturanOrang($paket),
            'butuhFotografer' => $semuaPaket->contains(fn ($p) => (bool) ($p->butuh_fotografer ?? true)),
            'promo'         => $promo['promo'] ?? null,
            'diskon'        => $diskon,
            'total'         => $total,
        ];
    }
}
