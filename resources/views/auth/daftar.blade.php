@extends('layouts.pelanggan')
@section('judul', 'Daftar Akun')

@section('isi')
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h4 class="mb-1">Daftar Akun</h4>
                <p class="text-muted small">Buat akun untuk memesan jadwal foto secara online.</p>

                <form method="POST" action="{{ route('daftar.proses') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Nama lengkap</label>
                        <input type="text" name="nama" value="{{ old('nama') }}" class="form-control @error('nama') is-invalid @enderror">
                        @error('nama') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" placeholder="nama@email.com">
                        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nomor WhatsApp</label>
                        <input type="text" name="no_wa" value="{{ old('no_wa') }}" class="form-control @error('no_wa') is-invalid @enderror" placeholder="081234567890">
                        @error('no_wa') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <div class="form-text">Tautan dan PIN galeri hasil foto dikirim ke nomor ini.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="Minimal 8 karakter">
                        @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Konfirmasi password</label>
                        <input type="password" name="password_confirmation" class="form-control" placeholder="Ulangi password">
                    </div>
                    <button class="btn btn-dark w-100">Daftar</button>
                </form>

                <p class="text-center small mt-3 mb-0">Sudah punya akun? <a href="{{ route('masuk') }}">Masuk</a></p>
            </div>
        </div>
    </div>
</div>
@endsection