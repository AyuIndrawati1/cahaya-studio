@php($studio = \App\Models\ProfilStudio::ambilProfil())
@php($user = auth()->user())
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
        /* Scrollbar halaman selalu disiapkan -> tampilan tidak bergeser kiri-kanan saat pindah menu */
        html { overflow-y: scroll; scrollbar-gutter: stable; }

        .sidebar .nav { gap: 2px !important; }
        .sidebar .nav-link { padding: .36rem .75rem; font-size: .93rem; line-height: 1.35; white-space: nowrap; display: flex; align-items: center; gap: .6rem; }
        .sidebar .nav-link i { font-size: 1.05rem; width: 20px; text-align: center; opacity: .85; }
        .sidebar .logo-studio { height: 34px; width: auto; max-width: 110px; object-fit: contain; }
        .sidebar .label-menu { font-size: .7rem; font-weight: 700; letter-spacing: .08em; color: #b3b3b8; text-transform: uppercase; margin: .5rem 0 .1rem .75rem; }

        /* Tombol spesial: gelap, berubah kuning saat dibuka */
        .btn-kasir {
            display: flex; align-items: center; justify-content: center; gap: .55rem;
            background: var(--cs-gelap); color: #fff; font-weight: 600; font-size: .95rem;
            border-radius: 12px; padding: .5rem .75rem; text-decoration: none;
            box-shadow: 0 3px 10px rgba(0, 0, 0, .2); transition: all .15s;
            margin: .45rem 0 .4rem !important;
        }
        .btn-kasir i { font-size: 1.12rem; }
        .btn-kasir:hover { background: #2b2b2f; color: #fff; transform: translateY(-1px); }
        .btn-kasir.aktif { background: var(--cs-kuning); color: var(--cs-gelap); box-shadow: 0 3px 10px rgba(255, 194, 26, .45); }
        .btn-kasir.aktif:hover { background: #f0b200; color: var(--cs-gelap); }

        .isi-halaman { min-width: 0; }

        @media (min-width: 992px) {
            /* Sidebar menempel, lebar tetap, tanpa scrollbar sendiri */
            .sidebar {
                width: 230px; min-width: 230px; max-width: 230px; flex-shrink: 0;
                position: sticky; top: 0; height: 100vh; overflow-y: auto; overflow-x: hidden;
                scrollbar-width: none;
            }
            .sidebar::-webkit-scrollbar { display: none; }
            .sidebar .offcanvas-body { padding-top: 1.1rem !important; padding-bottom: .7rem !important; }
        }
        /* Layar laptop pendek: jarak antarmenu dirapatkan, ukuran huruf & ikon tetap */
        @media (min-width: 992px) and (max-height: 720px) {
            .sidebar .nav { gap: 1px !important; }
            .sidebar .nav-link { padding: .22rem .75rem; }
            .sidebar .label-menu { margin: .3rem 0 0 .75rem; }
            .btn-kasir { margin: .5rem 0 .55rem !important; }
        }
        @media (min-width: 992px) and (max-height: 660px) {
            .sidebar .offcanvas-body { padding-top: .95rem !important; padding-bottom: .5rem !important; }
            .sidebar .nav-link { padding: .18rem .75rem; line-height: 1.3; }
            .sidebar .label-menu { margin: .25rem 0 0 .75rem; }
            .btn-kasir { padding: .5rem .75rem; margin: .5rem 0 .55rem !important; }
            .sidebar form.mt-auto { padding-top: .35rem !important; }
        }
        @media (max-width: 991.98px) {
            .isi-halaman { padding: 1rem !important; }
        }
    </style>
</head>
<body class="bg-light">

{{-- Bar atas khusus HP --}}
<div class="d-lg-none bg-white border-bottom px-3 py-2 d-flex align-items-center gap-2 sticky-top">
    <button class="btn btn-outline-dark btn-sm" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar">☰</button>
    <span class="fw-bold">{{ $studio->nama_studio ?? 'Studio Foto' }}</span>
</div>

<div class="d-lg-flex">
    <aside class="sidebar offcanvas-lg offcanvas-start bg-white border-end" tabindex="-1" id="sidebar">
        <div class="offcanvas-body d-flex flex-column px-3 py-3 h-100">
            <div class="d-flex align-items-center gap-2 mb-2">
                @if ($studio?->logo)
                    <img src="{{ asset('storage/'.$studio->logo) }}" class="logo-studio" alt="{{ $studio->nama_studio }}">
                @endif
                <div class="lh-sm flex-grow-1">
                    @unless ($studio?->logo)
                        <div class="fw-bold">{{ $studio->nama_studio ?? 'Studio Foto' }}</div>
                    @endunless
                    <div class="small text-muted">{{ $user->nama }} ({{ $user->peran }})</div>
                </div>
                <button type="button" class="btn-close d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#sidebar"></button>
            </div>

            @if ($user->isAdmin())
                {{-- Tombol spesial: Registrasi --}}
                <a href="{{ route('admin.registrasi.index') }}" class="btn-kasir {{ request()->routeIs('admin.registrasi.*') ? 'aktif' : '' }}">
                    <i class="bi bi-person-plus"></i> Registrasi
                </a>

                <nav class="nav nav-pills flex-column">
                    <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : 'text-dark' }}" href="{{ route('admin.dashboard') }}">
                        <i class="bi bi-grid-1x2"></i> Dashboard
                    </a>

                    <div class="label-menu">Operasional</div>
                    <a class="nav-link {{ request()->routeIs('admin.reservasi.*') ? 'active' : 'text-dark' }}" href="{{ route('admin.reservasi.index') }}">
                        <i class="bi bi-journal-check"></i> Reservasi
                    </a>
                    <a class="nav-link {{ request()->routeIs('admin.jadwal.*') ? 'active' : 'text-dark' }}" href="{{ route('admin.jadwal.index') }}">
                        <i class="bi bi-calendar3"></i> Jadwal Pemotretan
                    </a>
                    <a class="nav-link {{ request()->routeIs('admin.galeri.*') ? 'active' : 'text-dark' }}" href="{{ route('admin.galeri.index') }}">
                        <i class="bi bi-images"></i> Galeri Digital Privat
                    </a>

                    <div class="label-menu">Keuangan</div>
                    <a class="nav-link {{ request()->routeIs('admin.pembayaran.*') ? 'active' : 'text-dark' }}" href="{{ route('admin.pembayaran.index') }}">
                        <i class="bi bi-credit-card"></i> Pembayaran
                    </a>
                    <a class="nav-link {{ request()->routeIs('admin.gaji.*') ? 'active' : 'text-dark' }}" href="{{ route('admin.gaji.index') }}">
                        <i class="bi bi-wallet2"></i> Gaji Fotografer
                        @unless (\App\Models\Pengaturan::aktif('fitur_gaji'))
                            <span class="badge bg-light text-muted border ms-auto" style="font-size:.62rem">Nonaktif</span>
                        @endunless
                    </a>
                    <a class="nav-link {{ request()->routeIs('admin.laporan-keuangan.*') ? 'active' : 'text-dark' }}" href="{{ route('admin.laporan-keuangan.index') }}">
                        <i class="bi bi-bar-chart-line"></i> Laporan Keuangan
                    </a>

                    <div class="label-menu">Pengaturan</div>
                    <a class="nav-link {{ request()->routeIs('admin.paket.*') ? 'active' : 'text-dark' }}" href="{{ route('admin.paket.index') }}">
                        <i class="bi bi-box-seam"></i> Paket Layanan
                    </a>
                    <a class="nav-link {{ request()->routeIs('admin.tema-addon.*') ? 'active' : 'text-dark' }}" href="{{ route('admin.tema-addon.index') }}">
                        <i class="bi bi-palette"></i> Tema & Add-on
                    </a>
                    <a class="nav-link {{ request()->routeIs('admin.promo.*') ? 'active' : 'text-dark' }}" href="{{ route('admin.promo.index') }}">
                        <i class="bi bi-tag"></i> Promo
                    </a>
                    <a class="nav-link {{ request()->routeIs('admin.pengguna.*') ? 'active' : 'text-dark' }}" href="{{ route('admin.pengguna.index') }}">
                        <i class="bi bi-people"></i> Pengguna
                    </a>
                    <a class="nav-link {{ request()->routeIs('admin.profil-studio.*') ? 'active' : 'text-dark' }}" href="{{ route('admin.profil-studio.edit') }}">
                        <i class="bi bi-shop"></i> Profil Studio
                    </a>
                    <a class="nav-link {{ request()->routeIs('admin.pengaturan.*') ? 'active' : 'text-dark' }}" href="{{ route('admin.pengaturan.index') }}">
                        <i class="bi bi-sliders"></i> Pengaturan Sistem
                    </a>
                </nav>
            @else
                {{-- Tombol spesial: Unggah Hasil Foto --}}
                <a href="{{ route('fotografer.unggah.index') }}" class="btn-kasir {{ request()->routeIs('fotografer.unggah.*') ? 'aktif' : '' }}">
                    <i class="bi bi-camera"></i> Unggah Hasil Foto
                </a>

                <nav class="nav nav-pills flex-column">
                    <div class="label-menu">Tugas</div>
                    <a class="nav-link {{ request()->routeIs('fotografer.jadwal*') ? 'active' : 'text-dark' }}" href="{{ route('fotografer.jadwal') }}">
                        <i class="bi bi-calendar-check"></i> Jadwal Tugas
                    </a>

                    @if (\App\Models\Pengaturan::aktif('fitur_gaji'))
                        <div class="label-menu">Keuangan</div>
                        <a class="nav-link {{ request()->routeIs('fotografer.gaji') ? 'active' : 'text-dark' }}" href="{{ route('fotografer.gaji') }}">
                            <i class="bi bi-wallet2"></i> Gaji Saya
                        </a>
                    @endif
                </nav>
            @endif

            <form method="POST" action="{{ route('keluar') }}" class="mt-auto pt-2">
                @csrf
                <button class="btn btn-outline-dark btn-sm w-100"><i class="bi bi-box-arrow-left me-1"></i> Keluar</button>
            </form>
        </div>
    </aside>

    <main class="isi-halaman flex-grow-1 p-4">
        <h4 class="mb-4">@yield('judul')</h4>
        @if (session('sukses'))
            <div class="alert alert-success">{{ session('sukses') }}</div>
        @endif
        @if (session('gagal'))
            <div class="alert alert-danger">{{ session('gagal') }}</div>
        @endif
        @yield('isi')
    </main>
</div>
<script>
    // Tampilan HP: beri label judul kolom pada tiap sel tabel .tabel-hp
    document.querySelectorAll('table.tabel-hp').forEach(function (tabel) {
        const judul = Array.from(tabel.querySelectorAll('thead th')).map(th => th.textContent.replace(/\s+/g, ' ').trim());
        tabel.querySelectorAll('tbody tr, tfoot tr').forEach(function (baris) {
            let kolom = 0;
            Array.from(baris.children).forEach(function (sel) {
                if (!sel.hasAttribute('data-label')) sel.setAttribute('data-label', sel.colSpan > 1 ? '' : (judul[kolom] || ''));
                if (!sel.textContent.trim() && !sel.querySelector('input, select, button, a, img, form')) sel.classList.add('sel-kosong');
                // Bungkus isi sel agar di HP tersusun rapi di sebelah kanan judul kolom
                if (!sel.querySelector(':scope > .isi-sel')) {
                    const isi = document.createElement('div');
                    isi.className = 'isi-sel';
                    while (sel.firstChild) isi.appendChild(sel.firstChild);
                    sel.appendChild(isi);
                }
                kolom += sel.colSpan || 1;
            });
        });
    });
</script>
</body>
</html>
