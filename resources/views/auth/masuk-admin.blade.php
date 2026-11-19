@php $studio = \App\Models\ProfilStudio::ambilProfil(); @endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk Admin & Fotografer | {{ $studio->nama_studio ?? 'Studio Foto' }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/cahaya.css') }}" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center min-vh-100">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <div class="fw-bold">{{ $studio->nama_studio ?? 'Studio Foto' }}</div>
                    <h4 class="mt-2 mb-1">Masuk Admin & Fotografer</h4>
                    <p class="text-muted small">Halaman khusus pihak studio.</p>

                    @error('email')
                        <div class="alert alert-danger py-2">{{ $message }}</div>
                    @enderror

                    <form method="POST" action="{{ route('admin.masuk.proses') }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" value="{{ old('email') }}" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <div class="position-relative">
                                <input type="password" name="password" id="password" class="form-control" style="padding-right:2.6rem">
                                <button type="button" id="lihatPassword" class="btn btn-link text-muted position-absolute top-50 end-0 translate-middle-y px-3 py-0" title="Tampilkan password">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            @error('password') <div class="text-danger small">{{ $message }}</div> @enderror
                        </div>
                        <button class="btn btn-dark w-100">Masuk</button>
                    </form>
                    <p class="text-center small text-muted mt-3 mb-0">Akun dibuat oleh admin, tanpa registrasi.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Ikon mata: tampilkan / sembunyikan password
    document.getElementById('lihatPassword').addEventListener('click', function () {
        const input = document.getElementById('password');
        const tampil = input.type === 'password';
        input.type = tampil ? 'text' : 'password';
        this.innerHTML = tampil ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
        this.title = tampil ? 'Sembunyikan password' : 'Tampilkan password';
    });
</script>
</body>
</html>
