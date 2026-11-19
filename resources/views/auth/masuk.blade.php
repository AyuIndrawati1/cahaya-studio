@extends('layouts.pelanggan')
@section('judul', 'Masuk')

@section('isi')
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h4 class="mb-1">Masuk</h4>
                <p class="text-muted small">Masuk untuk memesan jadwal dan melihat pesananmu.</p>

                @error('email')
                    <div class="alert alert-danger py-2">{{ $message }}</div>
                @enderror

                <form method="POST" action="{{ route('masuk.proses') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" value="{{ old('email') }}" class="form-control" placeholder="nama@email.com">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control">
                        @error('password') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                    <button class="btn btn-dark w-100">Masuk</button>
                </form>

                <p class="text-center small mt-3 mb-0">Belum punya akun? <a href="{{ route('daftar') }}">Daftar di sini</a></p>
            </div>
        </div>
    </div>
</div>
@endsection