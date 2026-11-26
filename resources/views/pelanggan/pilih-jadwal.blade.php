@extends('layouts.pelanggan')
@section('judul', 'Pilih Jadwal')

@php
    $dataPaket = $daftarPaket->map(fn ($p) => [
        'id'       => $p->id,
        'nama'     => $p->nama_paket,
        'kategori' => $p->kategori,
        'durasi'   => (int) $p->durasi_menit,
        'harga'    => (int) $p->harga,
        'foto'     => $p->foto_contoh ? asset('storage/'.$p->foto_contoh) : null,
        'isi'      => collect(preg_split('/\r?\n/', (string) $p->isi_paket))->map(fn ($b) => trim($b))->filter()->values(),
    ])->values();
@endphp

@section('isi')
@include('pelanggan._langkah', ['aktif' => 'jadwal'])

<style>
    .kartu-jadwal { background:#fff; border-radius:18px; border:1px solid var(--cs-garis); box-shadow:0 4px 18px rgba(0,0,0,.04); padding:14px 18px; }

    /* Bar paket & durasi */
    .bar-pesanan { background:#fff; border:1px solid var(--cs-garis); border-radius:16px; padding:10px 16px; }
    .chip-paket { display:inline-flex; align-items:center; gap:6px; background:var(--cs-kuning-muda); color:var(--cs-gelap); border-radius:30px; padding:4px 12px; font-size:.85rem; font-weight:600; }
    .chip-paket button { border:none; background:transparent; line-height:1; color:var(--cs-teks-muda); padding:0 0 0 2px; font-size:1rem; }
    .btn-tambah-paket { border:1.5px dashed #cfcfd5; background:#fff; color:var(--cs-gelap-2); border-radius:30px; padding:3px 12px; font-size:.85rem; font-weight:600; }
    .btn-tambah-paket:hover:not(:disabled) { border-color:var(--cs-kuning); background:var(--cs-kuning-muda); }
    .durasi-atur { display:inline-flex; align-items:center; border:1px solid var(--cs-garis); border-radius:30px; overflow:hidden; }
    .durasi-atur button { border:none; background:var(--cs-abu); width:32px; height:32px; font-weight:700; color:var(--cs-gelap); }
    .durasi-atur button:disabled { color:#c9c9ce; }
    .durasi-atur span { padding:0 12px; font-weight:700; font-size:.88rem; min-width:130px; text-align:center; }

    /* Strip tanggal (geser ke samping) */
    .tombol-bulat { border:1px solid var(--cs-garis); background:#fff; width:32px; height:32px; border-radius:50%; color:var(--cs-gelap); line-height:1; display:inline-flex; align-items:center; justify-content:center; }
    .tombol-bulat:hover { background:var(--cs-kuning-muda); }
    .strip-tanggal { display:flex; gap:8px; overflow-x:auto; scroll-behavior:smooth; scrollbar-width:none; padding:2px; }
    .strip-tanggal::-webkit-scrollbar { display:none; }
    .tgl-chip { flex:0 0 62px; border:1px solid var(--cs-garis); background:#fff; border-radius:14px; padding:6px 0; text-align:center; line-height:1.15; color:var(--cs-gelap); }
    .tgl-chip small { display:block; font-size:.68rem; color:var(--cs-teks-muda); font-weight:600; }
    .tgl-chip b { display:block; font-size:1.15rem; }
    .tgl-chip:hover:not(.dipilih) { background:var(--cs-kuning-muda); }
    .tgl-chip.hari-ini { border-color:var(--cs-kuning); }
    .tgl-chip.dipilih { background:var(--cs-gelap); border-color:var(--cs-gelap); color:#fff; }
    .tgl-chip.dipilih small { color:var(--cs-kuning); }
    .input-kalender { position:absolute; opacity:0; width:1px; height:1px; pointer-events:none; }

    /* Tab Pagi / Siang / Sore / Malam */
    .tab-waktu { display:grid; grid-template-columns:repeat(4,1fr); gap:6px; }
    .tab-waktu button { border:1.5px solid var(--cs-garis); background:#fff; border-radius:12px; padding:6px 4px; font-size:.82rem; font-weight:600; color:var(--cs-gelap-2); line-height:1.2; }
    .tab-waktu button i { margin-right:4px; }
    .tab-waktu button small { display:block; font-size:.68rem; font-weight:500; color:var(--cs-teks-muda); }
    .tab-waktu button:hover:not(.aktif):not(:disabled) { background:var(--cs-abu); }
    .tab-waktu button:disabled { opacity:.5; }
    .tab-waktu button.aktif { background:var(--cs-kuning-muda); border-color:var(--cs-gelap); color:var(--cs-gelap); }
    .tab-waktu button.aktif small { color:var(--cs-gelap-2); }

    /* Slot jam */
    .grid-jam { display:grid; grid-template-columns:repeat(6,1fr); gap:8px; }
    .slot { border:1px solid var(--cs-garis); border-radius:12px; height:46px; font-weight:600; font-size:.88rem; background:#fff; color:var(--cs-gelap); line-height:1.1; }
    .slot small { display:block; font-size:.64rem; font-weight:600; margin-top:2px; color:var(--cs-teks-muda); }
    .slot:hover:not(.terisi):not(.ditahan):not(.lewat):not(.dipilih):not(.dalam-sesi) { background:var(--cs-kuning-muda); border-color:var(--cs-kuning); }
    .slot.dipilih { background:var(--cs-kuning); border-color:var(--cs-kuning); }
    .slot.dipilih small { color:var(--cs-gelap); }
    .slot.dalam-sesi { background:#fff0c2; border-color:#ffe39a; }
    .slot.dalam-sesi small { color:#7a5600; }
    .slot.terisi { background:#f1f1f3; border-color:#f1f1f3; color:#b5b5ba; cursor:help; }
    .slot.lewat { background:#f8f8f9; border-color:#f8f8f9; color:#cfcfd4; cursor:not-allowed; }
    .slot.lewat small { color:#cfcfd4; }
    .slot.ditahan { background:#fff1e3; border-color:#ffd6a8; color:#b35c00; cursor:help; }
    .slot.ditahan small { color:#b35c00; }

    .ket-warna { font-size:.72rem; color:var(--cs-teks-muda); }
    .ket-warna i { display:inline-block; width:10px; height:10px; border-radius:3px; vertical-align:-1px; margin-right:3px; }

    .kotak-saran { background:var(--cs-kuning-muda); border-radius:12px; padding:8px 12px; font-size:.82rem; }
    .kotak-saran button { border:1px solid var(--cs-kuning); background:#fff; border-radius:20px; padding:2px 10px; font-size:.8rem; font-weight:600; margin:3px 4px 0 0; }
    .kotak-saran button:hover { background:var(--cs-kuning); }

    /* Bar bawah (menempel) */
    .bar-bawah { position:fixed; left:0; right:0; bottom:0; z-index:1030; background:#fff; border-top:1px solid var(--cs-garis); box-shadow:0 -6px 24px rgba(0,0,0,.06); padding:10px 0; }
    body { padding-bottom:76px; } /* ruang agar isi & footer tidak tertutup bar bawah */
    .bar-bawah .info { font-size:.85rem; color:var(--cs-gelap-2); line-height:1.3; }
    .bar-bawah .total { font-size:1.15rem; font-weight:800; color:var(--cs-gelap); }

    /* Kartu paket di pop up */
    .kartu-paket-pilih .gambar { height:110px; object-fit:cover; border-radius:14px 14px 0 0; }
    .kartu-paket-pilih .gambar-kosong { height:110px; background:var(--cs-kuning-muda); border-radius:14px 14px 0 0; display:flex; align-items:center; justify-content:center; color:var(--cs-kuning-tua); font-size:1.8rem; }

    @media (max-width:576px) {
        .grid-jam { grid-template-columns:repeat(4,1fr); }
        .tab-waktu button { font-size:.74rem; }
        .bar-bawah .info { display:none; }
    }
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

<form method="GET" action="{{ route('pesan.tema', $paket) }}" id="formJadwal">
    <input type="hidden" name="tanggal" id="inTanggal">
    <input type="hidden" name="jam_mulai" id="inJam">
    <input type="hidden" name="durasi" id="inDurasi">
    <div id="inTambahan"></div>
    {{-- Pilihan tema & add-on sebelumnya tetap dibawa --}}
    @foreach ($bawaTema as $id)
        <input type="hidden" name="tema[]" value="{{ $id }}">
    @endforeach
    @foreach ($bawaAddon as $id => $jumlah)
        <input type="hidden" name="addon[{{ $id }}]" value="{{ $jumlah }}">
    @endforeach

    {{-- ===== Paket & durasi ===== --}}
    <div class="bar-pesanan d-flex flex-wrap align-items-center gap-2 mb-3">
        <span class="small fw-semibold text-muted me-1">Paket:</span>
        <div id="daftarChip" class="d-flex flex-wrap gap-1"></div>
        <button type="button" class="btn-tambah-paket" id="tombolTambahPaket" data-bs-toggle="modal" data-bs-target="#modalTambahPaket">
            <i class="bi bi-plus-lg"></i> Tambah Paket
        </button>

        {{-- Waktu sesi dihitung otomatis dari paket (tidak ditampilkan ke pelanggan) --}}
        <div class="d-none">
            <span class="small fw-semibold text-muted">Durasi:</span>
            <div class="durasi-atur">
                <button type="button" id="durasiKurang" title="Kurangi 1 slot">−</button>
                <span id="labelDurasi">-</span>
                <button type="button" id="durasiTambah" title="Tambah 1 slot">+</button>
            </div>
            <span class="small text-muted" id="infoDurasi"></span>
        </div>
    </div>

    {{-- ===== Pilih tanggal ===== --}}
    <div class="kartu-jadwal mb-3">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <div class="fw-bold">Pilih Tanggal <span class="text-muted fw-normal small ms-1" id="judulBulan"></span></div>
            <div class="d-flex gap-1 position-relative">
                <button type="button" class="tombol-bulat" id="geserKiri" title="Sebelumnya">‹</button>
                <button type="button" class="tombol-bulat" id="geserKanan" title="Berikutnya">›</button>
                <button type="button" class="tombol-bulat" id="bukaKalender" title="Pilih dari kalender"><i class="bi bi-calendar3"></i></button>
                <input type="date" id="inputKalender" class="input-kalender">
            </div>
        </div>
        <div class="strip-tanggal" id="stripTanggal"></div>
    </div>

    {{-- ===== Pilih jam ===== --}}
    <div class="kartu-jadwal mb-3">
        <div class="d-flex justify-content-between align-items-baseline mb-2">
            <div class="fw-bold">Pilih Jam Mulai</div>
            <div class="small text-muted" id="labelTanggal">Pilih tanggal terlebih dahulu.</div>
        </div>

        <div class="tab-waktu mb-2" id="tabWaktu"></div>
        <div id="pesanJam" class="text-danger small mb-2" style="display:none"></div>
        <div id="kotakSaran" class="kotak-saran mb-2" style="display:none"></div>
        <div class="grid-jam" id="daftarJam"></div>

        <div class="ket-warna mt-2" id="keterangan" style="display:none">
            <i style="background:#fff;border:1px solid var(--cs-garis)"></i>Tersedia
            <i class="ms-2" style="background:var(--cs-kuning)"></i>Jadwalmu
            <i class="ms-2" style="background:#fff1e3;border:1px solid #ffd6a8"></i>Sedang dipesan
            <i class="ms-2" style="background:#f1f1f3"></i>Penuh
            <i class="ms-2" style="background:#f8f8f9;border:1px solid var(--cs-garis)"></i>Lewat
            <span class="ms-2">· Klik jam yang penuh untuk melihat saran jam terdekat.</span>
        </div>
    </div>

    {{-- ===== Bar bawah: ringkasan + tombol ===== --}}
    <div class="bar-bawah">
        <div class="container d-flex justify-content-between align-items-center gap-3">
            <a href="{{ route('paket.index') }}" class="btn btn-outline-dark">← Kembali</a>
            <div class="info text-center flex-grow-1" id="ringkasan"></div>
            <div class="text-end">
                <div class="small text-muted lh-1">Total</div>
                <div class="total" id="totalBawah">Rp0</div>
            </div>
            <button class="btn btn-dark px-4" id="tombolLanjut" disabled>Selanjutnya →</button>
        </div>
    </div>
</form>

{{-- ===== Pop up: Tambah Paket ===== --}}
<div class="modal fade" id="modalTambahPaket" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Tambah Paket</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted mb-3">Paket tambahan dikerjakan berurutan dalam satu kedatangan. Jadwalmu otomatis menyesuaikan.</p>
                <div class="row g-3" id="daftarKartuPaket"></div>
            </div>
        </div>
    </div>
</div>

<script>
    const urlSlot      = '{{ route('slot') }}';
    const PAKET        = {!! json_encode($dataPaket) !!};
    const AWAL         = {!! json_encode($awal) !!};
    const UTAMA        = {{ (int) $paket->id }};
    const INTERVAL     = {{ (int) $interval }};
    const BIAYA_PER_15 = {{ (int) $biayaPer15 }};
    const MAKS_TAMBAH  = {{ (int) $maksTambahan }};
    const PROMO        = {!! json_encode($promo) !!};
    const urlTunggu    = '{{ route('daftar-tunggu.simpan') }}';
    const csrf         = '{{ csrf_token() }}';
    const MAKS_HARI    = 90; // tanggal yang bisa dipesan: 90 hari ke depan
    const HARI   = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
    const BULAN  = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    const BULAN_PANJANG = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    const KELOMPOK = [
        { kode: 'pagi',  nama: '<i class="bi bi-sunrise"></i>Pagi',  dari: 0,       sampai: 12 * 60 },
        { kode: 'siang', nama: '<i class="bi bi-sun"></i>Siang',     dari: 12 * 60, sampai: 15 * 60 },
        { kode: 'sore',  nama: '<i class="bi bi-sunset"></i>Sore',   dari: 15 * 60, sampai: 18 * 60 },
        { kode: 'malam', nama: '<i class="bi bi-moon"></i>Malam',    dari: 18 * 60, sampai: 24 * 60 },
    ];

    const $ = id => document.getElementById(id);
    const rupiah = n => 'Rp' + Number(n).toLocaleString('id-ID');
    const esc = t => String(t ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const menit = j => { const [h, m] = j.split(':').map(Number); return h * 60 + m; };
    const jamDari = m => `${String(Math.floor(m / 60) % 24).padStart(2, '0')}:${String(m % 60).padStart(2, '0')}`;
    const cariPaket = id => PAKET.find(p => p.id === Number(id));
    const isoTanggal = d => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;

    let tambahan = (AWAL.tambahan || []).filter(id => cariPaket(id)).slice(0, MAKS_TAMBAH);
    let durasi   = AWAL.durasi || 0;
    let tanggalDipilih = null;
    let jamDipilih     = null;
    let semuaSlot      = [];
    let kelompokAktif  = null;
    let nomorPermintaan = 0;
    let cariOtomatis    = !AWAL.tanggal; // saat halaman pertama dibuka

    const hariIni    = new Date(); hariIni.setHours(0, 0, 0, 0);
    const isoHariIni = isoTanggal(hariIni);
    const hariAkhir  = new Date(hariIni); hariAkhir.setDate(hariAkhir.getDate() + MAKS_HARI);

    // ===== Paket & durasi =====
    function semuaPaket() { return [UTAMA, ...tambahan].map(cariPaket).filter(Boolean); }
    function durasiDasar() {
        const min = semuaPaket().reduce((t, p) => t + p.durasi, 0);
        return Math.ceil(min / INTERVAL) * INTERVAL;
    }
    function biayaTambahan() { return Math.ceil((durasi - durasiDasar()) / 15) * BIAYA_PER_15; }
    function subtotal() { return semuaPaket().reduce((t, p) => t + p.harga, 0); }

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

    function gambarPaket() {
        const el = $('daftarChip');
        el.innerHTML = '';
        semuaPaket().forEach((p, i) => {
            const chip = document.createElement('span');
            chip.className = 'chip-paket';
            chip.textContent = p.nama;
            if (i > 0) {
                const x = document.createElement('button');
                x.type = 'button';
                x.innerHTML = '&times;';
                x.title = 'Hapus paket';
                x.onclick = () => { tambahan.splice(i - 1, 1); ubahPesanan(); };
                chip.appendChild(x);
            }
            el.appendChild(chip);
        });
        $('tombolTambahPaket').disabled = tambahan.length >= MAKS_TAMBAH;
    }

    function gambarDurasi() {
        const dasar = durasiDasar();
        if (durasi < dasar) durasi = dasar;
        $('labelDurasi').textContent = `${durasi / INTERVAL} slot · ${durasi} menit`;
        $('durasiKurang').disabled = durasi <= dasar;
        $('durasiTambah').disabled = durasi >= 600;
        const tambahSlot = (durasi - dasar) / INTERVAL;
        $('infoDurasi').textContent = tambahSlot > 0
            ? `+${tambahSlot} slot (${rupiah(biayaTambahan())})`
            : `minimal ${dasar / INTERVAL} slot`;
    }

    function gambarRingkasan() {
        const nama = semuaPaket().map(p => esc(p.nama)).join(' + ');
        if (jamDipilih) {
            const selesai = jamDari(menit(jamDipilih) + durasi);
            $('ringkasan').innerHTML = `${nama}<br>Jadwalmu: <b>${esc($('labelTanggal').textContent)} · ${jamDipilih} – ${selesai}</b>`;
        } else {
            $('ringkasan').innerHTML = `${nama}<br><span class="text-muted">Pilih tanggal & jam mulai</span>`;
        }
        const promo = promoTerbaik(semuaPaket());
        $('totalBawah').innerHTML = promo
            ? `<span class="text-muted text-decoration-line-through small fw-normal me-1">${rupiah(subtotal() + biayaTambahan())}</span>${rupiah(subtotal() + biayaTambahan() - promo.potongan)}`
            : rupiah(subtotal() + biayaTambahan());
        if (promo) $('ringkasan').innerHTML += `<br><span class="badge bg-warning">${esc(promo.nama)} −${rupiah(promo.potongan)}</span>`;
    }

    function ubahPesanan() {
        gambarPaket();
        gambarDurasi();
        jamDipilih = null;
        $('tombolLanjut').disabled = true;
        gambarRingkasan();
        if (tanggalDipilih) muatJam(tanggalDipilih);
    }

    $('durasiKurang').onclick = () => { durasi -= INTERVAL; ubahPesanan(); };
    $('durasiTambah').onclick = () => { durasi += INTERVAL; ubahPesanan(); };

    // ===== Pop up tambah paket (kartu) =====
    function gambarKartuPaket() {
        const el = $('daftarKartuPaket');
        el.innerHTML = '';
        PAKET.forEach(p => {
            const isi = (p.isi || []).map(b => `<li>${esc(b)}</li>`).join('');
            const gambar = p.foto
                ? `<img src="${esc(p.foto)}" class="w-100 gambar">`
                : `<div class="gambar-kosong"><i class="bi bi-camera"></i></div>`;
            const kolom = document.createElement('div');
            kolom.className = 'col-sm-6 col-lg-4';
            kolom.innerHTML = `
                <div class="card h-100 kartu-paket-pilih">
                    ${gambar}
                    <div class="card-body d-flex flex-column p-3">
                        <div class="fw-bold">${esc(p.nama)}</div>
                        <div class="small text-muted mb-1">${esc(p.kategori)} · ${p.durasi} menit foto</div>
                        <ul class="small ps-3 mb-2">${isi}</ul>
                        <div class="fw-bold mt-auto mb-2">${rupiah(p.harga)}</div>
                        <button type="button" class="btn btn-dark btn-sm w-100">Tambahkan</button>
                    </div>
                </div>`;
            kolom.querySelector('button').onclick = () => {
                if (tambahan.length >= MAKS_TAMBAH) return;
                tambahan.push(p.id);
                bootstrap.Modal.getOrCreateInstance($('modalTambahPaket')).hide();
                ubahPesanan();
            };
            el.appendChild(kolom);
        });
    }

    // ===== Strip tanggal =====
    function gambarStrip() {
        const el = $('stripTanggal');
        el.innerHTML = '';
        for (let i = 0; i <= MAKS_HARI; i++) {
            const d = new Date(hariIni); d.setDate(d.getDate() + i);
            const iso = isoTanggal(d);
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 'tgl-chip' + (iso === isoHariIni ? ' hari-ini' : '');
            b.dataset.tgl = iso;
            b.innerHTML = `<small>${i === 0 ? 'Hari ini' : HARI[d.getDay()]}</small><b>${d.getDate()}</b><small>${BULAN[d.getMonth()]}</small>`;
            b.onclick = () => pilihTanggal(iso);
            el.appendChild(b);
        }
    }

    $('geserKiri').onclick  = () => $('stripTanggal').scrollBy({ left: -$('stripTanggal').clientWidth * 0.8 });
    $('geserKanan').onclick = () => $('stripTanggal').scrollBy({ left:  $('stripTanggal').clientWidth * 0.8 });

    // Tombol kalender: buka pemilih tanggal bawaan browser
    $('inputKalender').min = isoHariIni;
    $('inputKalender').max = isoTanggal(hariAkhir);
    $('bukaKalender').onclick = () => {
        const inp = $('inputKalender');
        inp.value = tanggalDipilih || isoHariIni;
        if (inp.showPicker) inp.showPicker(); else inp.click();
    };
    $('inputKalender').addEventListener('change', function () {
        if (this.value >= isoHariIni && this.value <= isoTanggal(hariAkhir)) pilihTanggal(this.value);
    });

    function pilihTanggal(tgl, jamOtomatis = null) {
        tanggalDipilih = tgl;
        const d = new Date(tgl + 'T00:00:00');
        $('judulBulan').textContent = `· ${BULAN_PANJANG[d.getMonth()]} ${d.getFullYear()}`;
        document.querySelectorAll('#stripTanggal .tgl-chip').forEach(b => {
            const pilih = b.dataset.tgl === tgl;
            b.classList.toggle('dipilih', pilih);
            if (pilih) b.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
        });
        muatJam(tgl, jamOtomatis);
    }

    // ===== Jam =====
    const slotDalam = k => semuaSlot.filter(s => menit(s.jam) >= k.dari && menit(s.jam) < k.sampai);

    async function muatJam(tgl, jamOtomatis = null, jamSaran = null) {
        const nomor = ++nomorPermintaan;
        jamDipilih = null;
        $('tombolLanjut').disabled = true;
        $('pesanJam').style.display = 'none';
        $('kotakSaran').style.display = 'none';
        $('keterangan').style.display = 'none';
        $('tabWaktu').innerHTML = '';
        $('daftarJam').innerHTML = '';

        const d = new Date(tgl + 'T00:00:00');
        const label = `${HARI[d.getDay()]}, ${d.getDate()} ${BULAN[d.getMonth()]} ${d.getFullYear()}`;
        $('labelTanggal').textContent = label + ' — memuat...';
        gambarRingkasan();

        let url = `${urlSlot}?paket_id=${UTAMA}&durasi=${durasi}&tanggal=${tgl}`;
        if (jamSaran) url += `&jam=${jamSaran}`;
        const res  = await fetch(url, { headers: { 'Accept': 'application/json' } });
        const data = await res.json();
        if (nomor !== nomorPermintaan) return;

        // Pertama kali dibuka & tanggal ini tidak ada jam kosong: langsung pindah ke tanggal terdekat yang tersedia
        const adaJamKosong = (data.semua ?? []).some(s => s.status === 'kosong');
        if (cariOtomatis && !adaJamKosong && data.saran?.length && data.saran[0].tanggal !== tgl) {
            cariOtomatis = false;
            pilihTanggal(data.saran[0].tanggal);
            return;
        }
        cariOtomatis = false;

        $('labelTanggal').textContent = label;
        gambarRingkasan();
        semuaSlot = data.semua ?? [];

        if (data.pesan) {
            $('pesanJam').textContent = data.pesan;
            $('pesanJam').style.display = 'block';
        }
        if (data.saran?.length) tampilSaran(data.saran, jamSaran);
        if (!semuaSlot.length) return;

        // Hari ini penuh (ada jam terisi, tidak ada yang kosong): tawarkan daftar tunggu
        const adaKosongHariIni = semuaSlot.some(s => s.status === 'kosong');
        const adaTerisi        = semuaSlot.some(s => s.status === 'terisi' || s.status === 'ditahan');
        if (!adaKosongHariIni && adaTerisi && !jamSaran) tambahTombolTunggu(null);

        // Tab yang dibuka: periode jam yang diminta, atau periode pertama yang masih ada jam kosong
        const acuan = jamOtomatis || jamSaran;
        const dariAcuan = acuan ? KELOMPOK.find(k => menit(acuan) >= k.dari && menit(acuan) < k.sampai) : null;
        const adaKosong = KELOMPOK.find(k => slotDalam(k).some(s => s.status === 'kosong'));
        const adaIsi    = KELOMPOK.find(k => slotDalam(k).length);
        kelompokAktif = (dariAcuan && slotDalam(dariAcuan).length ? dariAcuan : null) || adaKosong || adaIsi;

        gambarTab();
        gambarJam();
        $('keterangan').style.display = 'block';

        if (jamOtomatis) {
            const tombol = document.querySelector(`#daftarJam .slot[data-jam="${jamOtomatis}"][data-status="kosong"]`);
            if (tombol) pilihJam(jamOtomatis);
        }
    }

    function gambarTab() {
        const el = $('tabWaktu');
        el.innerHTML = '';
        KELOMPOK.forEach(k => {
            const slot   = slotDalam(k);
            const kosong = slot.filter(s => s.status === 'kosong').length;
            const b = document.createElement('button');
            b.type = 'button';
            b.className = kelompokAktif?.kode === k.kode ? 'aktif' : '';
            b.innerHTML = `${k.nama}<small>${slot.length ? kosong + ' tersedia' : 'tutup'}</small>`;
            b.disabled = !slot.length;
            b.onclick = () => { kelompokAktif = k; gambarTab(); gambarJam(); };
            el.appendChild(b);
        });
    }

    function gambarJam() {
        const el = $('daftarJam');
        el.innerHTML = '';
        if (!kelompokAktif) return;

        slotDalam(kelompokAktif).forEach(s => {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 'slot';
            b.dataset.jam = s.jam;
            b.dataset.status = s.status;

            if (s.status === 'kosong') {
                b.textContent = s.jam;
                b.title = `Jadwalmu: ${s.jam} – ${s.selesai}`;
                b.onclick = () => pilihJam(s.jam);
            } else if (s.status === 'ditahan') {
                b.classList.add('ditahan');
                b.innerHTML = `${s.jam}<small>± ${s.sisa_menit} mnt</small>`;
                b.title = `Sedang dipesan orang lain. Jika tidak dibayar, terbuka lagi ± ${s.sisa_menit} menit.`;
                b.onclick = () => mintaSaran(s.jam);
            } else if (s.status === 'terisi') {
                b.classList.add('terisi');
                b.innerHTML = `${s.jam}<small>Penuh</small>`;
                b.title = 'Jam ini sudah dipesan. Klik untuk melihat saran jam terdekat.';
                b.onclick = () => mintaSaran(s.jam);
            } else {
                b.classList.add('lewat');
                b.innerHTML = `${s.jam}<small>Lewat</small>`;
                b.disabled = true;
                b.title = 'Jam ini sudah lewat';
            }
            el.appendChild(b);
        });

        if (jamDipilih) tandaiSesi();
    }

    function mintaSaran(jam) { muatJam(tanggalDipilih, null, jam); }

    function tampilSaran(saran, jamSaran) {
        const kotak = $('kotakSaran');
        kotak.innerHTML = `<div class="fw-semibold">${jamSaran ? 'Jam ' + esc(jamSaran) + ' sudah dipesan.' : ''} Jam terdekat yang tersedia:</div>`;
        saran.forEach(s => {
            const b = document.createElement('button');
            b.type = 'button';
            b.textContent = s.label;
            b.onclick = () => pilihTanggal(s.tanggal, s.jam);
            kotak.appendChild(b);
        });
        kotak.style.display = 'block';
        if (jamSaran) tambahTombolTunggu(jamSaran);
    }

    // Tombol "Masuk Daftar Tunggu" (untuk jam tertentu atau seharian)
    function tambahTombolTunggu(jam) {
        const kotak = $('kotakSaran');
        const f = document.createElement('form');
        f.method = 'POST';
        f.action = urlTunggu;
        f.className = 'mt-2 pt-2 border-top';
        f.innerHTML = `<input type="hidden" name="_token" value="${csrf}">
            <input type="hidden" name="paket_id" value="${UTAMA}">
            <input type="hidden" name="tanggal" value="${tanggalDipilih}">
            ${jam ? `<input type="hidden" name="jam" value="${jam}">` : ''}
            <div class="small mb-1">${jam ? 'Tetap ingin jam ' + esc(jam) + '?' : 'Jadwal hari ini penuh.'} Masuk daftar tunggu, studio akan mengabarimu lewat WhatsApp jika ada yang batal.</div>
            <button class="btn btn-sm btn-dark"><i class="bi bi-people me-1"></i>Masuk Daftar Tunggu</button>`;
        kotak.appendChild(f);
        kotak.style.display = 'block';
    }

    // Semua slot dalam rentang sesi ikut menyala
    function tandaiSesi() {
        const awal = menit(jamDipilih), akhir = awal + durasi;
        document.querySelectorAll('#daftarJam .slot').forEach(s => {
            const m = menit(s.dataset.jam);
            s.classList.toggle('dipilih', m === awal);
            s.classList.toggle('dalam-sesi', m > awal && m < akhir);
        });
    }

    function pilihJam(jam) {
        jamDipilih = jam;
        tandaiSesi();
        $('tombolLanjut').disabled = false;
        gambarRingkasan();
    }

    // ===== Kirim: isi data tersembunyi =====
    $('formJadwal').addEventListener('submit', function () {
        $('inTanggal').value = tanggalDipilih;
        $('inJam').value     = jamDipilih;
        $('inDurasi').value  = durasi;
        $('inTambahan').innerHTML = tambahan.map(id => `<input type="hidden" name="tambahan[]" value="${id}">`).join('');
    });

    // ===== Mulai =====
    gambarKartuPaket();
    gambarPaket();
    gambarDurasi();
    gambarStrip();
    gambarRingkasan();

    const tglAwal = AWAL.tanggal && AWAL.tanggal >= isoHariIni && AWAL.tanggal <= isoTanggal(hariAkhir) ? AWAL.tanggal : isoHariIni;
    pilihTanggal(tglAwal, AWAL.jam || null);
</script>
@endsection
