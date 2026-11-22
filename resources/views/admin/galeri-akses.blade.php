@extends('layouts.admin')
@section('judul', 'Hasil Foto '.$galeri->reservasi->pelanggan->nama.' – '.$galeri->reservasi->tanggal->translatedFormat('d F Y'))

@section('isi')
<a href="{{ route('admin.galeri.index') }}" class="btn btn-link px-0 mt-n3 mb-2">&larr; Kembali ke Galeri</a>

@if ($akses)
    <div class="row g-3">
        {{-- ===== Info galeri ===== --}}
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-body">
                    <h6 class="fw-semibold mb-3">Galeri Terkirim ke Akun Pelanggan</h6>
                    <div class="d-flex justify-content-between small mb-2"><span class="text-muted">Kode Reservasi</span><b>{{ $akses['kode'] }}</b></div>
                    <div class="d-flex justify-content-between small mb-2"><span class="text-muted">Pelanggan</span><b>{{ $akses['nama'] }}</b></div>
                    <div class="d-flex justify-content-between small mb-2"><span class="text-muted">WhatsApp</span><b>{{ $akses['no_wa'] ?? '-' }}</b></div>
                    <div class="d-flex justify-content-between small mb-3"><span class="text-muted">Aktif sampai</span><b>{{ $akses['sampai'] }} WIB</b></div>

                    <div class="alert alert-light border small mb-0">
                        <i class="bi bi-shield-lock me-1"></i>
                        <b>PIN tidak dikirim lewat WhatsApp.</b> Pelanggan melihat PIN di menu <b>Pesanan Saya</b> setelah login,
                        lalu memasukkannya untuk membuka galeri. Dengan begitu hanya pemilik akun yang bisa membuka hasil foto.
                    </div>
                </div>
            </div>
        </div>

        {{-- ===== Pemberitahuan (opsional) ===== --}}
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-body d-flex flex-column">
                    <h6 class="fw-semibold mb-1">Kabari Pelanggan <span class="text-muted fw-normal small">(opsional)</span></h6>
                    <p class="small text-muted mb-2">Pesan singkat bahwa hasil foto sudah siap, tanpa PIN.</p>
                    <textarea id="salin-teks" class="form-control mb-3 flex-grow-1" rows="7" readonly>{{ $akses['teks'] }}</textarea>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-outline-dark w-50" onclick="salin('salin-teks', this)"><i class="bi bi-copy me-1"></i>Salin Pesan</button>
                        @if ($akses['wa'])
                            <a href="{{ $akses['wa'] }}" target="_blank" class="btn btn-wa w-50"><i class="bi bi-whatsapp me-1"></i>Kirim via WhatsApp</a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@else
    <div class="card">
        <div class="card-body text-center py-5">
            <i class="bi bi-hourglass-split fs-1 text-muted"></i>
            <h6 class="fw-semibold mt-2">Galeri belum dikirim</h6>
            <p class="small text-muted">Galeri dapat dikirim ke akun pelanggan setelah fotografer menandai hasil foto siap.</p>
        </div>
    </div>
@endif

<script>
    function salin(id, tombol) {
        const el = document.getElementById(id);
        el.select();
        navigator.clipboard.writeText(el.value).then(() => {
            const asli = tombol.innerHTML;
            tombol.innerHTML = '<i class="bi bi-check2 me-1"></i>Tersalin';
            tombol.classList.add('btn-success');
            setTimeout(() => { tombol.innerHTML = asli; tombol.classList.remove('btn-success'); }, 1500);
        }).catch(() => document.execCommand('copy'));
    }
</script>
@endsection
