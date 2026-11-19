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

<div class="card shadow-sm">
    <div class="card-body">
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
@endsection
