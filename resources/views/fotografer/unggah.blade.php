@extends('layouts.admin')
@section('judul', 'Unggah Hasil Foto')

@php
    $warna = [
        'Diproses'     => 'bg-warning text-dark',
        'Siap Dikirim' => 'bg-info text-dark',
        'Terkirim'     => 'bg-success',
    ];
@endphp

@section('isi')
<p class="text-muted mt-n3">Pilih sesi yang sudah selesai untuk mengunggah hasil fotonya. Sesi berlabel <b>Foto sendiri</b> tidak memakai fotografer, jadi bisa diunggah oleh fotografer mana pun.</p>

{{-- Tampilan laptop: tabel --}}
<div class="card shadow-sm d-none d-md-block">
    <div class="card-body table-responsive">
        <table class="table table-bordered align-middle small mb-0">
            <thead class="table-light">
                <tr>
                    <th>Kode</th><th>Tanggal</th><th>Pelanggan</th><th>Paket</th>
                    <th>Jumlah Foto</th><th>Status Galeri</th><th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($daftar as $r)
                @php
                    $g = $galeri->get($r->id);
                    $statusGaleri = $g->status_pengerjaan ?? 'Belum diunggah';
                @endphp
                <tr>
                    <td class="fw-semibold">{{ $r->kode_reservasi }}</td>
                    <td>{{ $r->tanggal->format('d/m/Y') }}</td>
                    <td>{{ $r->pelanggan->nama }}</td>
                    <td>
                        {{ $r->paket->nama_paket }}
                        @if (is_null($r->fotografer_id))
                            <span class="badge rounded-pill bg-light text-dark border ms-1">Foto sendiri</span>
                        @endif
                    </td>
                    <td>{{ $g->foto_count ?? 0 }}</td>
                    <td><span class="badge {{ $warna[$statusGaleri] ?? 'bg-secondary' }}">{{ $statusGaleri }}</span></td>
                    <td>
                        <a href="{{ route('fotografer.unggah.form', $r) }}" class="btn btn-sm btn-dark">
                            {{ $g && $g->foto_count ? 'Kelola' : 'Unggah' }}
                        </a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted">Belum ada sesi yang selesai.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Tampilan HP: kartu --}}
<div class="d-md-none">
    @forelse ($daftar as $r)
        @php
            $g = $galeri->get($r->id);
            $statusGaleri = $g->status_pengerjaan ?? 'Belum diunggah';
        @endphp
        <div class="card shadow-sm mb-2">
            <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="fw-semibold">{{ $r->kode_reservasi }} · {{ $r->pelanggan->nama }}</div>
                        <div class="small text-muted">
                            {{ $r->tanggal->translatedFormat('d M Y') }} · {{ $r->paket->nama_paket }}
                            @if (is_null($r->fotografer_id))
                                <span class="badge rounded-pill bg-light text-dark border ms-1">Foto sendiri</span>
                            @endif
                        </div>
                    </div>
                    <span class="badge {{ $warna[$statusGaleri] ?? 'bg-secondary' }} flex-shrink-0">{{ $statusGaleri }}</span>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-2">
                    <span class="small text-muted">{{ $g->foto_count ?? 0 }} foto</span>
                    <a href="{{ route('fotografer.unggah.form', $r) }}" class="btn btn-sm btn-dark">
                        {{ $g && $g->foto_count ? 'Kelola' : 'Unggah' }}
                    </a>
                </div>
            </div>
        </div>
    @empty
        <p class="text-center text-muted">Belum ada sesi yang selesai.</p>
    @endforelse
</div>
@endsection
