@extends('layouts.admin')
@section('judul', 'Registrasi')

@php
    $urlSlot       = route('slot');
    $urlFotografer = route('admin.fotografer.tersedia');
    $dataPaket = $paket->map(fn ($p) => [
        'id'     => $p->id,
        'nama'   => $p->nama_paket,
        'durasi' => (int) $p->durasi_menit,
        'harga'  => (int) $p->harga,
        'gratis' => (int) ($p->jumlah_tema_gratis ?: 1),
        'kategori' => $p->kategori,
        'maks'   => $p->maks_orang ? (int) $p->maks_orang : null,
        'lebih'  => (int) ($p->biaya_lebih_orang ?? 0),
        'cara'   => $p->cara_lebih_orang ?: 'per_orang',
        'foto'   => (bool) ($p->butuh_fotografer ?? true),
        'tema'   => isset($temaPaket[$p->id]) ? $temaPaket[$p->id]->map(fn ($i) => (int) $i)->all() : null, // null = semua tema
    ])->values();
    $tambahanLama   = collect(old('tambahan', []))->map(fn ($i) => (int) $i)->values();
    $temaLama       = collect(old('tema', []))->map(fn ($i) => (int) $i)->values();
    $addonLama      = collect(old('addon', []))->map(fn ($j) => (int) $j)->filter();
    $durasiLama     = (int) old('durasi', 0);
    $jamLama        = old('jam_mulai');
    $fotograferLama = old('fotografer_id');
@endphp

@section('isi')
<style>
    .chip-paket { display:inline-flex; align-items:center; gap:6px; background:#fbf1d9; color:#3e3a36; border-radius:30px; padding:3px 11px; font-size:.83rem; font-weight:600; }
    .chip-paket button { border:none; background:transparent; line-height:1; color:#8a847a; padding:0 0 0 2px; }
    .durasi-atur { display:inline-flex; align-items:center; border:1px solid #e3ddd2; border-radius:30px; overflow:hidden; }
    .durasi-atur button { border:none; background:#f6f1e7; width:32px; height:32px; font-weight:700; color:#3e3a36; }
    .durasi-atur button:disabled { color:#cfc9be; }
    .durasi-atur span { padding:0 12px; font-weight:700; font-size:.86rem; min-width:125px; text-align:center; }
    .durasi-atur.kecil button { width:28px; height:28px; }
    .durasi-atur.kecil span { min-width:34px; padding:0 6px; }
    .kotak-saran { background:#fbf1d9; border-radius:10px; padding:6px 10px; font-size:.8rem; }
    .kotak-saran button { border:1px solid #e9c46a; background:#fff; border-radius:20px; padding:1px 9px; font-size:.78rem; font-weight:600; margin:3px 4px 0 0; }

    .kartu-tema { position:relative; border:2px solid #eee6d6; border-radius:12px; overflow:hidden; cursor:pointer; background:#fff; transition:all .12s; user-select:none; }
    .kartu-tema:hover { border-color:#e9c46a; }
    .kartu-tema .foto { width:100%; aspect-ratio:4/3; object-fit:cover; display:flex; align-items:center; justify-content:center; background:#f6f1e7; color:#b3ab9e; font-size:1.3rem; }
    .kartu-tema .nama { font-size:.78rem; font-weight:600; padding:4px 7px; line-height:1.25; }
    .kartu-tema .tanda { position:absolute; top:6px; right:6px; background:#e9c46a; color:#3e3a36; border-radius:20px; font-size:.68rem; font-weight:700; padding:1px 7px; display:none; }
    .kartu-tema.dipilih { border-color:#e9c46a; box-shadow:0 0 0 3px rgba(233,196,106,.35); }
    .kartu-tema.dipilih .tanda { display:block; }
    .baris-addon + .baris-addon { border-top:1px solid #f0ebe1; }

    /* Kartu pilih paket (seperti di Beranda) */
    .kartu-paket { border:2px solid #eee; border-radius:14px; overflow:hidden; cursor:pointer; background:#fff; height:100%; display:flex; flex-direction:column; transition:all .12s; }
    .kartu-paket:hover { border-color:var(--cs-kuning); }
    .kartu-paket.dipilih { border-color:var(--cs-kuning); box-shadow:0 0 0 3px rgba(255,194,26,.35); }
    .kartu-paket .gambar { width:100%; aspect-ratio:16/9; object-fit:cover; object-position:center 30%; background:var(--cs-abu); display:flex; align-items:center; justify-content:center; color:#b3b3b8; font-size:1.6rem; }
    .kartu-paket ul { padding-left:1rem; margin:0; }
    #tombolPaket { min-height:38px; }
</style>

<p class="text-muted mt-n3">Daftarkan pelanggan yang datang langsung ke studio. Pelanggan baru otomatis dibuatkan akun.</p>

@if ($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<form method="POST" action="{{ route('admin.registrasi.simpan') }}" id="formRegistrasi">
@csrf
<input type="hidden" name="durasi" id="inDurasi">
<div id="inTambahan"></div>
<div id="inTema"></div>
<div id="inAddon"></div>

<div class="row g-3">
    <div class="col-lg-8">
        {{-- ===== 1. Pelanggan ===== --}}
        <div class="card shadow-sm mb-3">
            <div class="card-body">
                <h6 class="fw-bold mb-3">1. Pelanggan</h6>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Pelanggan lama <span class="text-muted fw-normal">(kosongkan jika pelanggan baru)</span></label>
                    <select name="pelanggan_id" id="pelanggan_id" class="form-select">
                        <option value="" data-akun="">— Pelanggan baru —</option>
                        @foreach ($pelanggan as $pl)
                            <option value="{{ $pl->id }}" data-akun="{{ $pl->pengguna_id ? '1' : '0' }}" {{ old('pelanggan_id') == $pl->id ? 'selected' : '' }}>
                                {{ $pl->nama }} · {{ $pl->no_wa }} {{ $pl->pengguna_id ? '· punya akun' : '· belum punya akun' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="row g-2">
                    <div class="col-md-4" id="kolomNama">
                        <label class="form-label small fw-semibold">Nama pelanggan</label>
                        <input type="text" name="nama" id="nama" value="{{ old('nama') }}" class="form-control @error('nama') is-invalid @enderror" placeholder="Masukkan nama">
                    </div>
                    <div class="col-md-4" id="kolomWa">
                        <label class="form-label small fw-semibold">Nomor WhatsApp</label>
                        <input type="text" name="no_wa" id="no_wa" value="{{ old('no_wa') }}" class="form-control @error('no_wa') is-invalid @enderror" placeholder="081234567890">
                    </div>
                    <div class="col-md-4" id="kolomEmail">
                        <label class="form-label small fw-semibold">Email <span class="text-muted fw-normal">(untuk akun)</span></label>
                        <input type="email" name="email" id="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" placeholder="nama@gmail.com">
                    </div>
                </div>
                <div class="form-text" id="infoAkun">Akun pelanggan dibuat otomatis. Email dan password dicetak di nota.</div>
            </div>
        </div>

        {{-- ===== 2. Pesanan ===== --}}
        <div class="card shadow-sm mb-3">
            <div class="card-body">
                <h6 class="fw-bold mb-3">2. Paket & Jadwal</h6>

                <div class="row g-2 mb-2">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Paket</label>
                        {{-- Pilihan asli disembunyikan; paket dipilih lewat kartu bergambar --}}
                        <button type="button" id="tombolPaket" class="form-control text-start d-flex align-items-center gap-2 @error('paket_id') is-invalid @enderror">
                            <span id="teksPaket" class="flex-grow-1 text-truncate"><span class="text-muted">Pilih paket</span></span>
                            <i class="bi bi-grid-3x2-gap"></i>
                        </button>
                        <select name="paket_id" id="paket_id" class="d-none">
                            <option value="">Pilih paket</option>
                            @foreach ($paket as $p)
                                <option value="{{ $p->id }}" {{ old('paket_id') == $p->id ? 'selected' : '' }}>
                                    {{ $p->nama_paket }} ({{ $p->durasi_menit }} mnt · Rp{{ number_format($p->harga, 0, ',', '.') }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Tambah paket <span class="text-muted fw-normal">(opsional)</span></label>
                        <button type="button" id="tombolTambah" class="btn btn-outline-dark w-100"><i class="bi bi-plus-lg me-1"></i>Tambah paket</button>
                        <select id="pilihTambahan" class="d-none">
                            <option value="">+ Tambah paket</option>
                            @foreach ($paket as $p)
                                <option value="{{ $p->id }}">{{ $p->nama_paket }} ({{ $p->durasi_menit }} mnt · Rp{{ number_format($p->harga, 0, ',', '.') }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div id="daftarChip" class="d-flex flex-wrap gap-1 mb-3"></div>

                <div class="row g-2 mb-2 align-items-end">
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold d-block">Waktu sesi <span class="text-muted fw-normal">(+ jika minta tambah waktu)</span></label>
                        <div class="durasi-atur">
                            <button type="button" id="durasiKurang">−</button>
                            <span id="labelDurasi">-</span>
                            <button type="button" id="durasiTambah">+</button>
                        </div>
                        <div class="small text-muted mt-1" id="infoDurasi"></div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Tanggal</label>
                        <input type="date" name="tanggal" id="tanggal" value="{{ old('tanggal', today()->toDateString()) }}" min="{{ today()->toDateString() }}" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Jam mulai <span class="text-muted fw-normal">(hanya jam kosong)</span></label>
                        <select name="jam_mulai" id="jam_mulai" class="form-select @error('jam_mulai') is-invalid @enderror">
                            <option value="">Pilih paket & tanggal dulu</option>
                        </select>
                    </div>
                </div>
                <div id="kotakSaran" class="kotak-saran mb-2" style="display:none"></div>

                <div class="row g-2">
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Fotografer</label>
                        <select name="fotografer_id" id="fotografer_id" class="form-select">
                            <option value="">Pilih jam dulu</option>
                        </select>
                        <div class="form-text">Kosongkan agar dipilih otomatis oleh sistem.</div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Jumlah orang</label>
                        <input type="number" name="jumlah_orang" id="jumlahOrang" value="{{ old('jumlah_orang', 1) }}" min="1" class="form-control @error('jumlah_orang') is-invalid @enderror">
                        <div class="form-text" id="infoOrang"></div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Catatan <span class="text-muted fw-normal">(opsional)</span></label>
                        <input type="text" name="catatan" value="{{ old('catatan') }}" class="form-control" placeholder="Catatan tambahan">
                    </div>
                </div>
            </div>
        </div>

        {{-- ===== 3. Tema & Add-on ===== --}}
        <div class="card shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <h6 class="fw-bold mb-0">3. Tema / Background</h6>
                    <span class="small text-muted" id="infoTema"></span>
                </div>
                <p class="small text-muted mb-2">{{ $maksTema === 1 ? 'Klik gambar untuk memilih 1 tema. Hanya tema yang tersedia untuk paket ini yang ditampilkan.' : 'Klik gambar untuk memilih (maks. '.$maksTema.' tema).' }}</p>
                <div id="temaKosong" class="small text-muted mb-2" style="display:none">Pilih paket dulu untuk melihat tema yang tersedia.</div>

                @if ($tema->isEmpty())
                    <div class="alert alert-light border small mb-3">
                        Belum ada tema. Tambahkan dulu di menu <b>Tema & Add-on</b>.
                    </div>
                @else
                    <div class="row g-2 mb-3">
                        @foreach ($tema as $t)
                            <div class="col-4 col-md-3 col-xl-2">
                                <div class="kartu-tema" data-id="{{ $t->id }}" data-nama="{{ $t->nama }}" title="{{ $t->keterangan }}">
                                    @if ($t->urlFoto())
                                        <img src="{{ $t->urlFoto() }}" class="foto" alt="{{ $t->nama }}">
                                    @else
                                        <div class="foto"><i class="bi bi-image"></i></div>
                                    @endif
                                    <div class="nama">{{ $t->nama }}</div>
                                    <span class="tanda"></span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                <h6 class="fw-bold mb-1">Add-on <span class="text-muted fw-normal small">(opsional)</span></h6>
                @forelse ($addon as $a)
                    <div class="baris-addon d-flex justify-content-between align-items-center py-2" data-id="{{ $a->id }}" data-nama="{{ $a->nama }}" data-harga="{{ (int) $a->harga }}">
                        <div>
                            <div class="fw-semibold small">{{ $a->nama }}</div>
                            <div class="text-muted" style="font-size:.75rem">{!! $a->harga > 0 ? 'Rp'.number_format($a->harga, 0, ',', '.').' / '.e($a->satuan) : '<span class="text-success fw-semibold">Gratis</span>' !!}{{ $a->keterangan ? ' · '.$a->keterangan : '' }}</div>
                        </div>
                        <div class="durasi-atur kecil">
                            <button type="button" class="kurang">−</button>
                            <span class="jumlah">0</span>
                            <button type="button" class="tambah">+</button>
                        </div>
                    </div>
                @empty
                    <div class="small text-muted">Belum ada add-on.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- ===== Ringkasan & pembayaran ===== --}}
    <div class="col-lg-4">
        <div class="card shadow-sm" style="position:sticky;top:1rem">
            <div class="card-body">
                <h6 class="fw-bold mb-3">Ringkasan & Pembayaran</h6>
                <div id="rRincian" class="small"></div>
                <div class="d-flex justify-content-between small mt-1"><span>Jadwal</span><b id="rJadwal">-</b></div>
                <div class="d-flex justify-content-between small"><span>Tema</span><b id="rTema" class="text-end ms-2">-</b></div>
                <hr>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span>Total</span><span class="fs-4 fw-bold" id="rTotal">Rp0</span>
                </div>

                <label class="form-label small fw-semibold">Metode pembayaran</label>
                <div class="btn-group w-100 mb-3" role="group">
                    @foreach (['Tunai', 'QRIS', 'Transfer'] as $m)
                        <input type="radio" class="btn-check" name="metode" id="m{{ $m }}" value="{{ $m }}" {{ old('metode', 'Tunai') === $m ? 'checked' : '' }}>
                        <label class="btn btn-outline-dark" for="m{{ $m }}">{{ $m }}</label>
                    @endforeach
                </div>

                <label class="form-label small fw-semibold">Uang diterima</label>
                <input type="number" name="uang_diterima" id="uang" value="{{ old('uang_diterima') }}" class="form-control mb-2 @error('uang_diterima') is-invalid @enderror" placeholder="50000">
                <div class="d-flex justify-content-between small mb-3"><span>Kembalian</span><b id="rKembali">Rp0</b></div>

                <div class="alert alert-light border small py-2">Pembayaran langsung tercatat lunas dan masuk ke laporan keuangan.</div>
                <button class="btn btn-dark w-100">Simpan & Cetak Nota</button>
            </div>
        </div>
    </div>
</div>
</form>

{{-- ===== Pop up pilih paket ===== --}}
<div class="modal fade" id="modalPaket" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="judulModalPaket">Pilih Paket</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                @foreach ($paket->groupBy('kategori') as $kategori => $kelompok)
                    <h6 class="fw-bold {{ $loop->first ? '' : 'mt-4' }} mb-2">{{ $kategori ?: 'Lainnya' }}</h6>
                    <div class="row g-3">
                        @foreach ($kelompok as $p)
                            <div class="col-6 col-md-4">
                                <div class="kartu-paket" data-id="{{ $p->id }}">
                                    @if ($p->foto_contoh)
                                        <img src="{{ asset('storage/'.$p->foto_contoh) }}" class="gambar" alt="{{ $p->nama_paket }}" loading="lazy">
                                    @else
                                        <div class="gambar"><i class="bi bi-camera"></i></div>
                                    @endif
                                    <div class="p-2 d-flex flex-column flex-grow-1">
                                        <div class="fw-bold small">{{ $p->nama_paket }}</div>
                                        <div class="text-muted" style="font-size:.75rem">{{ $p->durasi_menit }} menit{{ $p->maks_orang ? ' · maks. '.$p->maks_orang.' orang' : '' }}</div>
                                        <ul class="text-muted my-1" style="font-size:.74rem">
                                            @foreach (array_slice(array_filter(array_map('trim', preg_split('/\r?\n/', (string) $p->isi_paket))), 0, 4) as $baris)
                                                <li>{{ $baris }}</li>
                                            @endforeach
                                        </ul>
                                        <div class="fw-bold mt-auto">Rp{{ number_format($p->harga, 0, ',', '.') }}</div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>

<script>
    const urlSlot        = '{{ $urlSlot }}';
    const urlFotografer  = '{{ $urlFotografer }}';
    const PAKET          = {!! json_encode($dataPaket) !!};
    const INTERVAL       = {{ (int) $interval }};
    const BIAYA_PER_15   = {{ (int) $biayaPer15 }};
    const BIAYA_TEMA     = {{ (int) $biayaTema }};
    const MAKS_TEMA      = {{ (int) $maksTema }};
    const PROMO          = {!! json_encode($promo) !!};
    const MAKS_TAMBAH    = {{ (int) $maksTambahan }};
    const jamLama        = '{{ $jamLama }}';
    const fotograferLama = '{{ $fotograferLama }}';

    const $ = id => document.getElementById(id);
    const rupiah = n => 'Rp' + Math.round(n).toLocaleString('id-ID');
    const cariPaket = id => PAKET.find(p => p.id === Number(id));
    const baris = (kiri, kanan) => `<div class="d-flex justify-content-between"><span>${kiri}</span><span>${kanan}</span></div>`;

    let tambahan    = {!! json_encode($tambahanLama) !!};
    let temaDipilih = {!! json_encode($temaLama) !!};
    let addonQty    = {!! json_encode((object) $addonLama->all()) !!};
    let durasi      = {{ $durasiLama }};
    let nomor       = 0;

    // ===== Pelanggan: baru / lama punya akun / lama belum punya akun =====
    function aturPelanggan() {
        const akun = $('pelanggan_id').selectedOptions[0].dataset.akun;
        const baru = akun === '';
        $('kolomNama').style.display  = baru ? '' : 'none';
        $('kolomWa').style.display    = baru ? '' : 'none';
        $('kolomEmail').style.display = akun === '1' ? 'none' : '';
        $('infoAkun').textContent = akun === '1'
            ? 'Pelanggan ini sudah punya akun. Pesanan otomatis masuk ke akunnya.'
            : (akun === '0'
                ? 'Pelanggan ini belum punya akun. Isi email untuk membuatkan akun; password dicetak di nota.'
                : 'Akun pelanggan dibuat otomatis. Email dan password dicetak di nota.');
    }

    // ===== Paket & durasi =====
    function semuaPaket() { return [$('paket_id').value, ...tambahan].map(cariPaket).filter(Boolean); }
    function durasiDasar() {
        const min = semuaPaket().reduce((t, p) => t + p.durasi, 0);
        return Math.ceil(min / INTERVAL) * INTERVAL;
    }
    function biayaTambahan() { return Math.ceil((durasi - durasiDasar()) / 15) * BIAYA_PER_15; }

    // ===== Tema: hanya yang tersedia untuk paket, jatah gratis dari paket =====
    function jatahGratis() { return semuaPaket().reduce((t, p) => t + p.gratis, 0) || 1; }
    function biayaTema() { return Math.max(temaDipilih.length - jatahGratis(), 0) * BIAYA_TEMA; }
    function temaBoleh() {
        const daftar = semuaPaket();
        if (!daftar.length) return [];
        if (daftar.some(p => p.tema === null)) return null; // ada paket tanpa pengaturan = semua tema
        return [...new Set(daftar.flatMap(p => p.tema))];
    }

    // ===== Orang: aturan dari paket utama =====
    function aturanOrang() { return cariPaket($('paket_id').value) || null; }
    function biayaOrang() {
        const p = aturanOrang(), j = Math.max(1, parseInt($('jumlahOrang').value || 1));
        if (!p || !p.maks || j <= p.maks || p.lebih <= 0) return 0;
        return p.cara === 'sekali' ? p.lebih : (j - p.maks) * p.lebih;
    }
    function orangMelebihi() {
        const p = aturanOrang(), j = Math.max(1, parseInt($('jumlahOrang').value || 1));
        return !!(p && p.maks && j > p.maks && p.lebih <= 0);
    }
    function butuhFotografer() { return semuaPaket().some(p => p.foto); }

    // ===== Add-on =====
    function biayaAddon() {
        let t = 0;
        document.querySelectorAll('.baris-addon').forEach(b => t += (addonQty[b.dataset.id] || 0) * Number(b.dataset.harga));
        return t;
    }

    // ===== Promo musiman (sama dengan perhitungan di server) =====
    function promoTerbaik(daftar) {
        let terbaik = null;
        PROMO.forEach(pr => {
            const dasar = daftar.filter(p => !pr.kategori || !pr.kategori.length || pr.kategori.includes(p.kategori)).reduce((t, p) => t + p.harga, 0);
            if (dasar <= 0) return;
            const pot = pr.jenis === 'nominal' ? Math.min(pr.nilai, dasar) : Math.round(dasar * pr.nilai / 100);
            if (!terbaik || pot > terbaik.potongan) terbaik = { nama: pr.nama, potongan: pot };
        });
        return terbaik;
    }
    function diskon() { const p = promoTerbaik(semuaPaket()); return p ? p.potongan : 0; }

    function total() {
        return Math.max(0, semuaPaket().reduce((t, p) => t + p.harga, 0) + biayaTambahan() + biayaTema() + biayaAddon() + biayaOrang() - diskon());
    }

    function gambarPaket() {
        const el = $('daftarChip');
        el.innerHTML = '';
        tambahan.forEach((id, i) => {
            const p = cariPaket(id);
            if (!p) return;
            const chip = document.createElement('span');
            chip.className = 'chip-paket';
            chip.textContent = '+ ' + p.nama;
            const x = document.createElement('button');
            x.type = 'button';
            x.innerHTML = '&times;';
            x.onclick = () => { tambahan.splice(i, 1); ubahPesanan(); };
            chip.appendChild(x);
            el.appendChild(chip);
        });
        $('pilihTambahan').disabled = !$('paket_id').value || tambahan.length >= MAKS_TAMBAH;

        // Tombol pilih paket menampilkan paket yang dipilih
        const utama = cariPaket($('paket_id').value);
        const teks = $('teksPaket');
        teks.innerHTML = '';
        if (utama) {
            const b = document.createElement('b'); b.textContent = utama.nama;
            const k = document.createElement('span'); k.className = 'text-muted small'; k.textContent = ` · ${utama.durasi} mnt · ${rupiah(utama.harga)}`;
            teks.append(b, k);
        } else {
            teks.innerHTML = '<span class="text-muted">Pilih paket</span>';
        }
        $('tombolTambah').disabled = $('pilihTambahan').disabled;
    }

    function gambarDurasi() {
        const dasar = durasiDasar();
        if (!dasar) {
            $('labelDurasi').textContent = '-';
            $('durasiKurang').disabled = $('durasiTambah').disabled = true;
            $('infoDurasi').textContent = 'Pilih paket dulu';
            return;
        }
        if (durasi < dasar) durasi = dasar;
        $('labelDurasi').textContent = `${durasi} menit`;
        $('durasiKurang').disabled = durasi <= dasar;
        $('durasiTambah').disabled = durasi >= 600;
        const tambahMenit = durasi - dasar;
        $('infoDurasi').textContent = tambahMenit > 0 ? `tambah waktu ${tambahMenit} menit (${rupiah(biayaTambahan())})` : `sesuai paket`;
    }

    function gambarTema() {
        const gratis = jatahGratis();
        const boleh  = temaBoleh();
        // Buang pilihan yang tidak tersedia untuk paket ini
        if (boleh) temaDipilih = temaDipilih.filter(id => boleh.includes(id));
        temaDipilih = temaDipilih.slice(0, MAKS_TEMA);

        let tampil = 0;
        document.querySelectorAll('.kartu-tema').forEach(k => {
            const id = Number(k.dataset.id);
            const ada = boleh === null || boleh.includes(id);
            k.parentElement.style.display = ada ? '' : 'none';
            if (ada) tampil++;
            const urutan = temaDipilih.indexOf(id);
            k.classList.toggle('dipilih', urutan > -1);
            k.querySelector('.tanda').textContent = urutan < 0 ? '' : (MAKS_TEMA === 1 ? '✓ Dipilih' : (urutan < gratis ? '✓ Gratis' : '+' + rupiah(BIAYA_TEMA)));
        });
        if ($('temaKosong')) $('temaKosong').style.display = $('paket_id').value ? 'none' : 'block';
        $('infoTema').textContent = MAKS_TEMA === 1
            ? (temaDipilih.length ? '1 tema dipilih' : `${tampil} tema tersedia`)
            : `${temaDipilih.length} dipilih · gratis ${gratis}, berikutnya ${rupiah(BIAYA_TEMA)}/tema`;
    }

    function gambarOrang() {
        const p = aturanOrang();
        let info = '';
        if (p && p.maks) {
            info = `Maks. ${p.maks} orang` + (p.lebih > 0 ? ` · lebih: +${rupiah(p.lebih)}${p.cara === 'per_orang' ? '/orang' : ''}` : '');
        }
        if (orangMelebihi()) info = `<span class="text-danger">Paket ini maksimal ${p.maks} orang.</span>`;
        $('infoOrang').innerHTML = info;
        $('jumlahOrang').classList.toggle('is-invalid', orangMelebihi());
    }

    function gambarAddon() {
        document.querySelectorAll('.baris-addon').forEach(b => {
            const j = addonQty[b.dataset.id] || 0;
            b.querySelector('.jumlah').textContent = j;
            b.querySelector('.kurang').disabled = j <= 0;
            b.querySelector('.tambah').disabled = j >= 20;
        });
    }

    function ubahPesanan() {
        if (!$('paket_id').value) { tambahan = []; durasi = 0; }
        gambarPaket();
        gambarDurasi();
        gambarTema();
        gambarOrang();
        muatSlot();
    }

    // ===== Jam kosong (+ saran jam terdekat) =====
    async function muatSlot(jamDiinginkan = null) {
        const nomorIni = ++nomor;
        $('kotakSaran').style.display = 'none';
        if (!$('paket_id').value || !$('tanggal').value) {
            $('jam_mulai').innerHTML = '<option value="">Pilih paket & tanggal dulu</option>';
            hitung(); muatFotografer();
            return;
        }
        $('jam_mulai').innerHTML = '<option value="">Memuat jam kosong...</option>';
        const res  = await fetch(`${urlSlot}?paket_id=${$('paket_id').value}&durasi=${durasi}&tanggal=${$('tanggal').value}`, { headers: { 'Accept': 'application/json' } });
        const data = await res.json();
        if (nomorIni !== nomor) return;

        const kosong = (data.semua ?? []).filter(s => s.status === 'kosong');
        const pilih  = jamDiinginkan || jamLama;

        if (!kosong.length) {
            $('jam_mulai').innerHTML = `<option value="">${data.pesan ?? 'Tidak ada jam kosong'}</option>`;
        } else {
            $('jam_mulai').innerHTML = '<option value="">Pilih jam</option>' +
                kosong.map(s => `<option value="${s.jam}" ${s.jam === pilih ? 'selected' : ''}>${s.jam} – ${s.selesai}</option>`).join('');
        }

        if (data.saran?.length) {
            const kotak = $('kotakSaran');
            kotak.innerHTML = '<b>Jam terdekat yang tersedia:</b> ';
            data.saran.forEach(s => {
                const b = document.createElement('button');
                b.type = 'button';
                b.textContent = s.label;
                b.onclick = () => { $('tanggal').value = s.tanggal; muatSlot(s.jam); };
                kotak.appendChild(b);
            });
            kotak.style.display = 'block';
        }

        hitung();
        muatFotografer();
    }

    // ===== Fotografer yang bisa bertugas =====
    async function muatFotografer() {
        if ($('paket_id').value && !butuhFotografer()) {
            $('fotografer_id').innerHTML = '<option value="">Tidak perlu fotografer (foto sendiri)</option>';
            return;
        }
        if (!$('paket_id').value || !$('tanggal').value || !$('jam_mulai').value) {
            $('fotografer_id').innerHTML = '<option value="">Pilih jam dulu</option>';
            return;
        }
        const dipilih = $('fotografer_id').value || fotograferLama;
        const res  = await fetch(`${urlFotografer}?paket_id=${$('paket_id').value}&tanggal=${$('tanggal').value}&jam_mulai=${$('jam_mulai').value}`, { headers: { 'Accept': 'application/json' } });
        const data = await res.json();

        $('fotografer_id').innerHTML = '<option value="">Otomatis (dipilih sistem)</option>' + data.map(f => {
            const pilih = f.bisa && String(f.id) === String(dipilih) ? 'selected' : '';
            const mati  = f.bisa ? '' : 'disabled';
            const ket   = f.bisa ? '' : ` — ${f.alasan}`;
            return `<option value="${f.id}" ${pilih} ${mati}>${f.nama}${ket}</option>`;
        }).join('');
    }

    // ===== Ringkasan, total, kembalian =====
    function hitung() {
        const t = total();
        let html = semuaPaket().map(p => baris(p.nama, rupiah(p.harga))).join('');
        if (biayaTambahan() > 0) html += baris('Tambahan durasi', rupiah(biayaTambahan()));
        const temaBayar = Math.max(temaDipilih.length - jatahGratis(), 0);
        if (temaBayar > 0) html += baris(`Tema tambahan ×${temaBayar}`, rupiah(biayaTema()));
        if (biayaOrang() > 0) html += baris('Tambahan orang', rupiah(biayaOrang()));
        const promo = promoTerbaik(semuaPaket());
        if (promo) html += baris(`<span class="text-success">${promo.nama}</span>`, `<span class="text-success">−${rupiah(promo.potongan)}</span>`);
        document.querySelectorAll('.baris-addon').forEach(b => {
            const j = addonQty[b.dataset.id] || 0;
            if (j > 0) html += baris(`${b.dataset.nama} ×${j}`, rupiah(j * Number(b.dataset.harga)));
        });
        $('rRincian').innerHTML = html || '<span class="text-muted">Belum ada paket</span>';

        const namaTema = temaDipilih.map(id => document.querySelector(`.kartu-tema[data-id="${id}"]`)?.dataset.nama).filter(Boolean);
        $('rTema').textContent = namaTema.length ? namaTema.join(', ') : '-';

        const metode = document.querySelector('input[name="metode"]:checked')?.value;
        if (metode !== 'Tunai') { $('uang').value = t || ''; $('uang').readOnly = true; }
        else { $('uang').readOnly = false; }

        const uang = parseFloat($('uang').value || 0);
        const jam  = $('jam_mulai').selectedOptions[0];
        $('rJadwal').textContent = ($('tanggal').value && $('jam_mulai').value) ? `${$('tanggal').value}, ${jam.text}` : '-';
        $('rTotal').textContent   = rupiah(t);
        $('rKembali').textContent = rupiah(Math.max(uang - t, 0));
    }

    // ===== Peristiwa =====
    $('pelanggan_id').addEventListener('change', aturPelanggan);
    $('paket_id').addEventListener('change', () => { durasi = 0; ubahPesanan(); });
    $('pilihTambahan').addEventListener('change', function () {
        if (this.value && tambahan.length < MAKS_TAMBAH) tambahan.push(Number(this.value));
        this.value = '';
        ubahPesanan();
    });
    // ===== Pop up pilih paket (kartu bergambar) =====
    const modalPaket = new bootstrap.Modal($('modalPaket'));
    let modePaket = 'utama';
    function bukaPaket(mode) {
        modePaket = mode;
        $('judulModalPaket').textContent = mode === 'utama' ? 'Pilih Paket' : 'Tambah Paket';
        document.querySelectorAll('.kartu-paket').forEach(k =>
            k.classList.toggle('dipilih', mode === 'utama' && k.dataset.id === $('paket_id').value));
        modalPaket.show();
    }
    $('tombolPaket').addEventListener('click', () => bukaPaket('utama'));
    $('tombolTambah').addEventListener('click', () => bukaPaket('tambahan'));
    document.querySelectorAll('.kartu-paket').forEach(k => k.addEventListener('click', () => {
        const sasaran = modePaket === 'utama' ? $('paket_id') : $('pilihTambahan');
        sasaran.value = k.dataset.id;
        sasaran.dispatchEvent(new Event('change'));
        modalPaket.hide();
    }));

    $('durasiKurang').onclick = () => { durasi -= INTERVAL; ubahPesanan(); };
    $('durasiTambah').onclick = () => { durasi += INTERVAL; ubahPesanan(); };
    $('tanggal').addEventListener('change', () => muatSlot());
    $('jam_mulai').addEventListener('change', () => { hitung(); muatFotografer(); });
    $('uang').addEventListener('input', hitung);
    $('jumlahOrang').addEventListener('input', () => { gambarOrang(); hitung(); });
    document.querySelectorAll('input[name="metode"]').forEach(r => r.addEventListener('change', hitung));

    document.querySelectorAll('.kartu-tema').forEach(k => k.addEventListener('click', () => {
        const id = Number(k.dataset.id);
        const i  = temaDipilih.indexOf(id);
        if (i > -1) {
            temaDipilih.splice(i, 1);
        } else {
            if (temaDipilih.length >= MAKS_TEMA) temaDipilih.shift(); // sudah penuh: ganti pilihan paling awal
            temaDipilih.push(id);
        }
        gambarTema(); hitung();
    }));

    document.querySelectorAll('.baris-addon').forEach(b => {
        b.querySelector('.tambah').onclick = () => { addonQty[b.dataset.id] = Math.min((addonQty[b.dataset.id] || 0) + 1, 20); gambarAddon(); hitung(); };
        b.querySelector('.kurang').onclick = () => { addonQty[b.dataset.id] = Math.max((addonQty[b.dataset.id] || 0) - 1, 0); gambarAddon(); hitung(); };
    });

    $('formRegistrasi').addEventListener('submit', function () {
        $('inDurasi').value = durasi;
        $('inTambahan').innerHTML = tambahan.map(id => `<input type="hidden" name="tambahan[]" value="${id}">`).join('');
        $('inTema').innerHTML = temaDipilih.map(id => `<input type="hidden" name="tema[]" value="${id}">`).join('');
        $('inAddon').innerHTML = Object.entries(addonQty).filter(([, j]) => j > 0)
            .map(([id, j]) => `<input type="hidden" name="addon[${id}]" value="${j}">`).join('');
    });

    // ===== Mulai =====
    aturPelanggan();
    gambarPaket();
    gambarDurasi();
    gambarTema();
    gambarOrang();
    gambarAddon();
    muatSlot();
</script>
@endsection
