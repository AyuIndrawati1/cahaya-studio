@extends('layouts.pelanggan')
@section('judul', 'Tema & Add-on')

@section('isi')
@include('pelanggan._langkah', ['aktif' => 'tema'])

<style>
    .kartu-pilih { background:#fff; border-radius:18px; border:1px solid var(--cs-garis); box-shadow:0 4px 18px rgba(0,0,0,.04); padding:14px 18px; }

    .kartu-tema { position:relative; border:2px solid var(--cs-garis); border-radius:14px; overflow:hidden; cursor:pointer; background:#fff; transition:all .12s; user-select:none; height:100%; }
    .kartu-tema:hover { border-color:var(--cs-kuning); transform:translateY(-1px); }
    .kartu-tema .foto { width:100%; aspect-ratio:4/3; object-fit:cover; display:flex; align-items:center; justify-content:center; background:var(--cs-abu); color:#b5b5ba; font-size:1.6rem; }
    .kartu-tema .nama { font-size:.85rem; font-weight:700; padding:6px 9px 0; color:var(--cs-gelap); }
    .kartu-tema .ket { font-size:.72rem; color:var(--cs-teks-muda); padding:0 9px 7px; line-height:1.25; }
    .kartu-tema .tanda { position:absolute; top:8px; right:8px; background:var(--cs-kuning); color:var(--cs-gelap); border-radius:20px; font-size:.72rem; font-weight:700; padding:2px 9px; display:none; box-shadow:0 2px 6px rgba(0,0,0,.12); }
    .kartu-tema .centang { position:absolute; top:8px; left:8px; width:24px; height:24px; border-radius:50%; background:rgba(255,255,255,.9); border:2px solid #cfcfd5; display:flex; align-items:center; justify-content:center; font-size:.8rem; color:transparent; }
    .kartu-tema.dipilih { border-color:var(--cs-kuning); box-shadow:0 0 0 3px rgba(255,194,26,.35); }
    .kartu-tema.dipilih .tanda { display:block; }
    .kartu-tema.dipilih .centang { background:var(--cs-kuning); border-color:var(--cs-kuning); color:var(--cs-gelap); }

    .baris-addon { display:flex; justify-content:space-between; align-items:center; gap:10px; padding:10px 0; }
    .baris-addon + .baris-addon { border-top:1px solid #efeff2; }
    .jumlah-atur { display:inline-flex; align-items:center; border:1px solid var(--cs-garis); border-radius:30px; overflow:hidden; flex-shrink:0; }
    .jumlah-atur button { border:none; background:var(--cs-abu); width:30px; height:30px; font-weight:700; color:var(--cs-gelap); }
    .jumlah-atur button:disabled { color:#c9c9ce; }
    .jumlah-atur span { min-width:32px; text-align:center; font-weight:700; font-size:.88rem; }

    .badge-opsional { background:var(--cs-abu); color:var(--cs-teks-muda); font-size:.65rem; font-weight:700; letter-spacing:.05em; border-radius:20px; padding:2px 8px; vertical-align:2px; }

    .bar-bawah { position:fixed; left:0; right:0; bottom:0; z-index:1030; background:#fff; border-top:1px solid var(--cs-garis); box-shadow:0 -6px 24px rgba(0,0,0,.06); padding:10px 0; }
    body { padding-bottom:76px; } /* ruang agar isi & footer tidak tertutup bar bawah */
    .bar-bawah .info { font-size:.85rem; color:var(--cs-gelap-2); line-height:1.3; }
    .bar-bawah .total { font-size:1.15rem; font-weight:800; color:var(--cs-gelap); }
    @media (max-width:576px) { .bar-bawah .info { display:none; } }
    /* Tampilan HP: total di baris atas, tombol Kembali & Selanjutnya di baris bawah */
    @media (max-width:576px) {
        body { padding-bottom:120px; }
        .bar-bawah .container { flex-wrap:wrap; gap:.5rem !important; }
        .bar-bawah .container > .text-end { order:-1; width:100%; display:flex; justify-content:space-between; align-items:baseline; text-align:left !important; }
        .bar-bawah .container > .text-end .lh-1 { line-height:1.5 !important; }
        .bar-bawah .btn { white-space:nowrap; padding-top:.55rem; padding-bottom:.55rem; }
        .bar-bawah .btn-outline-dark { flex:0 0 auto; padding-left:.9rem !important; padding-right:.9rem !important; }
        .bar-bawah .btn-dark { flex:1 1 auto; }
    }
</style>

@if ($errors->any())
    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
@endif

<form method="GET" action="{{ route('pesan.data', $paket) }}" id="formTema">
    <input type="hidden" name="tanggal" value="{{ $tanggal }}">
    <input type="hidden" name="jam_mulai" value="{{ $jamMulai }}">
    <input type="hidden" name="durasi" value="{{ $durasi }}">
    @foreach ($tambahanIds as $id)
        <input type="hidden" name="tambahan[]" value="{{ $id }}">
    @endforeach
    <div id="inTema"></div>
    <div id="inAddon"></div>

    <div class="row g-3 mb-3">
        {{-- ===== Tema / Background ===== --}}
        <div class="col-lg-8">
            <div class="kartu-pilih h-100">
                <div class="d-flex justify-content-between align-items-baseline flex-wrap gap-1 mb-1">
                    <div class="fw-bold">Pilih Tema / Background</div>
                    <div class="small text-muted" id="infoTema"></div>
                </div>
                <p class="small text-muted mb-3">
                    @if ($maksTema === 1)
                        Klik gambar untuk memilih <b>1 tema/background</b> untuk sesimu (sudah termasuk harga paket).
                    @else
                        Klik gambar untuk memilih, maksimal <b>{{ $maksTema }} tema</b>. Paketmu sudah termasuk <b>{{ $jatahGratis }} tema gratis</b>;
                        tema berikutnya <b>Rp{{ number_format($biayaTema, 0, ',', '.') }}</b>/tema.
                    @endif
                </p>

                @if ($daftarTema->isEmpty())
                    <div class="text-center text-muted small py-4">Pilihan tema belum tersedia. Silakan lanjut.</div>
                @else
                    <div class="row g-2">
                        @foreach ($daftarTema as $t)
                            <div class="col-6 col-md-4 col-xl-3">
                                <div class="kartu-tema" data-id="{{ $t->id }}" data-nama="{{ $t->nama }}">
                                    @if ($t->urlFoto())
                                        <img src="{{ $t->urlFoto() }}" class="foto" alt="{{ $t->nama }}">
                                    @else
                                        <div class="foto"><i class="bi bi-image"></i></div>
                                    @endif
                                    <span class="centang">&#10003;</span>
                                    <span class="tanda"></span>
                                    <div class="nama">{{ $t->nama }}</div>
                                    <div class="ket">{{ $t->keterangan }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        {{-- ===== Add-on ===== --}}
        <div class="col-lg-4">
            <div class="kartu-pilih h-100">
                <div class="fw-bold mb-1">Produk Tambahan <span class="badge-opsional">OPSIONAL</span></div>
                <p class="small text-muted mb-1">Tambahkan jika perlu, misalnya cetak foto atau aksesoris foto.</p>

                @forelse ($daftarAddon as $a)
                    <div class="baris-addon" data-id="{{ $a->id }}" data-nama="{{ $a->nama }}" data-harga="{{ (int) $a->harga }}">
                        <div>
                            <div class="fw-semibold small">{{ $a->nama }}</div>
                            <div class="text-muted" style="font-size:.75rem">
                                @if ($a->harga > 0)
                                    Rp{{ number_format($a->harga, 0, ',', '.') }} / {{ $a->satuan }}{{ $a->keterangan ? ' · '.$a->keterangan : '' }}
                                @else
                                    <span class="text-success fw-semibold">Gratis</span>{{ $a->keterangan ? ' · '.$a->keterangan : '' }}
                                @endif
                            </div>
                        </div>
                        <div class="jumlah-atur">
                            <button type="button" class="kurang">−</button>
                            <span class="jumlah">0</span>
                            <button type="button" class="tambah">+</button>
                        </div>
                    </div>
                @empty
                    <div class="text-center text-muted small py-4">Belum ada produk tambahan.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- ===== Bar bawah ===== --}}
    <div class="bar-bawah">
        <div class="container d-flex justify-content-between align-items-center gap-3">
        <a href="{{ $urlKembali }}" class="btn btn-outline-dark">← Kembali</a>
        <div class="info text-center flex-grow-1">
            {{ $semuaPaket->pluck('nama_paket')->implode(' + ') }}<br>
            <b>{{ \Carbon\Carbon::parse($tanggal)->translatedFormat('D, d M Y') }}, {{ $jamMulai }}–{{ $jamSelesai }}</b>
            @if ($promo)
                <span class="badge bg-warning">{{ $promo->nama }} −Rp{{ number_format($diskon, 0, ',', '.') }}</span>
            @endif
            <span id="infoTemaBawah"></span>
        </div>
        <div class="text-end">
            <div class="small text-muted lh-1">Total</div>
            <div class="total" id="totalBawah">Rp0</div>
        </div>
        <button class="btn btn-dark px-4" id="tombolLanjut">Selanjutnya →</button>
        </div>
    </div>
</form>

<script>
    const DASAR        = {{ (int) ($subtotal + $biayaTambahan - $diskon) }}; // paket + tambahan waktu − promo
    const GRATIS       = {{ (int) $jatahGratis }};
    const BIAYA_TEMA   = {{ (int) $biayaTema }};
    const WAJIB_TEMA   = {{ $daftarTema->isNotEmpty() ? 'true' : 'false' }};
    const MAKS_TEMA    = {{ (int) $maksTema }};
    const rupiah = n => 'Rp' + Math.round(n).toLocaleString('id-ID');
    const $ = id => document.getElementById(id);

    let temaDipilih = {!! json_encode(array_values($temaIds)) !!};
    let addonQty    = {!! json_encode((object) $addonQty) !!};

    function biayaTema() { return Math.max(temaDipilih.length - GRATIS, 0) * BIAYA_TEMA; }
    function biayaAddon() {
        let t = 0;
        document.querySelectorAll('.baris-addon').forEach(b => t += (addonQty[b.dataset.id] || 0) * Number(b.dataset.harga));
        return t;
    }

    function gambar() {
        // Tema
        document.querySelectorAll('.kartu-tema').forEach(k => {
            const urutan = temaDipilih.indexOf(Number(k.dataset.id));
            k.classList.toggle('dipilih', urutan > -1);
            k.querySelector('.tanda').textContent = urutan < 0 ? '' : (MAKS_TEMA === 1 ? 'Dipilih' : (urutan < GRATIS ? 'Gratis' : '+' + rupiah(BIAYA_TEMA)));
        });
        $('infoTema').textContent = temaDipilih.length
            ? `${temaDipilih.length} dipilih${biayaTema() > 0 ? ' · tambahan ' + rupiah(biayaTema()) : ''}`
            : (WAJIB_TEMA ? (MAKS_TEMA === 1 ? 'Pilih 1 tema' : 'Pilih minimal 1 tema') : '');

        // Add-on
        document.querySelectorAll('.baris-addon').forEach(b => {
            const j = addonQty[b.dataset.id] || 0;
            b.querySelector('.jumlah').textContent = j;
            b.querySelector('.kurang').disabled = j <= 0;
            b.querySelector('.tambah').disabled = j >= 20;
        });

        // Bar bawah
        const jumlahAddon = Object.values(addonQty).reduce((t, j) => t + (j || 0), 0);
        $('infoTemaBawah').textContent = (temaDipilih.length ? ` · ${temaDipilih.length} tema` : '') + (jumlahAddon ? ` · ${jumlahAddon} add-on` : '');
        $('totalBawah').textContent = rupiah(DASAR + biayaTema() + biayaAddon());
        $('tombolLanjut').disabled = WAJIB_TEMA && !temaDipilih.length;
    }

    document.querySelectorAll('.kartu-tema').forEach(k => k.addEventListener('click', () => {
        const id = Number(k.dataset.id);
        const i  = temaDipilih.indexOf(id);
        if (i > -1) {
            temaDipilih.splice(i, 1);
        } else {
            if (temaDipilih.length >= MAKS_TEMA) temaDipilih.shift(); // sudah penuh: ganti pilihan paling awal
            temaDipilih.push(id);
        }
        gambar();
    }));

    document.querySelectorAll('.baris-addon').forEach(b => {
        b.querySelector('.tambah').onclick = () => { addonQty[b.dataset.id] = Math.min((addonQty[b.dataset.id] || 0) + 1, 20); gambar(); };
        b.querySelector('.kurang').onclick = () => { addonQty[b.dataset.id] = Math.max((addonQty[b.dataset.id] || 0) - 1, 0); gambar(); };
    });

    $('formTema').addEventListener('submit', function () {
        $('inTema').innerHTML = temaDipilih.map(id => `<input type="hidden" name="tema[]" value="${id}">`).join('');
        $('inAddon').innerHTML = Object.entries(addonQty).filter(([, j]) => j > 0)
            .map(([id, j]) => `<input type="hidden" name="addon[${id}]" value="${j}">`).join('');
    });

    gambar();
</script>
@endsection
