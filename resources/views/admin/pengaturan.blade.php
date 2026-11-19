@extends('layouts.admin')
@section('judul', 'Pengaturan Sistem')

@section('isi')
@php
    // Satu kolom isian: kunci, akhiran satuan, keterangan
    $kolom = function ($kunci, $satuan, $ket, $awalan = null) use ($nilai, $daftar, $errors) {
        return compact('kunci', 'satuan', 'ket', 'awalan') + ['label' => $daftar[$kunci][0], 'nilai' => old($kunci, $nilai[$kunci]), 'min' => $daftar[$kunci][2], 'maks' => $daftar[$kunci][3]];
    };
    $kelompok = [
        ['Pembayaran', 'bi-credit-card', [
            $kolom('batas_bayar_menit', 'menit', 'Pesanan online dibayar penuh. Jika belum dibayar dalam waktu ini, pesanan batal otomatis dan jadwalnya dibuka kembali.'),
            $kolom('pengembalian_persen', '%', 'Persen dari uang yang sudah dibayar yang dikembalikan saat pesanan batal atau pelanggan tidak hadir. Isi 0 jika tidak dikembalikan.'),
        ]],
        ['Sesi Pemotretan', 'bi-clock', [
            $kolom('biaya_per_15_menit', '/ 15 menit', 'Dikenakan jika pelanggan minta tambah waktu sesi (diatur di Registrasi).', 'Rp'),
            $kolom('toleransi_tidak_hadir_menit', 'menit', 'Setelah lewat waktu ini dari jam mulai, pelanggan yang belum datang boleh ditandai Tidak Hadir.'),
        ]],
        ['Tema / Background', 'bi-palette', [
            $kolom('maks_tema_per_pesanan', 'tema', 'Jumlah tema paling banyak yang bisa dipilih dalam satu pesanan.'),
            $kolom('biaya_tema_tambahan', '/ tema', 'Biaya untuk tema di luar jatah gratis paket.', 'Rp'),
        ]],
    ];
@endphp

<style>
    .judul-bagian { font-size:.78rem; font-weight:600; text-transform:uppercase; letter-spacing:.05em; color:var(--cs-teks-muda, #8a8a90); margin:1.1rem 0 .5rem; }
    .judul-bagian:first-child { margin-top:0; }
</style>

<p class="text-muted mt-n3">Aturan umum studio. Perubahan langsung berlaku untuk pesanan baru.</p>

@if ($errors->any())
    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
@endif

<form method="POST" action="{{ route('admin.pengaturan.simpan') }}" class="card shadow-sm" style="max-width:1000px">
    @csrf @method('PUT')
    <div class="card-body">
        @foreach ($kelompok as [$judul, $ikon, $isian])
            <div class="judul-bagian"><i class="bi {{ $ikon }} me-1"></i>{{ $judul }}</div>
            <div class="row g-3">
                @foreach ($isian as $k)
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1" for="{{ $k['kunci'] }}">{{ $k['label'] }}</label>
                        <div class="input-group">
                            @if ($k['awalan'])<span class="input-group-text">{{ $k['awalan'] }}</span>@endif
                            <input type="number" id="{{ $k['kunci'] }}" name="{{ $k['kunci'] }}" value="{{ $k['nilai'] }}"
                                   min="{{ $k['min'] }}" max="{{ $k['maks'] }}" step="1"
                                   class="form-control @error($k['kunci']) is-invalid @enderror">
                            <span class="input-group-text">{{ $k['satuan'] }}</span>
                        </div>
                        <div class="form-text">{{ $k['ket'] }}</div>
                    </div>
                @endforeach
            </div>
        @endforeach

        <div class="judul-bagian"><i class="bi bi-toggles me-1"></i>Fitur</div>
        <div class="form-check form-switch">
            <input type="hidden" name="fitur_gaji" value="0">
            <input class="form-check-input" type="checkbox" role="switch" id="fitur_gaji" name="fitur_gaji" value="1" @checked(old('fitur_gaji', $fiturGaji))>
            <label class="form-check-label fw-semibold small" for="fitur_gaji">Gunakan fitur gaji fotografer</label>
        </div>
        <div class="form-text">Matikan jika pemotretan dilakukan sendiri oleh pemilik studio. Jadwal tugas dan unggah foto tetap berjalan.</div>
    </div>
    <div class="card-footer d-flex justify-content-end py-3">
        <button class="btn btn-dark px-4">Simpan Pengaturan</button>
    </div>
</form>
@endsection
