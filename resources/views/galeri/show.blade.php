@extends('layouts.pelanggan')
@section('judul', 'Galeri '.$galeri->reservasi->kode_reservasi)

@section('isi')
<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-1">Hasil Foto {{ $galeri->reservasi->kode_reservasi }}</h4>
        <div class="text-muted small">
            {{ $galeri->reservasi->pelanggan->nama }} · {{ $galeri->reservasi->paket->nama_paket }} ·
            {{ $galeri->reservasi->tanggal->translatedFormat('d F Y') }} · {{ $galeri->foto->count() }} foto
        </div>
        <div class="small text-danger mt-1">
            Galeri aktif sampai {{ $galeri->aktif_sampai->translatedFormat('d F Y H:i') }} WIB. Segera unduh fotomu.
        </div>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('galeri.index') }}" class="btn btn-outline-dark btn-sm"><i class="bi bi-arrow-left me-1"></i>Galeri Foto</a>
        <form method="POST" action="{{ route('galeri.keluar') }}">
            @csrf
            <button class="btn btn-outline-dark btn-sm"><i class="bi bi-lock me-1"></i>Tutup Galeri</button>
        </form>
    </div>
</div>

<div class="row g-3">
    @foreach ($galeri->foto as $f)
        <div class="col-6 col-md-4 col-lg-3">
            <div class="card h-100 shadow-sm overflow-hidden">
                <a href="{{ route('galeri.foto', [$galeri, $f]) }}" data-pratinjau="{{ route('galeri.foto', [$galeri, $f]) }}" data-judul="{{ $f->nama_file }}">
                    <img src="{{ route('galeri.foto', [$galeri, $f]) }}" class="card-img-top" style="height:200px;object-fit:cover" loading="lazy" alt="{{ $f->nama_file }}">
                </a>
                <div class="card-body p-2 d-flex justify-content-between align-items-center">
                    <span class="small text-truncate me-2" title="{{ $f->nama_file }}">{{ $f->nama_file }}</span>
                    <a href="{{ route('galeri.unduh', [$galeri, $f]) }}" class="btn btn-sm btn-dark"><i class="bi bi-download"></i></a>
                </div>
            </div>
        </div>
    @endforeach
</div>

@include('partials.pratinjau')
@endsection
