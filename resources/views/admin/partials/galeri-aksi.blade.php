{{-- Tombol aksi galeri (dipakai di tabel laptop dan kartu HP) --}}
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
        <span class="text-muted">Foto sudah dihapus (masa simpan habis). Jika pelanggan meminta lagi, foto dapat diunggah ulang melalui halaman Unggah Hasil Foto.</span>
    @else
        <span class="text-muted">Menunggu fotografer</span>
    @endif
</div>
