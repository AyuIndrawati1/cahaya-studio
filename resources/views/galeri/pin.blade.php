@extends('layouts.pelanggan')
@section('judul', 'Buka Galeri')

@section('isi')
<div class="mx-auto" style="max-width: 420px">
    <div class="card shadow-sm">
        <div class="card-body p-4 text-center">
            <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width:60px;height:60px;background:var(--cs-kuning-muda)">
                <i class="bi bi-shield-lock fs-3"></i>
            </div>
            <h5 class="fw-bold mb-1">Hasil Foto {{ $galeri->reservasi->pelanggan->nama ?? '' }} – {{ $galeri->reservasi->tanggal->translatedFormat('d F Y') }}</h5>
            <p class="text-muted small mb-4">
                {{ $galeri->reservasi->kode_reservasi }} · {{ $galeri->reservasi->paket->nama_paket ?? '' }}<br>
                Masukkan PIN galeri. PIN dapat dilihat di menu <a href="{{ route('galeri.index') }}">Galeri Foto</a>.
            </p>

            <form method="POST" action="{{ route('galeri.pin.cek', $galeri) }}" class="text-start">
                @csrf
                <label class="form-label small fw-semibold">PIN (6 angka)</label>
                <input type="password" name="pin" inputmode="numeric" maxlength="6" autocomplete="off" autofocus
                       class="form-control form-control-lg text-center fw-bold @error('pin') is-invalid @enderror" style="letter-spacing:.4em" placeholder="••••••" required>
                @error('pin') <div class="invalid-feedback">{{ $message }}</div> @enderror
                <button class="btn btn-dark w-100 mt-3">Buka Galeri</button>
            </form>
        </div>
    </div>
    <p class="small text-muted text-center mt-3"><i class="bi bi-info-circle me-1"></i>Galeri hanya bisa dibuka dari akun pemilik pesanan.</p>
</div>
@endsection
