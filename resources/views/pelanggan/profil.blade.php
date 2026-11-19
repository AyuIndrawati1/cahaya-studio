@extends('layouts.pelanggan')
@section('judul', 'Profil Saya')

@section('isi')
<div class="text-center mb-4">
    <h2 class="fw-bold">Profil Saya</h2>
    <p class="text-muted">Perbarui data diri yang dipakai saat memesan dan menerima kode akses galeri.</p>
</div>

<div class="row g-3">
    {{-- ===== Data diri ===== --}}
    <div class="col-lg-7">
        <div class="card shadow-sm h-100">
            <div class="card-body p-4 d-flex flex-column">
                <h5 class="mb-3">Data Diri</h5>
                <form method="POST" action="{{ route('profil.update') }}" class="d-flex flex-column flex-grow-1">
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label class="form-label">Nama lengkap</label>
                        <input type="text" name="nama" value="{{ old('nama', $user->nama) }}" class="form-control @error('nama') is-invalid @enderror">
                        @error('nama') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control @error('email') is-invalid @enderror">
                            @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Nomor WhatsApp</label>
                            <input type="text" name="no_wa" value="{{ old('no_wa', $user->no_wa) }}" class="form-control @error('no_wa') is-invalid @enderror">
                            @error('no_wa') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    <p class="small text-muted mb-3">Kode reservasi dan PIN galeri hasil foto dikirim ke nomor WhatsApp ini.</p>

                    {{-- Tombol selalu di bagian bawah kotak --}}
                    <div class="text-end mt-auto">
                        <button class="btn btn-dark">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- ===== Ubah password ===== --}}
    <div class="col-lg-5">
        <div class="card shadow-sm h-100">
            <div class="card-body p-4 d-flex flex-column">
                <h5 class="mb-3">Ubah Password</h5>
                <form method="POST" action="{{ route('profil.password') }}" class="d-flex flex-column flex-grow-1">
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label class="form-label">Password lama</label>
                        <input type="password" name="password_lama" class="form-control @error('password_lama') is-invalid @enderror">
                        @error('password_lama') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password baru</label>
                        <input type="password" name="password_baru" class="form-control @error('password_baru') is-invalid @enderror" placeholder="Minimal 8 karakter">
                        @error('password_baru') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    {{-- Tombol selalu di bagian bawah kotak --}}
                    <div class="text-end mt-auto">
                        <button class="btn btn-dark">Ubah Password</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection