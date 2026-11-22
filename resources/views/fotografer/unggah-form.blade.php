@extends('layouts.admin')
@section('judul', 'Unggah Hasil Foto')

@section('isi')
<a href="{{ route('fotografer.unggah.index') }}" class="btn btn-link px-0 mt-n3 mb-2">&larr; Kembali</a>

<div class="card shadow-sm mb-3">
    <div class="card-body d-flex justify-content-between flex-wrap gap-2">
        <div>
            <div class="fw-bold">{{ $reservasi->kode_reservasi }} · {{ $reservasi->paket->nama_paket }}</div>
            <div class="small text-muted">
                {{ $reservasi->pelanggan->nama }} ·
                {{ $reservasi->tanggal->translatedFormat('d F Y') }},
                {{ substr($reservasi->jam_mulai, 0, 5) }}–{{ substr($reservasi->jam_selesai, 0, 5) }}
            </div>
        </div>
        <div class="text-end">
            <div class="small text-muted">Status galeri</div>
            <span class="badge bg-dark">{{ $galeri->status_pengerjaan }}</span>
        </div>
    </div>
</div>

@if ($galeri->status_pengerjaan === 'Dihapus')
    <div class="alert alert-secondary small">
        Foto galeri ini sudah dihapus otomatis karena masa simpannya habis.
        Jika pelanggan meminta fotonya lagi, unggah ulang foto di bawah ini, lalu tandai <b>Siap Dikirim</b>.
    </div>
@endif

{{-- Form unggah --}}
<div class="card shadow-sm mb-3">
    <div class="card-body">
        @if ($errors->any())
            <div class="alert alert-danger small">
                @foreach ($errors->all() as $e) <div>{{ $e }}</div> @endforeach
            </div>
        @endif
        <form method="POST" action="{{ route('fotografer.unggah.simpan', $reservasi) }}" enctype="multipart/form-data"
              class="d-flex gap-2 flex-wrap align-items-center">
            @csrf
            <input type="file" name="foto[]" multiple accept="image/jpeg,image/png" class="form-control" style="max-width:420px" required>
            <button class="btn btn-dark">Unggah</button>
            <span class="small text-muted">JPG/PNG, maks. 10 MB per foto, maks. 20 foto sekali unggah.</span>
        </form>
    </div>
</div>

{{-- Daftar foto --}}
<div class="d-flex justify-content-between align-items-center mb-2">
    <h6 class="fw-semibold mb-0">Foto Terunggah ({{ $galeri->foto->count() }})</h6>
    @if ($galeri->status_pengerjaan === 'Diproses' && $galeri->foto->isNotEmpty())
        <form method="POST" action="{{ route('fotografer.unggah.siap', $reservasi) }}"
              onsubmit="return confirm('Semua foto sudah diunggah? Galeri akan diteruskan ke admin.')">
            @csrf
            <button class="btn btn-success btn-sm">Tandai Siap Dikirim</button>
        </form>
    @endif
</div>

<div class="row g-2">
    @forelse ($galeri->foto as $f)
        <div class="col-6 col-md-3 col-lg-2">
            <div class="card h-100">
                <img src="{{ route('foto.lihat', $f) }}" class="card-img-top" style="height:120px;object-fit:cover" loading="lazy"
                     data-pratinjau="{{ route('foto.lihat', $f) }}" data-judul="{{ $f->nama_file }}" alt="{{ $f->nama_file }}" title="Klik untuk melihat besar">
                <div class="card-body p-2">
                    <div class="small text-truncate" title="{{ $f->nama_file }}">{{ $f->nama_file }}</div>
                    <div class="small text-muted">{{ number_format($f->ukuran / 1024, 1) }} MB</div>
                    <form method="POST" action="{{ route('fotografer.foto.hapus', $f) }}" onsubmit="return confirm('Hapus foto ini?')">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-outline-danger btn-sm w-100 mt-1">Hapus</button>
                    </form>
                </div>
            </div>
        </div>
    @empty
        <p class="small text-muted">Belum ada foto.</p>
    @endforelse
</div>
@if ($galeri->foto->isNotEmpty())
    <p class="small text-muted mt-2 mb-0"><i class="bi bi-zoom-in me-1"></i>Klik foto untuk melihatnya lebih besar.</p>
@endif

@include('partials.pratinjau')
@endsection
