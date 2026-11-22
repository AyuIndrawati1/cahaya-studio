@extends('layouts.pelanggan')
@section('judul', 'Beranda')

@php
    $nama       = $profil->nama_studio ?? 'Cahaya Studio';
    $bisaPesan  = auth()->check() && auth()->user()->isPelanggan();
    $persenKembali = \App\Models\Pengaturan::persenPengembalian();
    $linkPesan  = $bisaPesan ? route('paket.index') : route('daftar');
    $linkWa     = $profil?->linkWa('Halo '.$nama.', saya ingin bertanya tentang sesi foto.');
    $fasilitas  = $profil?->daftarFasilitas() ?: ['Ruang studio ber-AC', 'Ruang ganti', 'Pilihan tema/background', 'Parkir kendaraan'];
    $caraPesan = [
        ['bi-grid', 'Pilih paket', 'Pilih paket foto, bisa gabung beberapa paket dalam satu sesi.'],
        ['bi-calendar-check', 'Pilih jadwal', 'Pilih tanggal dan jam yang masih kosong, jadwal tidak akan bentrok.'],
        ['bi-palette', 'Tema & add-on', 'Pilih tema/background bergambar dan produk tambahan.'],
        ['bi-credit-card', 'Bayar online', 'Bayar penuh dalam '.$kebijakan['batasBayar'].' menit, jadwal langsung terkunci untukmu.'],
        ['bi-images', 'Terima hasil', 'Hasil foto dikirim ke galeri pribadi di akunmu.'],
    ];
@endphp

@section('isi')
@php
    // Promo yang sedang berlaku -> potongan terbaik per paket (untuk harga coret)
    $promoAktif = \App\Models\Promo::berlaku()->get();
    $potonganPaket = fn ($p) => $promoAktif->map(fn ($pr) => ['nama' => $pr->nama, 'label' => $pr->label(), 'pot' => $pr->potongan(collect([$p]))])
        ->filter(fn ($x) => $x['pot'] > 0)->sortByDesc('pot')->first();
@endphp
<style>
    main.container { max-width: 1140px; }
    .bagian { padding: 44px 0 8px; }
    .label-bagian { display:inline-flex; align-items:center; gap:6px; font-size:.74rem; font-weight:500; letter-spacing:.08em; text-transform:uppercase; color:var(--cs-teks-muda); margin-bottom:10px; }
    .label-bagian::before { content:''; width:6px; height:6px; border-radius:50%; background:var(--cs-kuning); }
    .judul-besar { font-size:clamp(1.5rem, 3vw, 2rem); font-weight:600; letter-spacing:-.01em; }

    /* Hero */
    .hero { padding: 36px 0 12px; }
    .hero h1 { font-size:clamp(2rem, 4.2vw, 2.9rem); font-weight:600; line-height:1.15; letter-spacing:-.02em; }
    .hero h1 .sorot { color:var(--cs-teks-muda); font-weight:400; }
    .hero .deskripsi { font-size:1rem; color:var(--cs-gelap-2); max-width:480px; line-height:1.65; }
    .hero-foto { position:relative; }
    .hero-foto img, .hero-foto .kosong { position:relative; width:100%; aspect-ratio:4/3; object-fit:cover; border-radius:20px; box-shadow:0 10px 30px rgba(0,0,0,.07); }
    .hero-foto .kosong { background:#fff; border:1px solid var(--cs-garis); display:flex; align-items:center; justify-content:center; color:#c4c4ca; font-size:3rem; }
    .angka { display:flex; gap:0; margin-top:30px; }
    .angka > div { padding:0 22px; border-left:1px solid var(--cs-garis); }
    .angka > div:first-child { padding-left:0; border-left:none; }
    .angka b { display:block; font-size:1.35rem; font-weight:600; color:var(--cs-gelap); }
    .angka span { font-size:.8rem; color:var(--cs-teks-muda); }

    /* Kartu umum */
    .kotak { background:#fff; border:1px solid var(--cs-garis); border-radius:18px; }
    .kartu-paket { overflow:hidden; height:100%; display:flex; flex-direction:column; transition:transform .15s, box-shadow .15s; }
    .kartu-paket:hover { transform:translateY(-3px); box-shadow:0 12px 30px rgba(0,0,0,.08); }
    .kartu-paket .gambar { height:150px; object-fit:cover; width:100%; background:var(--cs-abu); display:flex; align-items:center; justify-content:center; color:#c4c4ca; font-size:2rem; }

    /* Cara pesan */
    .langkah-cara { padding:18px; height:100%; }
    .langkah-cara .no { width:38px; height:38px; border-radius:12px; background:var(--cs-abu); color:var(--cs-gelap); display:flex; align-items:center; justify-content:center; font-size:1.1rem; margin-bottom:10px; }

    /* Galeri */
    .galeri { columns:4 200px; column-gap:10px; }
    .galeri a { display:block; margin-bottom:10px; border-radius:14px; overflow:hidden; position:relative; break-inside:avoid; }
    .galeri img { width:100%; display:block; transition:transform .3s; }
    .galeri a:hover img { transform:scale(1.04); }
    .galeri .judul { position:absolute; left:0; right:0; bottom:0; padding:18px 10px 8px; color:#fff; font-size:.8rem; background:linear-gradient(transparent, rgba(0,0,0,.6)); }

    /* Tema */
    .geser { display:flex; gap:12px; overflow-x:auto; scrollbar-width:none; padding-bottom:4px; }
    .geser::-webkit-scrollbar { display:none; }
    .kartu-tema { flex:0 0 170px; overflow:hidden; }
    .kartu-tema img, .kartu-tema .kosong { width:100%; aspect-ratio:4/3; object-fit:cover; background:var(--cs-abu); display:flex; align-items:center; justify-content:center; color:#c4c4ca; }

    /* Fasilitas */
    .grid-sama { display:grid; grid-template-columns:1fr 1fr; grid-auto-rows:1fr; gap:10px; flex-grow:1; }
    @media (max-width:575px) { .grid-sama { grid-template-columns:1fr; } }
    .fasilitas { display:flex; align-items:center; gap:12px; padding:14px 16px; }
    .fasilitas i { width:36px; height:36px; border-radius:10px; background:var(--cs-abu); color:var(--cs-gelap); display:flex; align-items:center; justify-content:center; font-size:1.05rem; flex-shrink:0; }

    /* Kebijakan */
    .kebijakan { display:flex; align-items:center; gap:12px; padding:14px 16px; }
    .kebijakan > .bi { width:36px; height:36px; border-radius:10px; background:var(--cs-abu); color:var(--cs-gelap); display:flex; align-items:center; justify-content:center; font-size:1.05rem; flex-shrink:0; }

    /* Lokasi */
    .peta { width:100%; height:100%; min-height:300px; border:0; border-radius:18px; }
    .baris-kontak { display:flex; gap:12px; align-items:flex-start; padding:10px 0; }
    .baris-kontak + .baris-kontak { border-top:1px solid var(--cs-garis); }
    .baris-kontak i { font-size:1.15rem; color:var(--cs-gelap); margin-top:1px; }

    /* Ajakan */
    .ajakan { background:var(--cs-gelap); color:#fff; border-radius:24px; padding:34px 28px; margin:44px 0 10px; }
    .ajakan h3 { color:#fff; }
    .btn-kuning { background:#fff; color:var(--cs-gelap); border:none; font-weight:500; }
    .btn-kuning:hover { background:#ececee; color:var(--cs-gelap); }
    .promo-bar { background:var(--cs-kuning-muda); border:1px solid #fde7a6; }
    .promo-bar i { color:var(--cs-kuning-tua); }
</style>

{{-- ===== PROMO ===== --}}
@foreach ($promoAktif as $pr)
    <div class="promo-bar d-flex align-items-center gap-2 rounded-4 px-3 py-2 mb-2">
        <i class="bi bi-tag-fill"></i>
        <div class="small"><b>{{ $pr->nama }}</b> · diskon {{ $pr->label() }}{{ $pr->kategori ? ' untuk paket '.$pr->labelKategori() : ' semua paket' }} · berlaku s.d. {{ $pr->selesai->translatedFormat('d M Y') }}</div>
        <a href="{{ route('paket.index') }}" class="btn btn-dark btn-sm ms-auto">Lihat</a>
    </div>
@endforeach

{{-- ===== HERO ===== --}}
<section class="hero">
    <div class="row align-items-center g-4 g-lg-5">
        <div class="col-lg-6">
            <span class="label-bagian">Studio Foto{{ $profil?->tahun_berdiri ? ' · Sejak '.$profil->tahun_berdiri : '' }}</span>
            <h1 class="mb-3">{{ $nama }}<br><span class="sorot">{{ $profil->slogan ?? 'Abadikan momen terbaikmu' }}</span></h1>
            <p class="deskripsi mb-4">
                Pesan sesi foto secara online: pilih paket, pilih jam yang masih kosong, bayar, lalu terima hasil foto di galeri pribadimu.
            </p>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ $linkPesan }}" class="btn btn-dark btn-lg px-4">Pesan Sekarang</a>
                <a href="#paket" class="btn btn-outline-dark btn-lg px-4">Lihat Paket</a>
            </div>
            <div class="angka">
                @if ($profil?->tahun_berdiri)
                    <div><b>{{ now()->year - $profil->tahun_berdiri ?: 1 }}+</b><span>tahun berpengalaman</span></div>
                @endif
                <div><b>{{ number_format($statistik['pelanggan'], 0, ',', '.') }}+</b><span>pelanggan</span></div>
                <div><b>{{ $jumlahPaket }}</b><span>pilihan paket</span></div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="hero-foto">
                @if ($profil?->foto_sampul)
                    <img src="{{ asset('storage/'.$profil->foto_sampul) }}" alt="{{ $nama }}">
                @else
                    <div class="kosong"><i class="bi bi-image"></i></div>
                @endif
            </div>
        </div>
    </div>
</section>

{{-- ===== TENTANG ===== --}}
@if ($profil?->tentang)
<section class="bagian" id="tentang">
    <div class="row g-4 align-items-center">
        <div class="col-lg-5">
            <span class="label-bagian">Tentang Kami</span>
            <h2 class="judul-besar">Kenalan dengan {{ $nama }}</h2>
        </div>
        <div class="col-lg-7">
            <p class="mb-0" style="white-space:pre-line;color:var(--cs-gelap-2);text-align:justify;hyphens:auto" lang="id">{{ $profil->tentang }}</p>
        </div>
    </div>
</section>
@endif

{{-- ===== PAKET ===== --}}
<section class="bagian" id="paket">
    <div class="d-flex justify-content-between align-items-end flex-wrap gap-2 mb-3">
        <div>
            <span class="label-bagian">Layanan</span>
            <h2 class="judul-besar mb-0">Paket Foto</h2>
        </div>
        <a href="{{ route('paket.index') }}" class="btn btn-outline-dark">Lihat semua paket <i class="bi bi-arrow-right ms-1"></i></a>
    </div>
    <div class="row g-3">
        @forelse ($paket as $p)
            <div class="col-sm-6 col-lg-3">
                <div class="kotak kartu-paket">
                    @if ($p->foto_contoh)
                        <img src="{{ asset('storage/'.$p->foto_contoh) }}" class="gambar" alt="{{ $p->nama_paket }}">
                    @else
                        <div class="gambar"><i class="bi bi-camera"></i></div>
                    @endif
                    <div class="p-3 d-flex flex-column flex-grow-1">
                        <div class="small text-muted">{{ $p->kategori }} · {{ $p->durasi_menit }} menit</div>
                        <div class="fw-bold mb-1">{{ $p->nama_paket }}</div>
                        <ul class="small ps-3 mb-2 text-muted">
                            @foreach (collect(preg_split('/\r?\n/', (string) $p->isi_paket))->map(fn ($b) => trim($b))->filter()->take(3) as $baris)
                                <li>{{ $baris }}</li>
                            @endforeach
                        </ul>
                        @php $promo = $potonganPaket($p); @endphp
                        <div class="d-flex justify-content-between align-items-center mt-auto">
                            <span>
                                @if ($promo)
                                    <span class="small text-muted text-decoration-line-through d-block lh-1">Rp{{ number_format($p->harga, 0, ',', '.') }}</span>
                                    <span class="fs-5 fw-bold">Rp{{ number_format($p->harga - $promo['pot'], 0, ',', '.') }}</span>
                                @else
                                    <span class="fs-5 fw-bold">Rp{{ number_format($p->harga, 0, ',', '.') }}</span>
                                @endif
                            </span>
                            <a href="{{ $bisaPesan ? route('pesan.jadwal', $p) : route('masuk') }}" class="btn btn-dark btn-sm px-3">Pesan</a>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <p class="text-muted">Paket belum tersedia.</p>
        @endforelse
    </div>
</section>

{{-- ===== CARA PESAN ===== --}}
<section class="bagian">
    <span class="label-bagian">Mudah & Cepat</span>
    <h2 class="judul-besar mb-3">Cara Pesan</h2>
    <div class="row g-3">
        @foreach ($caraPesan as $i => $langkah)
            <div class="col-sm-6 col-lg">
                <div class="kotak langkah-cara">
                    <div class="no"><i class="bi {{ $langkah[0] }}"></i></div>
                    <div class="fw-bold">{{ $i + 1 }}. {{ $langkah[1] }}</div>
                    <div class="small text-muted">{{ $langkah[2] }}</div>
                </div>
            </div>
        @endforeach
    </div>
</section>

{{-- ===== GALERI / PORTOFOLIO ===== --}}
@if ($portofolio->isNotEmpty())
<section class="bagian" id="galeri">
    <span class="label-bagian">Portofolio</span>
    <h2 class="judul-besar mb-3">Hasil Karya Kami</h2>
    <div class="galeri">
        @foreach ($portofolio as $f)
            <a href="{{ $f->urlFoto() }}" target="_blank">
                <img src="{{ $f->urlFoto() }}" alt="{{ $f->judul ?? $nama }}" loading="lazy">
                @if ($f->judul)
                    <div class="judul">{{ $f->judul }}</div>
                @endif
            </a>
        @endforeach
    </div>
</section>
@endif

{{-- ===== TEMA ===== --}}
@if ($tema->isNotEmpty())
<section class="bagian">
    <span class="label-bagian">Tema / Background</span>
    <h2 class="judul-besar mb-3">Pilihan Tema</h2>
    <div class="geser">
        @foreach ($tema as $t)
            <div class="kotak kartu-tema">
                @if ($t->urlFoto())
                    <img src="{{ $t->urlFoto() }}" alt="{{ $t->nama }}" loading="lazy">
                @else
                    <div class="kosong"><i class="bi bi-image"></i></div>
                @endif
                <div class="p-2">
                    <div class="small fw-bold">{{ $t->nama }}</div>
                    @if ($t->keterangan)<div class="text-muted" style="font-size:.72rem">{{ $t->keterangan }}</div>@endif
                </div>
            </div>
        @endforeach
    </div>
</section>
@endif

{{-- ===== FASILITAS & KEBIJAKAN ===== --}}
@php
    // Ikon fasilitas dipilih dari kata kuncinya
    $ikonUntuk = function ($teks) {
        $t = strtolower($teks);
        foreach ([
            'properti' => 'bi-stars', 'aksesori' => 'bi-stars', 'ruang' => 'bi-door-open', 'background' => 'bi-palette',
            'cetak' => 'bi-printer', 'edit' => 'bi-magic', 'soft file' => 'bi-images', 'galeri' => 'bi-images',
            'bayar' => 'bi-phone', 'online' => 'bi-phone', 'ber-ac' => 'bi-snow', ' ac' => 'bi-snow', 'parkir' => 'bi-p-circle',
            'wi-fi' => 'bi-wifi', 'wifi' => 'bi-wifi', 'ganti' => 'bi-person-badge', 'minum' => 'bi-cup-hot',
        ] as $kata => $ikon) {
            if (str_contains($t, $kata)) return $ikon;
        }
        return 'bi-check2-circle';
    };
@endphp
<section class="bagian">
    <div class="row g-4">
        <div class="col-lg-6 d-flex flex-column">
            <span class="label-bagian">Fasilitas</span>
            <h2 class="judul-besar mb-3">Nyaman Selama Sesi</h2>
            <div class="grid-sama">
                @foreach ($fasilitas as $f)
                    <div class="kotak fasilitas"><i class="bi {{ $ikonUntuk($f) }}"></i><span class="small fw-semibold">{{ $f }}</span></div>
                @endforeach
            </div>
        </div>
        <div class="col-lg-6 d-flex flex-column">
            <span class="label-bagian">Kebijakan</span>
            <h2 class="judul-besar mb-3">Sebelum Memesan</h2>
            <div class="grid-sama">
                <div class="kotak kebijakan">
                    <i class="bi bi-hourglass-split"></i>
                    <div>
                        <div class="fw-semibold">Bayar penuh</div>
                        <div class="small text-muted">Dikonfirmasi setelah pembayaran lunas dalam {{ $kebijakan['batasBayar'] }} menit.</div>
                    </div>
                </div>
                <div class="kotak kebijakan">
                    <i class="bi bi-arrow-repeat"></i>
                    <div>
                        <div class="fw-semibold">Ganti jadwal</div>
                        <div class="small text-muted">Berhalangan hadir? Hubungi admin untuk pindah ke jam lain yang masih kosong.</div>
                    </div>
                </div>
                <div class="kotak kebijakan">
                    <i class="bi bi-x-circle"></i>
                    <div>
                        <div class="fw-semibold">Pembatalan</div>
                        <div class="small text-muted">{{ $persenKembali > 0 ? 'Pesanan yang dibatalkan: uang dikembalikan '.$persenKembali.'%.' : 'Pesanan yang dibatalkan: pembayaran tidak dikembalikan.' }}</div>
                    </div>
                </div>
                <div class="kotak kebijakan">
                    <i class="bi bi-person-x"></i>
                    <div>
                        <div class="fw-semibold">Tidak hadir</div>
                        <div class="small text-muted">Terlambat lebih dari {{ $kebijakan['toleransi'] }} menit tanpa kabar dianggap tidak hadir{{ $persenKembali > 0 ? ', uang dikembalikan '.$persenKembali.'%' : '' }}.</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ===== LOKASI & KONTAK ===== --}}
<section class="bagian" id="lokasi">
    <span class="label-bagian">Lokasi & Kontak</span>
    <h2 class="judul-besar mb-3">Kunjungi Studio Kami</h2>
    <div class="row g-3">
        <div class="col-lg-7">
            @if ($profil?->petaSematan())
                <iframe class="peta" src="{{ $profil->petaSematan() }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
            @else
                <div class="kotak h-100 d-flex align-items-center justify-content-center text-muted" style="min-height:300px">Peta belum diatur.</div>
            @endif
        </div>
        <div class="col-lg-5">
            <div class="kotak p-3 h-100 d-flex flex-column">
                <div class="baris-kontak"><i class="bi bi-geo-alt"></i><div><div class="fw-bold small">Alamat</div><div class="small text-muted">{{ $profil->alamat ?? '-' }}</div></div></div>
                @if ($profil?->jam_operasional)
                    <div class="baris-kontak"><i class="bi bi-clock"></i><div><div class="fw-bold small">Jam Operasional</div><div class="small text-muted">{{ $profil->jam_operasional }}</div></div></div>
                @endif
                <div class="baris-kontak"><i class="bi bi-whatsapp"></i><div><div class="fw-bold small">WhatsApp</div><div class="small text-muted">{{ $profil->no_kontak ?? '-' }}</div></div></div>
                @if ($profil?->linkInstagram() || $profil?->linkTiktok())
                    <div class="baris-kontak"><i class="bi bi-share"></i>
                        <div class="d-flex gap-2 flex-wrap">
                            @if ($profil->linkInstagram())
                                <a href="{{ $profil->linkInstagram() }}" target="_blank" class="btn btn-outline-dark btn-sm"><i class="bi bi-instagram me-1"></i>Instagram</a>
                            @endif
                            @if ($profil->linkTiktok())
                                <a href="{{ $profil->linkTiktok() }}" target="_blank" class="btn btn-outline-dark btn-sm"><i class="bi bi-tiktok me-1"></i>TikTok</a>
                            @endif
                        </div>
                    </div>
                @endif
                <div class="d-flex gap-2 mt-auto pt-3">
                    @if ($linkWa)
                        <a href="{{ $linkWa }}" target="_blank" class="btn btn-wa flex-fill"><i class="bi bi-whatsapp me-1"></i>Chat WhatsApp</a>
                    @endif
                    @if ($profil?->linkPeta())
                        <a href="{{ $profil->linkPeta() }}" target="_blank" class="btn btn-outline-dark flex-fill"><i class="bi bi-map me-1"></i>Buka Maps</a>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ===== AJAKAN ===== --}}
<section class="ajakan d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
    <div>
        <h3 class="fw-bold mb-1">Siap foto di {{ $nama }}?</h3>
        <div style="color:#c9c9ce">Cek jam yang masih kosong dan amankan jadwalmu sekarang.</div>
    </div>
    <a href="{{ $linkPesan }}" class="btn btn-kuning btn-lg px-4">Pesan Sekarang <i class="bi bi-arrow-right ms-1"></i></a>
</section>
@endsection
