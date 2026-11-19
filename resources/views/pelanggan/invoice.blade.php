@php
    $rp       = fn ($n) => 'Rp'.number_format($n, 0, ',', '.');
    $sisa     = max(0, (float) $r->total_harga - $dibayar);
    $lunas    = $sisa <= 0;
    $terakhir = $berhasil->last();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bukti Bayar {{ $r->kode_reservasi }} | {{ $studio->nama_studio ?? 'Studio Foto' }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/cahaya.css') }}" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <style>
        .invoice { max-width: 720px; }
        .invoice .kepala { border-bottom: 3px solid var(--cs-kuning); }
        .label { font-size: .72rem; text-transform: uppercase; letter-spacing: .06em; color: var(--cs-teks-muda); font-weight: 600; }
        .cap { display:inline-block; border:2px solid #1f9d55; color:#1f9d55; border-radius:10px; padding:4px 12px; font-weight:700; letter-spacing:.06em; transform:rotate(-4deg); }
        .cap.belum { border-color: var(--cs-kuning-tua); color: var(--cs-kuning-tua); }
        #qr img, #qr canvas { width: 96px !important; height: 96px !important; }
        @media print {
            body { background: #fff !important; }
            .invoice { box-shadow: none !important; border: none !important; max-width: 100%; }
            .d-print-none { display: none !important; }
            @page { margin: 12mm; }
        }
    </style>
</head>
<body>
<div class="container py-4">
    <div class="invoice mx-auto d-flex gap-2 mb-3 d-print-none">
        <a href="{{ route('pesanan.index') }}" class="btn btn-outline-dark"><i class="bi bi-arrow-left"></i> Pesanan Saya</a>
        <button type="button" onclick="window.print()" class="btn btn-outline-dark ms-auto"><i class="bi bi-printer me-1"></i> Cetak</button>
        <button type="button" id="tombolUnduh" class="btn btn-dark"><i class="bi bi-download me-1"></i> Unduh PDF</button>
    </div>

    <div class="card invoice mx-auto shadow-sm" id="isiInvoice">
        <div class="card-body p-4">
            {{-- Kepala --}}
            <div class="kepala d-flex justify-content-between align-items-start pb-3 mb-3 gap-3">
                <div>
                    @if ($studio?->logo)
                        <img src="{{ asset('storage/'.$studio->logo) }}" style="height:46px;width:auto" alt="{{ $studio->nama_studio }}" class="mb-1">
                    @else
                        <div class="fs-4 fw-bold">{{ $studio->nama_studio ?? 'Studio Foto' }}</div>
                    @endif
                    <div class="small text-muted">{{ $studio->alamat ?? '' }}</div>
                    <div class="small text-muted">WA {{ $studio->no_kontak ?? '-' }}</div>
                </div>
                <div class="text-end">
                    <div class="fs-5 fw-bold">BUKTI PEMBAYARAN</div>
                    <div class="small text-muted">E-Invoice</div>
                    <div class="mt-2"><span class="cap {{ $lunas ? '' : 'belum' }}">{{ $lunas ? 'LUNAS' : 'BELUM LUNAS' }}</span></div>
                </div>
            </div>

            {{-- Data pesanan --}}
            <div class="row g-3 mb-3">
                <div class="col-sm-4">
                    <div class="label">Kode Reservasi</div>
                    <div class="fs-5 fw-bold">{{ $r->kode_reservasi }}</div>
                    <div id="qr" class="mt-2"></div>
                    <div class="small text-muted" style="font-size:.7rem">Tunjukkan saat datang ke studio</div>
                </div>
                <div class="col-sm-4">
                    <div class="label">Pemesan</div>
                    <div class="fw-semibold">{{ $r->pelanggan->nama }}</div>
                    <div class="small text-muted">{{ $r->pelanggan->no_wa }}</div>
                    <div class="small text-muted">{{ $r->pelanggan->email }}</div>
                    <div class="label mt-2">Tanggal Bayar</div>
                    <div class="small">{{ optional($terakhir?->dibayar_pada)->translatedFormat('d M Y, H:i') }}</div>
                </div>
                <div class="col-sm-4">
                    <div class="label">Jadwal Foto</div>
                    <div class="fw-semibold">{{ $r->tanggal->translatedFormat('l, d M Y') }}</div>
                    <div class="small">{{ substr($r->jam_mulai, 0, 5) }} – {{ substr($r->jam_selesai, 0, 5) }} WIB</div>
                    <div class="small text-muted">{{ $r->ruang->nama ?? '' }}{{ $r->jumlah_orang ? ' · '.$r->jumlah_orang.' orang' : '' }}</div>
                    <div class="small text-muted">Fotografer: {{ $r->fotografer->nama ?? ($r->paket && ! ($r->paket->butuh_fotografer ?? true) ? 'Foto sendiri' : 'Ditentukan studio') }}</div>
                </div>
            </div>

            {{-- Rincian --}}
            <div class="label mb-1">Rincian Pesanan</div>
            <div class="border rounded-3 p-3 mb-3">
                @include('pelanggan._rincian', ['r' => $r])
                @foreach ($r->item as $it)
                    @if ($it->paket?->isi_paket)
                        <div class="small text-muted mt-1" style="font-size:.75rem">
                            <b>Isi {{ $it->paket->nama_paket }}:</b>
                            {{ collect(preg_split('/\r?\n/', $it->paket->isi_paket))->map(fn ($b) => trim($b))->filter()->implode(' · ') }}
                        </div>
                    @endif
                @endforeach
                <hr class="my-2">
                <div class="d-flex justify-content-between fw-bold"><span>Total</span><span>{{ $rp($r->total_harga) }}</span></div>
            </div>

            {{-- Pembayaran --}}
            <div class="label mb-1">Pembayaran</div>
            <div class="border rounded-3 p-3 mb-3 small">
                @foreach ($berhasil as $b)
                    <div class="d-flex justify-content-between mb-1">
                        <span>
                            {{ $b->kanal === 'online' ? 'Online' : 'Di studio' }} · {{ $b->metode ?? '-' }}
                            <span class="text-muted">({{ optional($b->dibayar_pada)->format('d/m/Y H:i') }}{{ $b->order_id ? ' · '.$b->order_id : '' }})</span>
                        </span>
                        <span class="fw-semibold">{{ $rp($b->jumlah) }}</span>
                    </div>
                @endforeach
                <hr class="my-2">
                <div class="d-flex justify-content-between"><span>Sudah dibayar</span><span class="fw-bold text-success">{{ $rp($dibayar) }}</span></div>
                <div class="d-flex justify-content-between align-items-center mt-1">
                    <span>Sisa pembayaran</span>
                    <span class="fs-5 fw-bold">{{ $lunas ? 'Rp0 (Lunas)' : $rp($sisa) }}</span>
                </div>
                @unless ($lunas)
                    <div class="text-muted mt-1">Sisa pembayaran dilunasi di studio pada hari pemotretan.</div>
                @endunless
            </div>

            {{-- Catatan --}}
            <div class="small text-muted">
                <div class="label mb-1">Ketentuan</div>
                <ul class="ps-3 mb-0">
                    <li>Datang 10 menit sebelum jadwal. Terlambat lebih dari {{ \App\Models\Pengaturan::angka('toleransi_tidak_hadir_menit', 15) }} menit tanpa kabar dianggap tidak hadir.</li>
                    <li>{{ \App\Models\Pengaturan::kebijakanBatal() }}</li>
                    <li>File edit & cetak selesai 1–7 hari kerja; hasil foto dikirim ke galeri pribadi di akunmu.</li>
                </ul>
            </div>
        </div>
    </div>
    <p class="text-center small text-muted mt-3">Dokumen ini dibuat otomatis oleh sistem {{ $studio->nama_studio ?? '' }} dan sah tanpa tanda tangan.</p>
</div>

<script>
    // Kode QR berisi kode reservasi (untuk check-in di studio)
    if (window.QRCode) {
        new QRCode(document.getElementById('qr'), { text: {!! json_encode($r->kode_reservasi) !!}, width: 96, height: 96, correctLevel: QRCode.CorrectLevel.M });
    }

    // Unduh bukti bayar langsung sebagai file PDF (tanpa jendela cetak)
    document.getElementById('tombolUnduh').addEventListener('click', function () {
        const tombol = this;
        if (!window.html2pdf) { window.print(); return; }
        tombol.disabled = true;
        tombol.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Menyiapkan...';
        const isi = document.getElementById('isiInvoice');
        isi.classList.remove('shadow-sm');
        html2pdf().set({
            margin: 10,
            filename: {!! json_encode('Bukti-Bayar-'.$r->kode_reservasi.'.pdf') !!},
            image: { type: 'jpeg', quality: 0.98 },
            html2canvas: { scale: 2, useCORS: true, backgroundColor: '#ffffff' },
            jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' },
        }).from(isi).save().then(function () {
            isi.classList.add('shadow-sm');
            tombol.disabled = false;
            tombol.innerHTML = '<i class="bi bi-download me-1"></i> Unduh PDF';
        });
    });
</script>
</body>
</html>
