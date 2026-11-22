@extends('layouts.admin')
@section('judul', 'Gaji Saya')

@section('isi')
@php $rp = fn ($n) => 'Rp'.number_format((float) $n, 0, ',', '.'); @endphp

<div class="d-flex flex-wrap gap-2 align-items-center mt-n3 mb-3">
    <form method="GET" class="d-flex gap-2 align-items-center">
        <label class="small text-muted">Periode</label>
        <input type="month" name="bulan" value="{{ $bulan }}" class="form-control" style="max-width:200px" onchange="this.form.submit()">
    </form>
    <span class="ms-auto small text-muted">Cara gaji: <b class="text-dark">{{ $label }}</b></span>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-3 col-6">
        <div class="card shadow-sm h-100"><div class="card-body">
            <div class="small text-muted">Sesi selesai</div>
            <div class="fs-4 fw-semibold">{{ $sesi->count() }}</div>
        </div></div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card shadow-sm h-100"><div class="card-body">
            <div class="small text-muted">Total gaji</div>
            <div class="fs-4 fw-semibold">{{ $rp($total) }}</div>
        </div></div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card shadow-sm h-100"><div class="card-body">
            <div class="small text-muted">Sudah dibayar</div>
            <div class="fs-4 fw-semibold text-success">{{ $rp($dibayar) }}</div>
        </div></div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card shadow-sm h-100"><div class="card-body">
            <div class="small text-muted">Belum dibayar</div>
            <div class="fs-4 fw-semibold {{ $belum > 0 ? 'text-danger' : '' }}">{{ $rp($belum) }}</div>
        </div></div>
    </div>
</div>

@if ($skema === 'tidak_digaji')
    <div class="alert alert-light border small py-2">Akun ini diatur <b>tidak digaji</b>. Daftar di bawah hanya catatan sesi yang sudah kamu kerjakan.</div>
@elseif ($skema === 'bulanan')
    <div class="alert alert-light border small py-2">Kamu menerima <b>gaji tetap bulanan</b>, berapa pun jumlah sesinya.</div>
@endif

<div class="card shadow-sm">
    <div class="card-body">
        <h6 class="fw-semibold mb-3">Sesi {{ $awal->translatedFormat('F Y') }}</h6>
        <table class="table tabel-hp table-sm align-middle small mb-0">
            <thead class="table-light">
                <tr><th>Tanggal</th><th>Kode</th><th>Pelanggan</th><th>Paket</th>
                    @if (in_array($skema, ['per_paket', 'persen']))<th>Gaji</th><th>Status</th>@endif
                </tr>
            </thead>
            <tbody>
            @forelse ($sesi as $r)
                <tr>
                    <td>{{ $r->tanggal->format('d/m/Y') }}</td>
                    <td>{{ $r->kode_reservasi }}</td>
                    <td>{{ $r->pelanggan->nama ?? '-' }}</td>
                    <td>{{ $r->paket->nama_paket ?? '-' }}</td>
                    @if (in_array($skema, ['per_paket', 'persen']))
                        <td>{{ $rp($r->gaji) }}</td>
                        <td>
                            @if ((float) $r->gaji <= 0)
                                <span class="text-muted">–</span>
                            @elseif ($r->gaji_dibayar_pada)
                                <span class="badge bg-success">Dibayar {{ $r->gaji_dibayar_pada->format('d/m/Y') }}</span>
                            @else
                                <span class="badge bg-warning text-dark">Belum dibayar</span>
                            @endif
                        </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted">Belum ada sesi selesai pada periode ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
