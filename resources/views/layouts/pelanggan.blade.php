@php $studio = \App\Models\ProfilStudio::ambilProfil(); @endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul') | {{ $studio->nama_studio ?? 'Studio Foto' }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/cahaya.css') }}?v={{ filemtime(public_path('css/cahaya.css')) }}" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        .navbar { padding-top: .65rem; padding-bottom: .65rem; position: sticky; top: 0; z-index: 1020; }
        .logo-studio { height: 40px; width: auto; max-width: 150px; object-fit: contain; }
        .logo-kosong { width: 36px; height: 36px; border-radius: 50%; background: var(--cs-kuning); display: inline-flex; align-items: center; justify-content: center; color: var(--cs-gelap); font-size: 1.05rem; }
        .menu-utama .nav-link { position: relative; padding: .45rem .8rem !important; border-radius: 10px; display: flex; align-items: center; gap: .4rem; }
        .menu-utama .nav-link i { font-size: 1rem; opacity: .8; }
        .menu-utama .nav-link:hover { background: var(--cs-abu); }
        .menu-utama .nav-link.aktif { color: var(--cs-gelap) !important; font-weight: 700; }
        .menu-utama .nav-link.aktif::after {
            content: ''; position: absolute; left: .8rem; right: .8rem; bottom: -.72rem;
            height: 3px; border-radius: 3px; background: var(--cs-kuning);
        }
        @media (max-width: 767.98px) {
            .menu-utama .nav-link.aktif::after { display: none; }
            .menu-utama .nav-link.aktif { background: var(--cs-kuning-muda); }
        }
    </style>
</head>
<body class="d-flex flex-column min-vh-100">

<nav class="navbar navbar-expand-md">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="{{ route('beranda') }}">
            @if ($studio?->logo)
                {{-- Logo berisi tulisan nama studio, jadi nama tidak ditulis ulang --}}
                <img src="{{ asset('storage/'.$studio->logo) }}" class="logo-studio" alt="{{ $studio->nama_studio }}">
            @else
                <span class="logo-kosong"><i class="bi bi-camera"></i></span>
                {{ $studio->nama_studio ?? 'Studio Foto' }}
            @endif
        </a>

        {{-- Tombol menu untuk layar HP --}}
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#menuPelanggan">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="menuPelanggan">
            <ul class="navbar-nav menu-utama ms-auto gap-md-1 align-items-md-center mt-2 mt-md-0">
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('beranda') ? 'aktif' : '' }}" href="{{ route('beranda') }}">
                        <i class="bi bi-house"></i> Beranda
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('paket.index', 'pesan.*', 'bayar.*') ? 'aktif' : '' }}" href="{{ route('paket.index') }}">
                        <i class="bi bi-grid"></i> Paket
                    </a>
                </li>
                @if (auth()->check() && auth()->user()->isPelanggan())
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('pesanan.index') ? 'aktif' : '' }}" href="{{ route('pesanan.index') }}">
                            <i class="bi bi-receipt"></i> Pesanan Saya
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('galeri.*') ? 'aktif' : '' }}" href="{{ route('galeri.index') }}">
                            <i class="bi bi-images"></i> Galeri Foto
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('profil') ? 'aktif' : '' }}" href="{{ route('profil') }}">
                            <i class="bi bi-person-circle"></i> Profil
                        </a>
                    </li>
                    <li class="nav-item ms-md-2">
                        <form method="POST" action="{{ route('keluar') }}">
                            @csrf
                            <button class="btn btn-outline-dark btn-sm px-3"><i class="bi bi-box-arrow-right me-1"></i>Keluar</button>
                        </form>
                    </li>
                @elseif (auth()->check())
                    {{-- Admin / fotografer yang sedang membuka halaman pelanggan --}}
                    <li class="nav-item">
                        <a class="nav-link" href="{{ \App\Http\Controllers\AuthController::halamanAwal(auth()->user()) }}">
                            <i class="bi bi-speedometer2"></i> Halaman {{ auth()->user()->peran }}
                        </a>
                    </li>
                    <li class="nav-item ms-md-2">
                        <form method="POST" action="{{ route('keluar') }}">
                            @csrf
                            <button class="btn btn-outline-dark btn-sm px-3">Keluar</button>
                        </form>
                    </li>
                @else
                    <li class="nav-item ms-md-2"><a class="btn btn-outline-dark btn-sm px-3" href="{{ route('masuk') }}">Masuk</a></li>
                    <li class="nav-item"><a class="btn btn-dark btn-sm px-3" href="{{ route('daftar') }}">Daftar</a></li>
                @endif
            </ul>
        </div>
    </div>
</nav>

<main class="container py-3 flex-grow-1">
    {{-- Pengingat jadwal foto (H-1 dan hari-H) --}}
    @if (auth()->check() && auth()->user()->isPelanggan() && auth()->user()->pelanggan && ! request()->routeIs('bayar.*', 'pesan.*'))
        @php
            $sesiDekat = \App\Models\Reservasi::where('pelanggan_id', auth()->user()->pelanggan->id)
                ->where('status', 'Terkonfirmasi')
                ->whereBetween('tanggal', [today()->toDateString(), today()->addDay()->toDateString()])
                ->orderBy('tanggal')->orderBy('jam_mulai')
                ->get()
                ->filter(fn ($r) => ! $r->tanggal->isToday() || substr($r->jam_selesai, 0, 5) > now()->format('H:i'));
        @endphp
        @foreach ($sesiDekat as $r)
            <div class="alert alert-dismissible fade show d-flex align-items-center gap-3 border-0" style="background:var(--cs-kuning-muda)">
                <i class="bi bi-bell fs-4"></i>
                <div>
                    <b>{{ $r->tanggal->isToday() ? 'Hari ini' : 'Besok' }} kamu ada jadwal foto pukul {{ substr($r->jam_mulai, 0, 5) }} WIB</b>
                    <div class="small">{{ $r->paket->nama_paket ?? '' }} · {{ $r->kode_reservasi }}. Datang 10 menit lebih awal ya. Terlambat lebih dari {{ \App\Models\Pengaturan::angka('toleransi_tidak_hadir_menit', 15) }} menit tanpa kabar dianggap tidak hadir.</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" title="Tutup"></button>
            </div>
        @endforeach
    @endif

    @if (session('sukses'))
        <div class="alert alert-success">{{ session('sukses') }}</div>
    @endif
    @if (session('gagal'))
        <div class="alert alert-danger">{{ session('gagal') }}</div>
    @endif
    @yield('isi')
</main>

<footer class="py-3">
    <div class="container d-flex flex-column flex-md-row justify-content-between gap-1 small text-muted">
        <span><b class="text-dark">{{ $studio->nama_studio ?? '' }}</b> · {{ $studio->alamat ?? '' }}</span>
        <span><i class="bi bi-whatsapp me-1"></i>{{ $studio->no_kontak ?? '-' }}</span>
    </div>
</footer>

<script>
    // Ikon mata pada setiap kolom password: tampilkan / sembunyikan isi password
    document.querySelectorAll('input[type="password"]').forEach(function (input) {
        const bungkus = document.createElement('div');
        bungkus.className = 'position-relative';
        input.parentNode.insertBefore(bungkus, input);
        bungkus.appendChild(input);
        input.style.paddingRight = '2.6rem';

        // Pesan error tetap tampil walau kolomnya dibungkus
        if (input.classList.contains('is-invalid')) {
            input.style.backgroundImage = 'none';
            const pesan = bungkus.nextElementSibling;
            if (pesan && pesan.classList.contains('invalid-feedback')) pesan.style.display = 'block';
        }

        const tombol = document.createElement('button');
        tombol.type = 'button';
        tombol.className = 'btn btn-link text-muted position-absolute top-50 end-0 translate-middle-y px-3 py-0';
        tombol.title = 'Tampilkan password';
        tombol.innerHTML = '<i class="bi bi-eye"></i>';
        tombol.addEventListener('click', function () {
            const tampil = input.type === 'password';
            input.type = tampil ? 'text' : 'password';
            tombol.innerHTML = tampil ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
            tombol.title = tampil ? 'Sembunyikan password' : 'Tampilkan password';
        });
        bungkus.appendChild(tombol);
    });
</script>
</body>
</html>
