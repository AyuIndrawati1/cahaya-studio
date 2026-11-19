@php($studio = \App\Models\ProfilStudio::ambilProfil())
@php($diterima = session('uang_diterima', $bayar->jumlah ?? $reservasi->total_harga))
@php($passwordBaru = session('password_baru'))
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nota {{ $reservasi->kode_reservasi }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/cahaya.css') }}" rel="stylesheet">
    <style>
        .nota { max-width: 380px; }
        .baris { display: flex; justify-content: space-between; gap: 8px; font-size: 14px; margin-bottom: 4px; }
        .baris span:last-child { text-align: right; }
        .judul-bagian { font-size: 12px; font-weight: 700; color: #8a847a; text-transform: uppercase; letter-spacing: .05em; margin: 6px 0 2px; }
        .kotak-akun { border: 1.5px dashed #c9a94e; border-radius: 10px; padding: 8px 10px; }
        @media print { body { background: #fff !important; } .nota { box-shadow: none !important; border: none !important; } }
    </style>
</head>
<body class="bg-light">
<div class="container py-4">
    <div class="alert alert-success nota mx-auto d-print-none">Registrasi berhasil disimpan.</div>

    <div class="card nota mx-auto shadow-sm">
        <div class="card-body">
            <div class="text-center mb-3">
                @if ($studio?->logo)
                    <img src="{{ asset('storage/'.$studio->logo) }}" style="height:48px;width:auto;max-width:160px;object-fit:contain" class="mb-1">
                @endif
                <div class="fw-bold">{{ $studio->nama_studio ?? 'Studio Foto' }}</div>
                <div class="small text-muted">{{ $studio->alamat ?? '' }}</div>
                <div class="small text-muted">WA {{ $studio->no_kontak ?? '-' }}</div>
            </div>
            <hr class="my-2">
            <div class="text-center mb-2">
                <div class="small text-muted">Kode Reservasi</div>
                <div class="fs-4 fw-bold">{{ $reservasi->kode_reservasi }}</div>
            </div>
            <hr class="my-2">
            <div class="baris"><span>Waktu transaksi</span><span>{{ optional($bayar?->dibayar_pada)->format('d/m/Y H:i') }}</span></div>
            <div class="baris"><span>Pelanggan</span><span>{{ $reservasi->pelanggan->nama }}</span></div>
            <div class="baris"><span>Jadwal</span><span>{{ $reservasi->tanggal->format('d/m/Y') }}, {{ substr($reservasi->jam_mulai, 0, 5) }}–{{ substr($reservasi->jam_selesai, 0, 5) }}</span></div>
            <div class="baris"><span>Durasi</span><span>{{ $reservasi->durasi_menit }} menit</span></div>
            <div class="baris"><span>Ruang</span><span>{{ $reservasi->ruang->nama ?? '-' }}</span></div>
            <div class="baris"><span>Fotografer</span><span>{{ $reservasi->fotografer->nama ?? ($reservasi->paket && ! $reservasi->paket->butuh_fotografer ? 'Foto sendiri' : 'Belum ditugaskan') }}</span></div>
            <div class="baris"><span>Jumlah orang</span><span>{{ $reservasi->jumlah_orang }}</span></div>
            <hr class="my-2">

            {{-- Paket --}}
            <div class="judul-bagian">Paket</div>
            @forelse ($reservasi->item as $it)
                <div class="baris"><span>{{ $it->paket->nama_paket ?? '-' }}</span><span>Rp{{ number_format($it->harga, 0, ',', '.') }}</span></div>
            @empty
                <div class="baris"><span>{{ $reservasi->paket->nama_paket }}</span><span>Rp{{ number_format($reservasi->subtotal ?? $reservasi->total_harga, 0, ',', '.') }}</span></div>
            @endforelse
            @if ($reservasi->biaya_tambahan > 0)
                <div class="baris"><span>Tambahan durasi</span><span>Rp{{ number_format($reservasi->biaya_tambahan, 0, ',', '.') }}</span></div>
            @endif

            {{-- Tema --}}
            @if ($temaDipilih->isNotEmpty())
                <div class="judul-bagian">Tema / Background</div>
                @foreach ($temaDipilih as $t)
                    <div class="baris">
                        <span>{{ $t->tema->nama ?? '-' }}</span>
                        <span>{{ $t->harga > 0 ? 'Rp'.number_format($t->harga, 0, ',', '.') : 'Gratis' }}</span>
                    </div>
                @endforeach
            @elseif ($reservasi->latar)
                <div class="baris"><span>Latar</span><span>{{ $reservasi->latar }}</span></div>
            @endif

            {{-- Add-on --}}
            @if ($addonDipilih->isNotEmpty())
                <div class="judul-bagian">Add-on</div>
                @foreach ($addonDipilih as $a)
                    <div class="baris">
                        <span>{{ $a->addon->nama ?? '-' }} ×{{ $a->jumlah }}</span>
                        <span>{{ $a->subtotal > 0 ? 'Rp'.number_format($a->subtotal, 0, ',', '.') : 'Gratis' }}</span>
                    </div>
                @endforeach
            @endif

            @if ($reservasi->diskon > 0)
                <div class="baris"><span>Promo{{ $reservasi->promo_id ? ' '.optional(\App\Models\Promo::find($reservasi->promo_id))->nama : '' }}</span><span>−Rp{{ number_format($reservasi->diskon, 0, ',', '.') }}</span></div>
            @endif
            @if ($reservasi->biaya_orang > 0)
                <div class="baris"><span>Tambahan orang ({{ $reservasi->jumlah_orang }} orang)</span><span>Rp{{ number_format($reservasi->biaya_orang, 0, ',', '.') }}</span></div>
            @endif

            <hr class="my-2">
            <div class="baris fw-bold"><span>Total</span><span>Rp{{ number_format($reservasi->total_harga, 0, ',', '.') }}</span></div>
            <div class="baris"><span>Metode</span><span>{{ $bayar->metode ?? '-' }}</span></div>
            <div class="baris"><span>Diterima</span><span>Rp{{ number_format($diterima, 0, ',', '.') }}</span></div>
            <div class="baris"><span>Kembalian</span><span>Rp{{ number_format(max($diterima - $reservasi->total_harga, 0), 0, ',', '.') }}</span></div>
            <div class="baris"><span>Status</span><span class="fw-bold">LUNAS</span></div>

            @if ($akun)
                <hr class="my-2">
                <div class="kotak-akun">
                    <div class="small fw-bold mb-1">Akun Pelanggan</div>
                    <div class="baris"><span>Email</span><span>{{ $akun->email }}</span></div>
                    @if ($passwordBaru)
                        <div class="baris"><span>Password</span><span class="fw-bold">{{ $passwordBaru }}</span></div>
                        <div class="small text-muted">Login di website studio, lalu ganti password di menu Profil.</div>
                    @else
                        <div class="small text-muted">Login di website studio dengan email di atas untuk melihat pesanan dan hasil foto.</div>
                    @endif
                </div>
            @endif

            <hr class="my-2">
            <div class="small text-muted text-center">
                Admin: {{ $bayar?->admin?->nama ?? '-' }}<br>
                Hasil foto dapat dilihat di menu Pesanan Saya pada akun pelanggan.
            </div>
        </div>
    </div>

    @if ($passwordBaru)
        <div class="alert alert-warning nota mx-auto small mt-3 d-print-none">
            Password hanya ditampilkan <b>sekali</b>. Cetak nota ini sekarang sebelum meninggalkan halaman.
        </div>
    @endif

    <div class="nota mx-auto d-flex gap-2 mt-3 d-print-none">
        <button onclick="window.print()" class="btn btn-dark w-50">Cetak Nota</button>
        <a href="{{ route('admin.registrasi.index') }}" class="btn btn-outline-dark w-50">Registrasi Baru</a>
    </div>
</div>
</body>
</html>
