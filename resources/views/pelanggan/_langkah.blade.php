@php
    // Langkah pemesanan. $aktif boleh berupa kode ('jadwal', 'tema', 'data', 'bayar')
    // atau angka lama (1 = jadwal, 2 = data diri, 3 = pembayaran).
    $daftarLangkah = ['jadwal' => 'Pilih Jadwal', 'tema' => 'Tema & Add-on', 'data' => 'Data Diri', 'bayar' => 'Pembayaran'];
    $kodeAktif     = is_string($aktif) ? $aktif : ([1 => 'jadwal', 2 => 'data', 3 => 'bayar'][$aktif] ?? 'jadwal');
    $urutanAktif   = array_search($kodeAktif, array_keys($daftarLangkah));
@endphp

<style>
    .langkah-pesan { display:flex; justify-content:center; align-items:center; gap:8px; margin-bottom:14px; flex-wrap:nowrap; }
    .langkah-pesan .titik { display:flex; align-items:center; gap:6px; font-size:.82rem; font-weight:600; color:var(--cs-teks-muda); white-space:nowrap; }
    .langkah-pesan .bulat { width:26px; height:26px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:.78rem; font-weight:700; background:var(--cs-abu); color:var(--cs-teks-muda); }
    .langkah-pesan .titik.selesai .bulat { background:var(--cs-gelap); color:var(--cs-kuning); }
    .langkah-pesan .titik.selesai { color:var(--cs-gelap); }
    .langkah-pesan .titik.aktif .bulat { background:var(--cs-kuning); color:var(--cs-gelap); box-shadow:0 0 0 4px rgba(255,194,26,.3); }
    .langkah-pesan .titik.aktif { color:var(--cs-gelap); }
    .langkah-pesan .garis { width:36px; height:2px; background:var(--cs-garis); border-radius:2px; }
    .langkah-pesan .garis.selesai { background:var(--cs-gelap); }
    @media (max-width:576px) {
        .langkah-pesan .titik:not(.aktif) .nama { display:none; }
        .langkah-pesan .garis { width:18px; }
    }
</style>

<div class="langkah-pesan">
    @foreach (array_values($daftarLangkah) as $i => $nama)
        @php($status = $i < $urutanAktif ? 'selesai' : ($i === $urutanAktif ? 'aktif' : ''))
        <div class="titik {{ $status }}">
            <span class="bulat">{!! $status === 'selesai' ? '&#10003;' : $i + 1 !!}</span>
            <span class="nama">{{ $nama }}</span>
        </div>
        @unless ($loop->last)
            <span class="garis {{ $i < $urutanAktif ? 'selesai' : '' }}"></span>
        @endunless
    @endforeach
</div>
