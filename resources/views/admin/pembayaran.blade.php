@extends('layouts.admin')
@section('judul', 'Data Pembayaran')

@php
    $warnaStatus = [
        'Berhasil'    => 'bg-success',
        'Menunggu'    => 'bg-warning',
        'Pending'     => 'bg-warning',
        'Gagal'       => 'bg-danger',
        'Kedaluwarsa' => 'bg-secondary',
        'Dibatalkan'  => 'bg-secondary',
    ];
@endphp

@section('isi')
<p class="text-muted mt-n3">Seluruh pembayaran, baik yang dibayar online (Midtrans) maupun langsung di studio.</p>

{{-- ===== Ringkasan ===== --}}
<div class="row g-3 mb-3">
    <div class="col-12 col-md-4">
        <div class="card h-100"><div class="card-body">
            <div class="small text-muted">Total Berhasil · {{ $awal->translatedFormat('F Y') }}</div>
            <div class="fs-4 fw-bold">Rp{{ number_format($ringkasan['total'], 0, ',', '.') }}</div>
            <div class="small text-muted">{{ $ringkasan['jumlah'] }} transaksi</div>
        </div></div>
    </div>
    <div class="col-6 col-md-4">
        <div class="card h-100"><div class="card-body">
            <div class="small text-muted">Bayar Online (Midtrans)</div>
            <div class="fs-4 fw-bold">Rp{{ number_format($ringkasan['online'], 0, ',', '.') }}</div>
        </div></div>
    </div>
    <div class="col-6 col-md-4">
        <div class="card h-100"><div class="card-body">
            <div class="small text-muted">Bayar di Studio</div>
            <div class="fs-4 fw-bold">Rp{{ number_format($ringkasan['kasir'], 0, ',', '.') }}</div>
        </div></div>
    </div>
</div>

{{-- ===== Saringan ===== --}}
<form method="GET" class="row g-2 mb-3">
    <div class="col-md-3">
        <input type="text" name="cari" value="{{ request('cari') }}" class="form-control" placeholder="Kode / nama pelanggan">
    </div>
    <div class="col-md-2">
        <select name="kanal" class="form-select">
            <option value="">Semua cara bayar</option>
            <option value="online" {{ request('kanal') === 'online' ? 'selected' : '' }}>Online</option>
            <option value="kasir" {{ request('kanal') === 'kasir' ? 'selected' : '' }}>Di Studio</option>
        </select>
    </div>
    <div class="col-md-2">
        <select name="status" class="form-select">
            <option value="">Semua status</option>
            @foreach ($daftarStatus as $s)
                <option {{ request('status') === $s ? 'selected' : '' }}>{{ $s }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3">
        <input type="month" name="bulan" value="{{ $bulan }}" class="form-control">
    </div>
    <div class="col-md-2 d-flex gap-1">
        <button class="btn btn-dark w-100">Cari</button>
        <a href="{{ route('admin.pembayaran.index') }}" class="btn btn-outline-dark">Reset</a>
    </div>
</form>

{{-- ===== Tabel ===== --}}
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table tabel-hp align-middle small mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Waktu</th>
                        <th>Kode</th>
                        <th>Pelanggan</th>
                        <th>Paket</th>
                        <th>Bayar Lewat</th>
                        <th>Metode</th>
                        <th class="text-end">Jumlah</th>
                        <th>Status</th>
                        <th>Dicatat Oleh</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($daftar as $b)
                    @php($waktu = $b->dibayar_pada ? \Carbon\Carbon::parse($b->dibayar_pada) : $b->created_at)
                    <tr>
                        <td>{{ $waktu->format('d/m/Y H:i') }}</td>
                        <td class="fw-semibold">{{ $b->reservasi->kode_reservasi ?? '-' }}</td>
                        <td>{{ $b->reservasi->pelanggan->nama ?? '-' }}</td>
                        <td>{{ $b->reservasi->paket->nama_paket ?? '-' }}</td>
                        <td>
                            <span class="badge {{ $b->kanal === 'online' ? 'bg-info' : 'bg-dark' }}">{{ $b->kanal === 'online' ? 'Online' : 'Di Studio' }}</span>
                        </td>
                        <td>{{ $b->metode ?? '-' }}</td>
                        <td class="text-end fw-semibold">Rp{{ number_format($b->jumlah, 0, ',', '.') }}</td>
                        <td><span class="badge {{ $warnaStatus[$b->status] ?? 'bg-secondary' }}">{{ $b->status }}</span></td>
                        <td>{{ $b->kanal === 'kasir' ? ($b->admin->nama ?? '-') : 'Sistem (Midtrans)' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center text-muted">Belum ada pembayaran pada periode ini.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $daftar->links('pagination::bootstrap-5') }}</div>
    </div>
</div>
@endsection