@extends('layouts.admin')
@section('judul', 'Jadwal Tugas')

@section('isi')
@php
    $jam = fn ($r) => substr($r->jam_mulai, 0, 5).' – '.substr($r->jam_selesai, 0, 5);
    $namaPaket = fn ($r) => $r->item->isNotEmpty()
        ? $r->item->map(fn ($i) => $i->paket->nama_paket ?? '-')->implode(', ')
        : ($r->paket->nama_paket ?? '-');
    $semuaSesi = $hari->pluck('sesi')->flatten();
@endphp

<style>
    .minggu { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: .5rem; }
    .kolom-hari { background: #fff; border: 1px solid #e9e9ec; border-radius: .6rem; min-height: 300px; display: flex; flex-direction: column; }
    .kolom-hari .kepala { padding: .45rem .55rem; border-bottom: 1px solid #f0f0f2; }
    .kolom-hari .kepala .nm { font-size: .72rem; text-transform: uppercase; letter-spacing: .05em; color: #8a8a90; }
    .kolom-hari .kepala .tg { font-size: 1.05rem; font-weight: 600; line-height: 1.1; }
    .kolom-hari.hari-ini { border-color: var(--cs-kuning); box-shadow: 0 0 0 2px rgba(255,194,26,.35); }
    .kolom-hari.hari-ini .kepala { background: #fff8e1; border-radius: .6rem .6rem 0 0; }
    .kolom-hari .isi { padding: .4rem; display: flex; flex-direction: column; gap: .35rem; flex: 1; }
    .kartu-sesi { text-align: left; width: 100%; border: 1px solid #e9e9ec; border-left: 3px solid var(--cs-gelap); background: #fafafb; border-radius: .45rem; padding: .35rem .45rem; font-size: .76rem; line-height: 1.3; }
    .kartu-sesi:hover { background: #fff8e1; }
    .kartu-sesi.selesai { border-left-color: #198754; opacity: .75; }
    .kartu-sesi.hadir { border-left-color: var(--cs-kuning); }
    .kartu-sesi .wk { font-weight: 600; font-size: .8rem; }
    .kosong { color: #c0c0c5; font-size: .75rem; text-align: center; margin: auto 0; }
    .bulan { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: .35rem; }
    .bulan .nama-hari { font-size: .72rem; text-transform: uppercase; letter-spacing: .05em; color: #8a8a90; padding: 0 .3rem; }
    .sel-hari { background: #fff; border: 1px solid #e9e9ec; border-radius: .5rem; min-height: 88px; padding: .3rem; display: flex; flex-direction: column; gap: .2rem; }
    .sel-hari .tg { font-size: .8rem; font-weight: 600; }
    .sel-hari.luar { background: #f7f7f8; }
    .sel-hari.luar .tg { color: #c0c0c5; }
    .sel-hari.hari-ini { border-color: var(--cs-kuning); box-shadow: 0 0 0 2px rgba(255,194,26,.35); }
    .sel-hari.hari-ini .tg { background: var(--cs-kuning); border-radius: 20px; padding: 0 .45rem; align-self: flex-start; }
    .sesi-kecil { text-align: left; border: none; border-left: 3px solid var(--cs-gelap); background: #f3f3f5; border-radius: .3rem; padding: .1rem .3rem; font-size: .7rem; line-height: 1.3; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; width: 100%; }
    .sesi-kecil:hover { background: #fff8e1; }
    .sesi-kecil.selesai { border-left-color: #198754; opacity: .75; }
    .sesi-kecil.hadir { border-left-color: var(--cs-kuning); }
    .sel-hari .lagi { font-size: .7rem; }
    @media (max-width: 991px) {
        .bulan { gap: .2rem; }
        .sel-hari { min-height: 60px; }
        .sesi-kecil { font-size: .62rem; }
        .minggu { grid-template-columns: 1fr; }
        .kolom-hari { min-height: 0; }
        /* Di HP, hari tanpa sesi dibuat satu baris agar daftar tidak terlalu panjang */
        .kolom-hari.hari-kosong { flex-direction: row; align-items: center; }
        .kolom-hari.hari-kosong .kepala { border-bottom: 0; flex: 0 0 140px; }
        .kolom-hari.hari-kosong .isi { padding: .4rem .6rem; }
        .kolom-hari.hari-kosong .kosong { text-align: right; }
    }
</style>

{{-- Navigasi: pilih tampilan Minggu / Bulan, lalu geser periode --}}
@php
    if ($tampilan === 'bulan') {
        $lalu   = route('fotografer.jadwal', ['tampilan' => 'bulan', 'bulan' => $awalBulan->copy()->subMonth()->format('Y-m')]);
        $depan  = route('fotografer.jadwal', ['tampilan' => 'bulan', 'bulan' => $awalBulan->copy()->addMonth()->format('Y-m')]);
        $label  = $awalBulan->translatedFormat('F Y');
        $kini   = $awalBulan->isSameMonth(today());
        $teksKini = 'Bulan ini';
        $urlKini  = route('fotografer.jadwal', ['tampilan' => 'bulan']);
    } else {
        $lalu   = route('fotografer.jadwal', ['minggu' => $senin->copy()->subWeek()->toDateString()]);
        $depan  = route('fotografer.jadwal', ['minggu' => $senin->copy()->addWeek()->toDateString()]);
        $label  = $senin->translatedFormat('d M').' – '.$minggu->translatedFormat('d M Y');
        $kini   = $senin->isSameDay(today()->startOfWeek());
        $teksKini = 'Minggu ini';
        $urlKini  = route('fotografer.jadwal');
    }
@endphp
<div class="d-flex flex-wrap align-items-center gap-2 mt-n3 mb-3">
    <div class="btn-group btn-group-sm me-2" role="group">
        <a href="{{ route('fotografer.jadwal') }}" class="btn {{ $tampilan === 'minggu' ? 'btn-dark' : 'btn-outline-dark' }}">Minggu</a>
        <a href="{{ route('fotografer.jadwal', ['tampilan' => 'bulan', 'bulan' => $senin->format('Y-m')]) }}" class="btn {{ $tampilan === 'bulan' ? 'btn-dark' : 'btn-outline-dark' }}">Bulan</a>
    </div>
    <a href="{{ $lalu }}" class="btn btn-outline-dark btn-sm"><i class="bi bi-chevron-left"></i></a>
    <div class="fw-semibold px-1">{{ $label }}</div>
    <a href="{{ $depan }}" class="btn btn-outline-dark btn-sm"><i class="bi bi-chevron-right"></i></a>
    @unless ($kini)
        <a href="{{ $urlKini }}" class="btn btn-dark btn-sm">{{ $teksKini }}</a>
    @endunless
    <span class="ms-md-auto small text-muted">
        {{ $tampilan === 'bulan' ? $hari->where('diLuar', false)->sum(fn ($h) => $h['sesi']->count()) : $jumlahSesi }} sesi {{ $tampilan === 'bulan' ? 'bulan' : 'minggu' }} ini
        <span class="ms-2"><i class="bi bi-square-fill" style="color:#212529"></i> Belum datang</span>
        <span class="ms-2"><i class="bi bi-square-fill" style="color:var(--cs-kuning)"></i> Sudah check-in</span>
        <span class="ms-2"><i class="bi bi-square-fill text-success"></i> Selesai</span>
    </span>
</div>

{{-- Sesi terlewat yang belum ditandai selesai --}}
@if ($terlewat->isNotEmpty())
    <div class="alert alert-warning py-2 small d-flex flex-wrap align-items-center gap-2">
        <i class="bi bi-exclamation-triangle"></i>
        <b>{{ $terlewat->count() }} sesi sudah lewat tapi belum ditandai selesai:</b>
        @foreach ($terlewat as $r)
            <form method="POST" action="{{ route('fotografer.jadwal.selesai', $r) }}" class="d-inline"
                  onsubmit="return confirm('Tandai sesi {{ $r->kode_reservasi }} selesai?')">
                @csrf @method('PATCH')
                <button class="btn btn-sm btn-outline-dark py-0">
                    {{ $r->tanggal->format('d/m') }} · {{ $r->pelanggan->nama ?? '-' }} <i class="bi bi-check2"></i>
                </button>
            </form>
        @endforeach
    </div>
@endif

@if ($tampilan === 'bulan')
{{-- Tampilan per bulan --}}
<div class="bulan mb-3">
    @foreach (['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'] as $nm)
        <div class="nama-hari">{{ $nm }}</div>
    @endforeach
    @foreach ($hari as $h)
        <div class="sel-hari {{ $h['diLuar'] ? 'luar' : '' }} {{ $h['tanggal']->isToday() ? 'hari-ini' : '' }}">
            <div class="tg">{{ $h['tanggal']->day }}</div>
            @foreach ($h['sesi']->take(3) as $r)
                <button type="button" class="sesi-kecil {{ $r->status === 'Selesai' ? 'selesai' : ($r->checkin_pada ? 'hadir' : '') }}"
                        data-bs-toggle="modal" data-bs-target="#sesi{{ $r->id }}" title="{{ $namaPaket($r) }} · {{ $r->pelanggan->nama ?? '-' }}">
                    <b>{{ substr($r->jam_mulai, 0, 5) }}</b> {{ $namaPaket($r) }}
                </button>
            @endforeach
            @if ($h['sesi']->count() > 3)
                <a href="{{ route('fotografer.jadwal', ['minggu' => $h['tanggal']->toDateString()]) }}" class="lagi">+{{ $h['sesi']->count() - 3 }} sesi lagi</a>
            @endif
        </div>
    @endforeach
</div>
@else
{{-- Tampilan per minggu --}}
<div class="minggu mb-3">
    @foreach ($hari as $h)
        <div class="kolom-hari {{ $h['tanggal']->isToday() ? 'hari-ini' : '' }} {{ $h['sesi']->isEmpty() ? 'hari-kosong' : '' }}">
            <div class="kepala">
                <div class="nm">{{ $h['tanggal']->translatedFormat('l') }}{{ $h['tanggal']->isToday() ? ' · Hari ini' : '' }}</div>
                <div class="tg">{{ $h['tanggal']->translatedFormat('d M') }}</div>
            </div>
            <div class="isi">
                @forelse ($h['sesi'] as $r)
                    <button type="button" class="kartu-sesi {{ $r->status === 'Selesai' ? 'selesai' : ($r->checkin_pada ? 'hadir' : '') }}"
                            data-bs-toggle="modal" data-bs-target="#sesi{{ $r->id }}">
                        <div class="wk">{{ $jam($r) }}</div>
                        <div class="text-truncate">{{ $namaPaket($r) }}</div>
                        <div class="text-truncate text-muted">{{ $r->pelanggan->nama ?? '-' }} · {{ $r->jumlah_orang }} org</div>
                    </button>
                @empty
                    <div class="kosong">Tidak ada sesi</div>
                @endforelse
            </div>
        </div>
    @endforeach
</div>

@endif

{{-- Riwayat --}}
<div class="card shadow-sm">
    <div class="card-body py-2">
        <div class="d-flex align-items-center mb-2">
            <h6 class="fw-semibold mb-0">Riwayat Sesi Selesai</h6>
            <a href="{{ route('fotografer.unggah.index') }}" class="small ms-auto">Lihat semua di Unggah Hasil Foto</a>
        </div>
        <div class="d-flex flex-wrap gap-2 small">
            @forelse ($riwayat as $r)
                <a href="{{ route('fotografer.unggah.form', $r) }}" class="border rounded px-2 py-1 text-decoration-none text-dark">
                    {{ $r->tanggal->format('d/m') }} · {{ $r->pelanggan->nama ?? '-' }} · {{ $r->paket->nama_paket ?? '-' }}
                </a>
            @empty
                <span class="text-muted">Belum ada sesi selesai.</span>
            @endforelse
        </div>
    </div>
</div>

{{-- Pop up detail tiap sesi --}}
@foreach ($semuaSesi as $r)
    <div class="modal fade" id="sesi{{ $r->id }}" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title mb-0">{{ $r->tanggal->translatedFormat('l, d M Y') }} · {{ $jam($r) }}</h5>
                        <div class="small text-muted">{{ $r->kode_reservasi }}</div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        @if ($r->status === 'Selesai')
                            <span class="badge bg-success">Selesai</span>
                        @elseif ($r->checkin_pada)
                            <span class="badge text-dark" style="background:var(--cs-kuning)">Sudah check-in {{ $r->checkin_pada->format('H.i') }}</span>
                        @else
                            <span class="badge bg-secondary">Pelanggan belum datang</span>
                        @endif
                    </div>
                    <table class="table table-sm small mb-0">
                        <tr><th style="width:120px">Pelanggan</th><td>{{ $r->pelanggan->nama ?? '-' }}
                            @if ($r->pelanggan?->no_wa)<span class="text-muted">· {{ $r->pelanggan->no_wa }}</span>@endif</td></tr>
                        <tr><th>Paket</th><td>{{ $namaPaket($r) }}</td></tr>
                        <tr><th>Jumlah orang</th><td>{{ $r->jumlah_orang }} orang</td></tr>
                        <tr><th>Tema</th><td>{{ $r->tema->map(fn ($t) => $t->tema->nama ?? '-')->implode(', ') ?: '-' }}</td></tr>
                        <tr><th>Add-on</th><td>{{ $r->addon->map(fn ($a) => ($a->addon->nama ?? '-').($a->jumlah > 1 ? ' ×'.$a->jumlah : ''))->implode(', ') ?: '-' }}</td></tr>
                        <tr><th>Catatan</th><td>{{ $r->catatan ?: '-' }}</td></tr>
                    </table>
                </div>
                <div class="modal-footer">
                    @if ($r->status === 'Terkonfirmasi' && ! $r->tanggal->isFuture())
                        <form method="POST" action="{{ route('fotografer.jadwal.selesai', $r) }}"
                              onsubmit="return confirm('Tandai sesi ini selesai?')">
                            @csrf @method('PATCH')
                            <button class="btn btn-dark"><i class="bi bi-check2-circle me-1"></i> Tandai Selesai</button>
                        </form>
                    @elseif ($r->status === 'Selesai')
                        <a href="{{ route('fotografer.unggah.form', $r) }}" class="btn btn-dark"><i class="bi bi-cloud-upload me-1"></i> Unggah Foto</a>
                    @else
                        <span class="small text-muted me-auto">Tombol selesai muncul di hari pemotretan.</span>
                    @endif
                    <button type="button" class="btn btn-outline-dark" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endforeach
@endsection
