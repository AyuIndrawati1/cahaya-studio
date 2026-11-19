@php $rp = fn ($n) => 'Rp'.number_format($n, 0, ',', '.'); @endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Keuangan {{ $dari->format('d-m-Y') }} sd {{ $sampai->format('d-m-Y') }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; color: #222; margin: 24px; }
        .kop { display: flex; align-items: center; gap: 12px; border-bottom: 2px solid #333; padding-bottom: 10px; margin-bottom: 14px; }
        .kop img { width: 54px; height: 54px; border-radius: 50%; object-fit: cover; }
        .kop h2 { margin: 0; font-size: 18px; }
        h3 { font-size: 14px; margin: 18px 0 6px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #999; padding: 5px 7px; }
        th { background: #eee; text-align: left; }
        .kanan { text-align: right; }
        .ringkas td:first-child { width: 45%; }
        .catatan { margin-top: 24px; font-size: 11px; color: #555; }
        @media print { .tombol { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
    <div class="tombol" style="margin-bottom:12px">
        <button onclick="window.print()">Cetak / Simpan PDF</button>
    </div>

    <div class="kop">
        @if ($studio?->logo)
            <img src="{{ asset('storage/'.$studio->logo) }}">
        @endif
        <div>
            <h2>{{ $studio->nama_studio ?? 'Studio Foto' }}</h2>
            <div>{{ $studio->alamat ?? '' }}</div>
            <div>WA: {{ $studio->no_kontak ?? '-' }}</div>
        </div>
    </div>

    <h2 style="text-align:center;margin:0">LAPORAN KEUANGAN</h2>
    <p style="text-align:center;margin:4px 0 0">Periode {{ $dari->translatedFormat('d F Y') }} s.d. {{ $sampai->translatedFormat('d F Y') }}</p>

    <h3>Ringkasan</h3>
    <table class="ringkas">
        <tr><td>Total Pendapatan ({{ $ringkasan['jumlah'] }} transaksi)</td><td class="kanan">{{ $rp($ringkasan['total']) }}</td></tr>
        <tr><td>Pendapatan Online (Midtrans)</td><td class="kanan">{{ $rp($ringkasan['online']) }}</td></tr>
        <tr><td>Pendapatan di Studio</td><td class="kanan">{{ $rp($ringkasan['kasir']) }}</td></tr>
        <tr><td>Uang Dikembalikan (batal / tidak hadir)</td><td class="kanan">− {{ $rp($ringkasan['kembali']) }}</td></tr>
        <tr><td>Gaji Fotografer</td><td class="kanan">− {{ $rp($ringkasan['gaji']) }}</td></tr>
        <tr><th>Pendapatan Bersih</th><th class="kanan">{{ $rp($ringkasan['bersih']) }}</th></tr>
        <tr><td>Reservasi Batal / Tidak Hadir</td><td class="kanan">{{ $ringkasan['batal'] }}</td></tr>
    </table>

    <h3>Paket Terlaris</h3>
    <table>
        <tr><th style="width:40px">No</th><th>Paket</th><th class="kanan" style="width:120px">Jumlah Reservasi</th></tr>
        @forelse ($terlaris as $i => $t)
            <tr><td>{{ $i + 1 }}</td><td>{{ $t->paket->nama_paket ?? '-' }}</td><td class="kanan">{{ $t->jumlah }}</td></tr>
        @empty
            <tr><td colspan="3">Tidak ada data.</td></tr>
        @endforelse
    </table>

    <h3>Daftar Transaksi</h3>
    <table>
        <tr><th>No</th><th>Waktu Bayar</th><th>Kode</th><th>Pelanggan</th><th>Paket</th><th>Bayar Lewat</th><th>Metode</th><th class="kanan">Jumlah</th></tr>
        @forelse ($transaksi as $i => $t)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ \Carbon\Carbon::parse($t->dibayar_pada)->format('d/m/Y H:i') }}</td>
                <td>{{ $t->reservasi->kode_reservasi ?? '-' }}</td>
                <td>{{ $t->reservasi->pelanggan->nama ?? '-' }}</td>
                <td>{{ $t->reservasi->paket->nama_paket ?? '-' }}</td>
                <td>{{ $t->kanal === 'online' ? 'Online' : 'Di Studio' }}</td>
                <td>{{ $t->metode }}</td>
                <td class="kanan">{{ $rp($t->jumlah) }}</td>
            </tr>
        @empty
            <tr><td colspan="8">Tidak ada transaksi.</td></tr>
        @endforelse
        <tr><th colspan="7" class="kanan">Total</th><th class="kanan">{{ $rp($ringkasan['total']) }}</th></tr>
    </table>

    @if ($pengembalian->isNotEmpty())
        <h3>Pengembalian Uang</h3>
        <table>
            <tr><th>No</th><th>Waktu Dikembalikan</th><th>Kode</th><th>Pelanggan</th><th>Status</th><th class="kanan">Jumlah</th></tr>
            @foreach ($pengembalian as $i => $r)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $r->dikembalikan_pada->format('d/m/Y H:i') }}</td>
                    <td>{{ $r->kode_reservasi }}</td>
                    <td>{{ $r->pelanggan->nama ?? '-' }}</td>
                    <td>{{ $r->status }}</td>
                    <td class="kanan">{{ $rp($r->pengembalian) }}</td>
                </tr>
            @endforeach
            <tr><th colspan="5" class="kanan">Total</th><th class="kanan">{{ $rp($ringkasan['kembali']) }}</th></tr>
        </table>
    @endif

    <p class="catatan">Dicetak pada {{ now()->translatedFormat('d F Y H:i') }} WIB oleh {{ auth()->user()->nama }}.</p>

    <script>window.addEventListener('load', () => setTimeout(() => window.print(), 400));</script>
</body>
</html>