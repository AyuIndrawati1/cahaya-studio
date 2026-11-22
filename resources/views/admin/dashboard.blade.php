@extends('layouts.admin')
@section('judul', 'Dashboard')

@php
    $warna = [
        'Menunggu Pembayaran' => 'bg-warning',
        'Terkonfirmasi'       => 'bg-primary',
        'Selesai'             => 'bg-success',
    ];
@endphp

@section('isi')
<p class="text-muted mt-n3">Halo, {{ auth()->user()->nama }}. Berikut ringkasan studio hari ini, {{ now()->translatedFormat('l, d F Y') }}.</p>

{{-- ===== Kartu ringkasan ===== --}}
<div class="row g-3 mb-3">
    <div class="col-6 col-md-3">
        <a href="{{ route('admin.reservasi.index') }}" class="text-decoration-none">
            <div class="card shadow-sm h-100"><div class="card-body">
                <div class="small text-muted">Reservasi {{ now()->translatedFormat('F Y') }}</div>
                <div class="fs-3 fw-bold text-dark">{{ $ringkasan['reservasi_bulan'] }}</div>
                <div class="small text-muted">Hari ini: {{ $ringkasan['reservasi_hari_ini'] }} sesi</div>
            </div></div>
        </a>
    </div>
    <div class="col-6 col-md-3">
        <a href="{{ route('admin.reservasi.index', ['tab' => 'menunggu']) }}" class="text-decoration-none">
            <div class="card shadow-sm h-100"><div class="card-body">
                <div class="small text-muted">Menunggu Pembayaran</div>
                <div class="fs-3 fw-bold text-warning">{{ $ringkasan['menunggu_bayar'] }}</div>
            </div></div>
        </a>
    </div>
    <div class="col-6 col-md-3">
        <a href="{{ route('admin.galeri.index') }}" class="text-decoration-none">
            <div class="card shadow-sm h-100"><div class="card-body">
                <div class="small text-muted">Galeri Aktif</div>
                <div class="fs-3 fw-bold text-success">{{ $ringkasan['galeri_aktif'] }}</div>
            </div></div>
        </a>
    </div>
    <div class="col-6 col-md-3">
        <div class="card shadow-sm h-100"><div class="card-body">
            <div class="small text-muted">Pendapatan {{ now()->translatedFormat('F Y') }}</div>
            <div class="fs-4 fw-bold text-dark">Rp{{ number_format($ringkasan['pendapatan_bulan'], 0, ',', '.') }}</div>
        </div></div>
    </div>
</div>

<div class="row g-3">
    {{-- ===== Grafik pendapatan ===== --}}
    <div class="col-lg-7">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <h6 class="fw-semibold mb-3">Pendapatan 6 Bulan Terakhir</h6>
                <div style="height:260px"><canvas id="grafikPendapatan"></canvas></div>
            </div>
        </div>
    </div>

    {{-- ===== Perlu perhatian ===== --}}
    <div class="col-lg-5">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <h6 class="fw-semibold mb-3">Perlu Perhatian</h6>

                @if ($tungguKosong > 0)
                    <a href="{{ route('admin.reservasi.index') }}" class="d-flex justify-content-between align-items-center rounded-3 px-3 py-2 mb-3 text-decoration-none text-dark" style="background:var(--cs-kuning-muda)">
                        <span class="small"><i class="bi bi-people me-1"></i><b>Daftar tunggu:</b> {{ $tungguKosong }} jadwal sudah kosong, kabari pelanggan</span>
                        <i class="bi bi-chevron-right"></i>
                    </a>
                @endif

                <div class="small fw-semibold mb-1">Belum ada fotografer</div>
                @forelse ($tanpaFotografer as $r)
                    <div class="d-flex justify-content-between align-items-center border-bottom py-1 small">
                        <span>{{ $r->kode_reservasi }} · {{ $r->tanggal->format('d/m') }} {{ substr($r->jam_mulai, 0, 5) }}</span>
                        <a href="{{ route('admin.reservasi.index', ['tab' => 'semua', 'cari' => $r->kode_reservasi]) }}" class="btn btn-sm btn-outline-dark py-0">Tugaskan</a>
                    </div>
                @empty
                    <p class="small text-muted">Semua reservasi sudah punya fotografer.</p>
                @endforelse

                <div class="small fw-semibold mt-3 mb-1">Galeri siap dikirim ke akun pelanggan</div>
                @forelse ($galeriSiap as $g)
                    <div class="d-flex justify-content-between align-items-center border-bottom py-1 small">
                        <span>{{ $g->reservasi->kode_reservasi }} · {{ $g->reservasi->pelanggan->nama }}</span>
                        <a href="{{ route('admin.galeri.index') }}" class="btn btn-sm btn-outline-dark py-0">Kirim</a>
                    </div>
                @empty
                    <p class="small text-muted mb-0">Tidak ada galeri yang menunggu dikirim.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>

{{-- ===== Pengingat H-1 & Follow-up ===== --}}
<div class="row g-3 mt-0">
    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <h6 class="fw-semibold mb-1"><i class="bi bi-bell me-1"></i>Pengingat H-1 <span class="text-muted fw-normal small">· foto besok, {{ today()->addDay()->translatedFormat('l, d M') }}</span></h6>
                <p class="small text-muted mb-2">Kirim pengingat lewat WhatsApp agar pelanggan tidak lupa datang.</p>
                @forelse ($besok as $r)
                    <div class="d-flex justify-content-between align-items-center border-bottom py-1 small gap-2">
                        <span><b>{{ substr($r->jam_mulai, 0, 5) }}</b> · {{ $r->pelanggan->nama }} · {{ $r->paket->nama_paket }}</span>
                        @if ($r->linkPengingat)
                            <a href="{{ $r->linkPengingat }}" target="_blank" class="btn btn-sm btn-wa py-0 text-nowrap"><i class="bi bi-whatsapp me-1"></i>Ingatkan</a>
                        @endif
                    </div>
                @empty
                    <p class="small text-muted mb-0">Tidak ada jadwal foto besok.</p>
                @endforelse
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <h6 class="fw-semibold mb-1"><i class="bi bi-arrow-repeat me-1"></i>Follow-up Pembatalan</h6>
                <p class="small text-muted mb-2">Pesanan batal / tidak dibayar (14 hari terakhir). Ajak pelanggan memesan ulang.</p>
                @forelse ($followUp as $r)
                    <div class="d-flex justify-content-between align-items-center border-bottom py-1 small gap-2">
                        <span>{{ $r->kode_reservasi }} · {{ $r->pelanggan->nama }} <span class="badge bg-secondary">{{ $r->status }}</span></span>
                        <span class="d-flex gap-1">
                            @if ($r->linkFollowUp)
                                <a href="{{ $r->linkFollowUp }}" target="_blank" class="btn btn-sm btn-wa py-0"><i class="bi bi-whatsapp"></i></a>
                            @endif
                            <form method="POST" action="{{ route('admin.reservasi.followup', $r) }}">
                                @csrf @method('PATCH')
                                <button class="btn btn-sm btn-outline-dark py-0" title="Tandai sudah dihubungi"><i class="bi bi-check2"></i></button>
                            </form>
                        </span>
                    </div>
                @empty
                    <p class="small text-muted mb-0">Tidak ada pesanan yang perlu di-follow-up.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>

{{-- ===== Jadwal hari ini ===== --}}
<div class="card shadow-sm mt-3">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="fw-semibold mb-0">Jadwal Hari Ini</h6>
            <a href="{{ route('admin.reservasi.index', ['tab' => 'hari-ini']) }}" class="btn btn-sm btn-dark">Check-in &amp; Pelunasan</a>
        </div>
        <table class="table tabel-hp table-sm align-middle small mb-0">
            <thead class="table-light">
                <tr><th>Jam</th><th>Kode</th><th>Pelanggan</th><th>Paket</th><th>Fotografer</th><th>Status</th></tr>
            </thead>
            <tbody>
            @forelse ($jadwalHariIni as $r)
                <tr>
                    <td class="fw-semibold">{{ substr($r->jam_mulai, 0, 5) }}–{{ substr($r->jam_selesai, 0, 5) }}</td>
                    <td>{{ $r->kode_reservasi }}</td>
                    <td>{{ $r->pelanggan->nama }}</td>
                    <td>{{ $r->paket->nama_paket }}</td>
                    <td>{{ $r->fotografer->nama ?? '-' }}</td>
                    <td>
                        <span class="badge {{ $warna[$r->status] ?? 'bg-secondary' }}">{{ $r->status }}</span>
                        @if ($r->checkin_pada && $r->status === 'Terkonfirmasi')
                            <span class="badge bg-dark">Check-in {{ $r->checkin_pada->format('H:i') }}</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted">Tidak ada jadwal hari ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        new Chart(document.getElementById('grafikPendapatan'), {
            type: 'bar',
            data: {
                labels: {!! json_encode($grafikLabel) !!},
                datasets: [{
                    label: 'Pendapatan',
                    data: {!! json_encode($grafikNilai) !!},
                    backgroundColor: '#ffc21a',
                    borderRadius: 4
                }]
            },
            options: {
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: { label: c => 'Rp' + c.raw.toLocaleString('id-ID') } }
                },
                scales: {
                    y: { beginAtZero: true, ticks: { callback: v => 'Rp' + v.toLocaleString('id-ID') } }
                }
            }
        });
    });
</script>
@endsection