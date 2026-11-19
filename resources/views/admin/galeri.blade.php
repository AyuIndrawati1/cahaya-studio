@extends('layouts.admin')
@section('judul', 'Galeri Digital Privat')

@section('isi')
<p class="text-muted mt-n3">Kirim kode reservasi dan PIN kepada pelanggan agar mereka bisa membuka hasil fotonya.</p>

<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered align-middle small mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Kode</th>
                        <th>Pelanggan</th>
                        <th>Fotografer</th>
                        <th>Foto</th>
                        <th>Status</th>
                        <th>Aktif Sampai</th>
                        <th style="width:260px">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($daftar as $g)
                    @php
                        $r = $g->reservasi;
                        if ($g->status_pengerjaan === 'Terkirim') {
                            $status = $g->masihAktif() ? 'Aktif' : 'Kedaluwarsa';
                        } else {
                            $status = $g->status_pengerjaan;
                        }
                        $warna = [
                            'Diproses'     => 'bg-warning text-dark',
                            'Siap Dikirim' => 'bg-info text-dark',
                            'Aktif'        => 'bg-success',
                            'Kedaluwarsa'  => 'bg-secondary',
                            'Dihapus'      => 'bg-dark',
                        ][$status] ?? 'bg-light text-dark';
                        $terkunci = $g->terkunci_sampai && now()->lt($g->terkunci_sampai);
                    @endphp
                    <tr>
                        <td class="fw-semibold">{{ $r->kode_reservasi }}</td>
                        <td>{{ $r->pelanggan->nama }}<br><span class="text-muted">{{ $r->pelanggan->no_wa }}</span></td>
                        <td>{{ $r->fotografer->nama ?? '-' }}</td>
                        <td>{{ $g->foto_count }}</td>
                        <td>
                            <span class="badge {{ $warna }}">{{ $status }}</span>
                            @if ($terkunci)
                                <br><span class="badge bg-danger mt-1">Terkunci s.d. {{ $g->terkunci_sampai->format('H:i') }}</span>
                            @endif
                        </td>
                        <td>{{ $g->aktif_sampai ? $g->aktif_sampai->translatedFormat('d M Y H:i') : '-' }}</td>
                        <td>
                            <div class="d-flex flex-wrap gap-1">
                                <button type="button" class="btn btn-sm btn-outline-dark" data-bs-toggle="modal" data-bs-target="#foto-{{ $g->id }}">Lihat Foto</button>

                                @if ($g->status_pengerjaan === 'Siap Dikirim')
                                    <form method="POST" action="{{ route('admin.galeri.kirim', $g) }}">
                                        @csrf
                                        <button class="btn btn-sm btn-dark">Kirim PIN</button>
                                    </form>
                                @elseif ($g->status_pengerjaan === 'Terkirim')
                                    <form method="POST" action="{{ route('admin.galeri.kirim', $g) }}"
                                          onsubmit="return confirm('Buat PIN baru? PIN lama tidak berlaku lagi.')">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-primary">Kirim Ulang PIN</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.galeri.perpanjang', $g) }}">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-success">Perpanjang 7 Hari</button>
                                    </form>
                                @elseif ($g->status_pengerjaan === 'Dihapus')
                                    <span class="text-muted">Foto sudah dihapus (masa simpan habis)</span>
                                @else
                                    <span class="text-muted">Menunggu fotografer</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted">Belum ada galeri.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Pop up lihat foto per galeri --}}
@foreach ($daftar as $g)
    <div class="modal fade" id="foto-{{ $g->id }}" tabindex="-1">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Foto {{ $g->reservasi->kode_reservasi }} ({{ $g->foto_count }})</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-2">
                        @forelse ($g->foto as $f)
                            <div class="col-6 col-md-3">
                                <img src="{{ route('foto.lihat', $f) }}" class="img-fluid rounded" style="height:150px;width:100%;object-fit:cover" loading="lazy"
                                     data-pratinjau="{{ route('foto.lihat', $f) }}" data-judul="{{ $f->nama_file }}" data-grup="galeri-{{ $g->id }}"
                                     alt="{{ $f->nama_file }}" title="Klik untuk melihat besar">
                            </div>
                        @empty
                            <p class="text-muted">Belum ada foto.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
@endforeach

{{-- Pop up PIN (muncul sekali setelah PIN dibuat) --}}
@if (session('pin_baru'))
    @php
        $p = session('pin_baru');
    @endphp
    <div class="modal fade" id="modalPin" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Akses Galeri {{ $p['kode'] }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center">
                    <p class="mb-1">Pelanggan: <strong>{{ $p['nama'] }}</strong></p>
                    <div class="row my-3">
                        <div class="col">
                            <div class="small text-muted">Kode Reservasi</div>
                            <div class="fs-4 fw-bold">{{ $p['kode'] }}</div>
                        </div>
                        <div class="col">
                            <div class="small text-muted">PIN</div>
                            <div class="fs-4 fw-bold letter-spacing">{{ $p['pin'] }}</div>
                        </div>
                    </div>
                    <p class="small text-muted mb-3">Aktif sampai {{ $p['sampai'] }} WIB</p>
                    <div class="alert alert-warning small mb-0">
                        PIN hanya ditampilkan <strong>sekali ini</strong>. Kirimkan sekarang ke pelanggan.
                    </div>
                </div>
                <div class="modal-footer">
                    <a href="{{ $p['wa'] }}" target="_blank" class="btn btn-success w-100">Kirim via WhatsApp</a>
                </div>
            </div>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            new bootstrap.Modal(document.getElementById('modalPin')).show();
        });
    </script>
@endif

@include('partials.pratinjau')
@endsection