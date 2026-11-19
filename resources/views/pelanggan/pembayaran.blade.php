@extends('layouts.pelanggan')
@section('judul', 'Pembayaran')

@php
    $urlToken   = route('bayar.token', $r);
    $urlCek     = route('bayar.cek', $r);
    $batasIso   = optional($r->batas_bayar)->toIso8601String();
    $sudahBayar = in_array($r->status, ['Terkonfirmasi', 'Selesai']);
    $batal      = in_array($r->status, ['Dibatalkan', 'Kedaluwarsa', 'Tidak Hadir']) || $kedaluwarsa;
    $rp         = fn ($n) => 'Rp'.number_format($n, 0, ',', '.');
    $ikonMetode = ['qris' => 'bi-qr-code', 'va' => 'bi-bank', 'ewallet' => 'bi-wallet2'];
    $ketMetode  = ['qris' => 'Scan dari aplikasi bank / e-wallet apa pun', 'va' => 'BCA, BNI, BRI, Mandiri, Permata', 'ewallet' => 'GoPay, ShopeePay'];
@endphp

@section('isi')
@include('pelanggan._langkah', ['aktif' => 'bayar'])

<style>
    .kartu-metode { display:flex; align-items:center; gap:12px; border:1.5px solid var(--cs-garis); border-radius:14px; padding:12px 14px; cursor:pointer; background:#fff; transition:all .12s; }
    .kartu-metode:hover { border-color:var(--cs-gelap); }
    .kartu-metode .ikon { width:42px; height:42px; border-radius:12px; background:var(--cs-abu); display:flex; align-items:center; justify-content:center; font-size:1.25rem; flex-shrink:0; }
    .kartu-metode .bulat { margin-left:auto; width:20px; height:20px; border-radius:50%; border:2px solid #cfcfd5; flex-shrink:0; }
    .kartu-metode.dipilih { border-color:var(--cs-gelap); background:var(--cs-kuning-muda); box-shadow:0 0 0 3px rgba(255,194,26,.25); }
    .kartu-metode.dipilih .ikon { background:var(--cs-kuning); }
    .kartu-metode.dipilih .bulat { border:6px solid var(--cs-gelap); }
    .kotak-total { background:var(--cs-kuning-muda); border-radius:12px; padding:10px 12px; }
</style>

<div class="text-center mb-3">
    <h4 class="fw-bold mb-0">Pembayaran</h4>
    <p class="text-muted small mb-0">
        Selesaikan pembayaran agar reservasi terkonfirmasi.
    </p>
</div>

@if ($sudahBayar || $batal)
    {{-- ===== Setelah bayar / dibatalkan ===== --}}
    <div class="mx-auto" style="max-width: 520px">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <div class="text-center mb-3">
                    @if ($sudahBayar)
                        <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width:64px;height:64px;background:#e6f6ec">
                            <i class="bi bi-check-lg fs-2" style="color:#1f9d55"></i>
                        </div>
                        <h5 class="fw-bold mb-1">Pembayaran Berhasil</h5>
                        <p class="text-muted small mb-0">Reservasi kamu sudah <b>Terkonfirmasi</b>. Sampai jumpa di studio!</p>
                    @else
                        <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width:64px;height:64px;background:#fdecec">
                            <i class="bi bi-x-lg fs-2" style="color:#b42323"></i>
                        </div>
                        <h5 class="fw-bold mb-1">Reservasi {{ $r->status === 'Menunggu Pembayaran' ? 'Kedaluwarsa' : $r->status }}</h5>
                        <p class="text-muted small mb-0">
                            {{ in_array($r->status, ['Kedaluwarsa', 'Menunggu Pembayaran']) ? 'Batas waktu pembayaran sudah lewat, dan jadwalnya dibuka kembali.' : 'Reservasi ini sudah tidak aktif. Silakan pesan ulang di jadwal lain.' }}
                        </p>
                    @endif
                </div>

                <div class="rounded-3 p-3 mb-3" style="background:var(--cs-abu)">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small text-muted">Kode Reservasi</span>
                        <span class="fs-5 fw-bold">{{ $r->kode_reservasi }}</span>
                    </div>
                    <div class="d-flex justify-content-between small mb-1"><span>Jadwal</span><b>{{ $r->tanggal->translatedFormat('D, d M Y') }} · {{ substr($r->jam_mulai, 0, 5) }}–{{ substr($r->jam_selesai, 0, 5) }}</b></div>
                    <div class="d-flex justify-content-between small mb-1"><span>Total</span><b>{{ $rp($r->total_harga) }}</b></div>
                </div>

                @if ($sudahBayar)
                    <a href="{{ route('bayar.invoice', $r) }}" class="btn btn-dark w-100 mb-2"><i class="bi bi-receipt me-1"></i> Lihat Bukti Bayar</a>
                    <a href="{{ route('pesanan.index') }}" class="btn btn-outline-dark w-100">Pesanan Saya</a>
                @else
                    <a href="{{ route('paket.index') }}" class="btn btn-dark w-100">Pesan Ulang</a>
                @endif
            </div>
        </div>
    </div>
@else
    {{-- ===== Menunggu pembayaran ===== --}}
    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card shadow-sm h-100">
                <div class="card-body d-flex flex-column">
                    <div class="alert alert-warning small py-2 mb-3">
                        <i class="bi bi-clock me-1"></i>
                        <b>Bayar sebelum {{ $r->batas_bayar->format('H:i') }}</b>
                        (sisa waktu <span id="hitungMundur" class="fw-bold">--:--</span>). Lewat batas waktu, reservasi batal otomatis.
                    </div>

                    <h6 class="fw-bold mb-2">Pilih Metode Pembayaran</h6>
                    <div class="d-grid gap-2 mb-3" id="daftarMetode">
                        @foreach ($metode as $kode => $m)
                            <div class="kartu-metode" data-metode="{{ $kode }}" data-nama="{{ $m['nama'] }}" role="button" tabindex="0">
                                <div class="ikon"><i class="bi {{ $ikonMetode[$kode] ?? 'bi-credit-card' }}"></i></div>
                                <div>
                                    <div class="fw-semibold">{{ $m['nama'] }}</div>
                                    <div class="small text-muted">{{ $ketMetode[$kode] ?? '' }}</div>
                                </div>
                                <span class="bulat"></span>
                            </div>
                        @endforeach
                    </div>

                    <p class="small text-muted mb-3">
                        Status berubah otomatis menjadi <b>Terkonfirmasi</b> setelah pembayaran berhasil. Kamu tidak perlu mengirim bukti transfer.
                    </p>

                    <div class="mt-auto">
                        <div id="pesanGagal" class="alert alert-danger small py-2" style="display:none"></div>
                        <button type="button" id="tombolBayar" class="btn btn-dark w-100 py-2" disabled>Pilih metode pembayaran</button>
                        <a href="{{ $urlCek }}" class="btn btn-link btn-sm w-100 mt-1">Sudah bayar? Cek status pembayaran</a>
                    </div>
                </div>
            </div>
        </div>

        {{-- ===== Ringkasan ===== --}}
        <div class="col-lg-5">
            <div class="card shadow-sm h-100">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small text-muted">Kode Reservasi</span>
                        <span class="fs-5 fw-bold">{{ $r->kode_reservasi }}</span>
                    </div>
                    <div class="d-flex justify-content-between small mb-1"><span>Jadwal</span><b>{{ $r->tanggal->translatedFormat('D, d M Y') }} · {{ substr($r->jam_mulai, 0, 5) }}–{{ substr($r->jam_selesai, 0, 5) }}</b></div>
                    <div class="d-flex justify-content-between small mb-2"><span>Pemesan</span><b>{{ $r->pelanggan->nama }} · {{ $r->jumlah_orang }} orang</b></div>
                    <hr class="my-2">
                    @include('pelanggan._rincian', ['r' => $r])
                    <hr class="my-2">
                    <div class="kotak-total d-flex justify-content-between align-items-center">
                        <span class="fw-semibold">Total bayar</span>
                        <span class="fs-4 fw-bold">{{ $rp($tagihan) }}</span>
                    </div>
                    <p class="small text-muted mt-2 mb-0">{{ \App\Models\Pengaturan::kebijakanBatal() }}</p>
                </div>
            </div>
        </div>
    </div>

    {{-- ===== Pop up saat pelanggan mau meninggalkan halaman pembayaran ===== --}}
    <div class="modal fade" id="modalKeluar" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered" style="max-width:420px">
            <div class="modal-content" style="border-radius:18px">
                <div class="modal-body p-4 text-center">
                    <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width:56px;height:56px;background:var(--cs-kuning-muda)">
                        <i class="bi bi-hourglass-split fs-3"></i>
                    </div>
                    <h5 class="fw-bold mb-1">Pesananmu belum dibayar</h5>
                    <p class="small text-muted mb-3">
                        Jadwal <b>{{ $r->tanggal->translatedFormat('d M') }}, {{ substr($r->jam_mulai, 0, 5) }}</b> ditahan untukmu
                        sampai pukul <b>{{ $r->batas_bayar->format('H:i') }}</b>.
                    </p>
                    <div class="d-grid gap-2">
                        <button type="button" class="btn btn-dark" data-bs-dismiss="modal">Bayar Sekarang</button>
                        <button type="button" class="btn btn-outline-dark" id="tombolNanti">Bayar Nanti</button>
                        <form method="POST" action="{{ route('bayar.batal', $r) }}" id="formBatal">
                            @csrf
                            <button type="button" class="btn btn-link text-danger w-100 text-decoration-none" id="tombolBatal">Batalkan Pesanan</button>
                        </form>
                    </div>
                    <p class="small text-muted mt-2 mb-0" id="ketNanti">
                        <b>Bayar Nanti</b>: pesanan tetap ada di menu <b>Pesanan Saya</b> sampai batas waktu.
                    </p>
                    <div id="konfirmasiBatal" class="d-none mt-2 p-2 rounded-3" style="background:#fdecec">
                        <p class="small mb-2">Yakin batalkan? Jadwal ini akan dilepas dan bisa dipesan orang lain.</p>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-sm btn-outline-dark flex-fill" id="batalTidak">Tidak</button>
                            <button type="button" class="btn btn-sm btn-danger flex-fill" id="batalYa">Ya, Batalkan</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Skrip jendela pembayaran Midtrans (Snap) --}}
    <script src="{{ $snapUrl }}" data-client-key="{{ $clientKey }}"></script>
    <script>
        const urlToken = {!! json_encode($urlToken) !!};
        const urlCek   = {!! json_encode($urlCek) !!};
        const batas    = new Date({!! json_encode($batasIso) !!});
        const csrf     = {!! json_encode(csrf_token()) !!};
        const tagihan  = {!! json_encode($rp($tagihan)) !!};
        let metodeDipilih = null;
        const urlPesanan = {!! json_encode(route('pesanan.index')) !!};
        let bolehKeluar = false;   // true jika pelanggan memang sengaja pindah halaman
        let tujuanKeluar = null;   // link yang tadi diklik

        // Hitung mundur batas bayar
        function perbaruiHitungMundur() {
            const sisa = Math.max(0, Math.floor((batas - new Date()) / 1000));
            const m = String(Math.floor(sisa / 60)).padStart(2, '0');
            const s = String(sisa % 60).padStart(2, '0');
            document.getElementById('hitungMundur').textContent = `${m}:${s}`;
            if (sisa === 0) { bolehKeluar = true; location.reload(); }
        }
        perbaruiHitungMundur();
        setInterval(perbaruiHitungMundur, 1000);

        // Pilih metode: kartu bisa diklik
        const tombol = document.getElementById('tombolBayar');
        document.querySelectorAll('.kartu-metode').forEach(k => {
            const pilih = () => {
                document.querySelectorAll('.kartu-metode').forEach(x => x.classList.toggle('dipilih', x === k));
                metodeDipilih = k.dataset.metode;
                tombol.disabled = false;
                tombol.textContent = `Bayar ${tagihan} via ${k.dataset.nama}`;
            };
            k.addEventListener('click', pilih);
            k.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); pilih(); } });
        });

        // Tombol Bayar: minta token untuk metode terpilih, lalu buka jendela Midtrans
        tombol.addEventListener('click', async function () {
            if (!metodeDipilih) return;
            const pesan = document.getElementById('pesanGagal');
            const teksAwal = tombol.textContent;
            tombol.disabled = true;
            tombol.textContent = 'Membuka pembayaran...';
            pesan.style.display = 'none';

            try {
                const res = await fetch(urlToken, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json' },
                    body: JSON.stringify({ metode: metodeDipilih }),
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.pesan ?? data.message ?? 'Gagal membuat pembayaran.');

                const keCek = () => { bolehKeluar = true; location.href = urlCek; };
                window.snap.pay(data.token, { onSuccess: keCek, onPending: keCek, onError: keCek, onClose: keCek });
            } catch (e) {
                pesan.textContent = e.message;
                pesan.style.display = 'block';
                tombol.disabled = false;
                tombol.textContent = teksAwal;
            }
        });

        // ===== Konfirmasi sebelum meninggalkan halaman pembayaran =====
        const modalKeluar = new bootstrap.Modal(document.getElementById('modalKeluar'));
        const konfirmasi = document.getElementById('konfirmasiBatal');

        function tanyaKeluar(tujuan) {
            tujuanKeluar = tujuan;
            konfirmasi.classList.add('d-none');
            modalKeluar.show();
        }
        function keluar(url) {
            bolehKeluar = true;
            location.href = url;
        }

        // 1) Klik menu / link lain di halaman
        document.addEventListener('click', function (e) {
            const a = e.target.closest('a[href]');
            if (!a || bolehKeluar || a.closest('#modalKeluar')) return;
            if (a.href === urlCek || a.target === '_blank' || a.getAttribute('href').startsWith('#')) return;
            if (a.dataset.bsToggle) return;
            e.preventDefault();
            tanyaKeluar(a.href);
        });

        // 2) Tombol kembali (back) di browser / HP
        history.pushState({ halamanBayar: true }, '', location.href);
        window.addEventListener('popstate', function () {
            if (bolehKeluar) return;
            history.pushState({ halamanBayar: true }, '', location.href);
            tanyaKeluar(urlPesanan);
        });

        // 3) Tutup tab / refresh: browser hanya mengizinkan pesan bawaannya sendiri
        window.addEventListener('beforeunload', function (e) {
            if (bolehKeluar) return;
            e.preventDefault();
            e.returnValue = '';
        });

        document.getElementById('tombolNanti').addEventListener('click', () => keluar(tujuanKeluar || urlPesanan));
        document.getElementById('tombolBatal').addEventListener('click', () => konfirmasi.classList.remove('d-none'));
        document.getElementById('batalTidak').addEventListener('click', () => konfirmasi.classList.add('d-none'));
        document.getElementById('batalYa').addEventListener('click', function () {
            bolehKeluar = true;
            this.disabled = true;
            this.textContent = 'Membatalkan...';
            document.getElementById('formBatal').submit();
        });

        // Link "Sudah bayar? Cek status" boleh langsung
        document.querySelectorAll('a[href="' + urlCek + '"]').forEach(a => a.addEventListener('click', () => bolehKeluar = true));
    </script>
@endif
@endsection
