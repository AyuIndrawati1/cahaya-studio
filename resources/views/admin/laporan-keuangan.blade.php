@extends('layouts.admin')
@section('judul', 'Laporan Keuangan')

@php
    $rp = fn ($n) => 'Rp'.number_format($n, 0, ',', '.');
    $q  = ['dari' => $dari->toDateString(), 'sampai' => $sampai->toDateString()];
    $maksTerlaris = max(1, (int) ($terlaris->max('jumlah') ?? 1));
@endphp

@section('isi')
{{-- ===== Periode & tombol ===== --}}
@php
    $bulanLalu = now()->subMonthNoOverflow();
    $pilihan = [
        'bulan-ini'  => [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()],
        'bulan-lalu' => [$bulanLalu->copy()->startOfMonth()->toDateString(), $bulanLalu->copy()->endOfMonth()->toDateString()],
        'tahun-ini'  => [now()->startOfYear()->toDateString(), now()->endOfYear()->toDateString()],
    ];
    $periodeAktif = 'kustom';
    foreach ($pilihan as $kunci => [$a, $b]) {
        if ($dari->toDateString() === $a && $sampai->toDateString() === $b) { $periodeAktif = $kunci; }
    }
@endphp

<div class="card mb-3">
    <div class="card-body py-3">
        <form method="GET" id="formPeriode" class="d-flex flex-wrap align-items-center gap-2">
            <label class="small fw-semibold me-1">Periode</label>
            <select id="pilihPeriode" class="form-select" style="width:auto;min-width:190px">
                <option value="bulan-ini"  {{ $periodeAktif === 'bulan-ini' ? 'selected' : '' }}>Bulan Ini</option>
                <option value="bulan-lalu" {{ $periodeAktif === 'bulan-lalu' ? 'selected' : '' }}>Bulan Lalu</option>
                <option value="tahun-ini"  {{ $periodeAktif === 'tahun-ini' ? 'selected' : '' }}>Tahun Ini</option>
                <option value="kustom"     {{ $periodeAktif === 'kustom' ? 'selected' : '' }}>Pilih Tanggal Sendiri…</option>
            </select>

            {{-- Hanya muncul jika memilih "Pilih Tanggal Sendiri" --}}
            <div id="tanggalKustom" class="align-items-center gap-2 {{ $periodeAktif === 'kustom' ? 'd-flex' : 'd-none' }}">
                <input type="date" name="dari" id="inDari" value="{{ $dari->toDateString() }}" class="form-control" style="width:auto">
                <span class="small text-muted">s.d.</span>
                <input type="date" name="sampai" id="inSampai" value="{{ $sampai->toDateString() }}" class="form-control" style="width:auto">
            </div>

            <div class="ms-auto d-flex gap-2">
                <a href="{{ route('admin.laporan-keuangan.cetak', $q) }}" target="_blank" class="btn btn-outline-dark"><i class="bi bi-printer me-1"></i>Cetak / PDF</a>
                <a href="{{ route('admin.laporan-keuangan.excel', $q) }}" class="btn btn-outline-dark"><i class="bi bi-file-earmark-spreadsheet me-1"></i>Excel</a>
            </div>
        </form>
        <div class="small text-muted mt-2">
            {{ $dari->translatedFormat('d F Y') }} s.d. {{ $sampai->translatedFormat('d F Y') }}
        </div>
    </div>
</div>

<script>
    (function () {
        const pilihan = {
            'bulan-ini':  ['{{ $pilihan['bulan-ini'][0] }}',  '{{ $pilihan['bulan-ini'][1] }}'],
            'bulan-lalu': ['{{ $pilihan['bulan-lalu'][0] }}', '{{ $pilihan['bulan-lalu'][1] }}'],
            'tahun-ini':  ['{{ $pilihan['tahun-ini'][0] }}',  '{{ $pilihan['tahun-ini'][1] }}'],
        };
        const form   = document.getElementById('formPeriode');
        const select = document.getElementById('pilihPeriode');
        const kotak  = document.getElementById('tanggalKustom');
        const inDari = document.getElementById('inDari');
        const inSmp  = document.getElementById('inSampai');

        // Pilih periode cepat -> langsung tampil
        select.addEventListener('change', function () {
            if (this.value === 'kustom') {
                kotak.classList.replace('d-none', 'd-flex');
                inDari.focus();
                return;
            }
            inDari.value = pilihan[this.value][0];
            inSmp.value  = pilihan[this.value][1];
            form.submit();
        });

        // Tanggal sendiri -> langsung tampil saat kedua tanggal terisi
        [inDari, inSmp].forEach(el => el.addEventListener('change', function () {
            if (inDari.value && inSmp.value) form.submit();
        }));
    })();
</script>

{{-- ===== Ringkasan ===== --}}
@php
    $kartu = [
        ['Total Pendapatan', $rp($ringkasan['total']), $ringkasan['jumlah'].' transaksi', ''],
        ['Bayar Online', $rp($ringkasan['online']), 'Midtrans', ''],
        ['Bayar di Studio', $rp($ringkasan['kasir']), 'Tunai / QRIS / transfer', ''],
        ['Uang Dikembalikan', '− '.$rp($ringkasan['kembali']), 'batal / tidak hadir', 'text-danger'],
        ['Gaji Fotografer', '− '.$rp($ringkasan['gaji']), '', 'text-danger'],
        ['Pendapatan Bersih', $rp($ringkasan['bersih']), 'setelah dikurangi', 'utama'],
        ['Batal / Tidak Hadir', $ringkasan['batal'], 'reservasi', ''],
    ];
@endphp
<div class="row row-cols-2 row-cols-md-4 row-cols-xl-7 g-2 mb-3">
    @foreach ($kartu as [$judul, $nilai, $ket, $gaya])
        <div class="col">
            <div class="card h-100" @if ($gaya === 'utama') style="border-left:4px solid var(--cs-kuning)" @endif><div class="card-body p-3">
                <div class="small text-muted">{{ $judul }}</div>
                <div class="fs-6 fw-bold {{ $gaya === 'text-danger' ? 'text-danger' : '' }}">{{ $nilai }}</div>
                @if ($ket)<div class="small text-muted" style="font-size:.72rem">{{ $ket }}</div>@endif
            </div></div>
        </div>
    @endforeach
</div>
<style>
    @media (min-width: 1200px) { .row-cols-xl-7 > * { flex: 0 0 auto; width: 14.2857%; } }
</style>

<div class="row g-3 mb-3">
    {{-- ===== Grafik ===== --}}
    <div class="col-lg-8">
        <div class="card h-100"><div class="card-body">
            <h6 class="fw-semibold mb-3">Pendapatan per Bulan Tahun {{ $tahun }} <span class="small text-muted fw-normal">(setelah pengembalian uang)</span></h6>
            <div style="height:240px"><canvas id="grafikLaporanKeuangan"></canvas></div>
        </div></div>
    </div>

    {{-- ===== Paket terlaris ===== --}}
    <div class="col-lg-4">
        <div class="card h-100"><div class="card-body">
            <h6 class="fw-semibold mb-3">Paket Terlaris</h6>
            @forelse ($terlaris as $t)
                <div class="mb-2">
                    <div class="d-flex justify-content-between small">
                        <span>{{ $t->paket->nama_paket ?? '-' }}</span>
                        <strong>{{ $t->jumlah }}x</strong>
                    </div>
                    <div class="progress" style="height:8px">
                        <div class="progress-bar" style="width: {{ round($t->jumlah / $maksTerlaris * 100) }}%; background:#e9c46a"></div>
                    </div>
                </div>
            @empty
                <p class="small text-muted mb-0">Belum ada reservasi pada periode ini.</p>
            @endforelse
        </div></div>
    </div>
</div>

{{-- ===== Daftar transaksi ===== --}}
<div class="card">
    <div class="card-body">
        <h6 class="fw-semibold mb-3">Daftar Transaksi</h6>
        <div class="table-responsive">
            <table class="table tabel-hp table-sm align-middle small mb-0">
                <thead class="table-light">
                    <tr><th>No</th><th>Waktu Bayar</th><th>Kode</th><th>Pelanggan</th><th>Paket</th><th>Bayar Lewat</th><th>Metode</th><th class="text-end">Jumlah</th></tr>
                </thead>
                <tbody>
                @forelse ($transaksi as $i => $t)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>{{ \Carbon\Carbon::parse($t->dibayar_pada)->format('d/m/Y H:i') }}</td>
                        <td class="fw-semibold">{{ $t->reservasi->kode_reservasi ?? '-' }}</td>
                        <td>{{ $t->reservasi->pelanggan->nama ?? '-' }}</td>
                        <td>{{ $t->reservasi->paket->nama_paket ?? '-' }}</td>
                        <td><span class="badge {{ $t->kanal === 'online' ? 'bg-info' : 'bg-dark' }}">{{ $t->kanal === 'online' ? 'Online' : 'Di Studio' }}</span></td>
                        <td>{{ $t->metode }}</td>
                        <td class="text-end fw-semibold">{{ $rp($t->jumlah) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted">Belum ada transaksi pada periode ini.</td></tr>
                @endforelse
                </tbody>
                @if ($transaksi->isNotEmpty())
                    <tfoot class="table-light fw-semibold">
                        <tr><td colspan="7" class="text-end">Total</td><td class="text-end">{{ $rp($ringkasan['total']) }}</td></tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>

{{-- ===== Pengembalian uang ===== --}}
@if ($pengembalian->isNotEmpty())
<div class="card mt-3">
    <div class="card-body">
        <h6 class="fw-semibold mb-3">Pengembalian Uang <span class="small text-muted fw-normal">(batal / tidak hadir)</span></h6>
        <div class="table-responsive">
            <table class="table tabel-hp table-sm align-middle small mb-0">
                <thead class="table-light">
                    <tr><th>No</th><th>Waktu Dikembalikan</th><th>Kode</th><th>Pelanggan</th><th>Status</th><th class="text-end">Jumlah</th></tr>
                </thead>
                <tbody>
                @foreach ($pengembalian as $i => $r)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>{{ $r->dikembalikan_pada->format('d/m/Y H:i') }}</td>
                        <td class="fw-semibold">{{ $r->kode_reservasi }}</td>
                        <td>{{ $r->pelanggan->nama ?? '-' }}</td>
                        <td>{{ $r->status }}</td>
                        <td class="text-end fw-semibold text-danger">− {{ $rp($r->pengembalian) }}</td>
                    </tr>
                @endforeach
                </tbody>
                <tfoot class="table-light fw-semibold">
                    <tr><td colspan="5" class="text-end">Total</td><td class="text-end text-danger">− {{ $rp($ringkasan['kembali']) }}</td></tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
@endif

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        new Chart(document.getElementById('grafikLaporanKeuangan'), {
            type: 'bar',
            data: {
                labels: {!! json_encode($grafikLabel) !!},
                datasets: [{ label: 'Pendapatan', data: {!! json_encode($grafikNilai) !!}, backgroundColor: '#e9c46a', borderRadius: 6 }]
            },
            options: {
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: { label: c => 'Rp' + c.raw.toLocaleString('id-ID') } }
                },
                scales: { y: { beginAtZero: true, ticks: { callback: v => 'Rp' + v.toLocaleString('id-ID') } } }
            }
        });
    });
</script>
@endsection