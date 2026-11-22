@extends('layouts.pelanggan')
@section('judul', 'Galeri Foto')

@section('isi')
<div class="mx-auto" style="max-width: 820px">
    <h4 class="fw-bold mb-1">Galeri Foto</h4>
    <p class="text-muted mb-4">Hasil foto dari setiap sesimu. Galeri bersifat privat: hanya bisa dibuka dari akunmu dengan PIN.</p>

    @forelse ($daftar as $r)
        @php
            $g = $galeri->get($r->id);
            // Tahapan galeri untuk ditampilkan ke pelanggan
            if ($r->status === 'Terkonfirmasi') {
                $tahap = ['bi-calendar-event', 'Menunggu sesi foto', 'Galeri akan tersedia setelah sesi fotomu selesai.', 'bg-light text-dark border'];
            } elseif ($g && $g->bisaDibuka()) {
                $tahap = ['bi-check-circle', 'Siap dilihat', $g->foto_count.' foto · aktif s.d. '.$g->aktif_sampai->translatedFormat('d M Y H:i'), 'bg-success'];
            } elseif ($g && in_array($g->status_pengerjaan, ['Terkirim', 'Dihapus'])) {
                $tahap = ['bi-clock-history', 'Masa aktif berakhir', 'Hubungi studio jika masih membutuhkan fotomu.', 'bg-secondary'];
            } else {
                $tahap = ['bi-hourglass-split', 'Sedang diproses', 'Studio sedang menyiapkan hasil fotomu. Biasanya selesai 1–7 hari kerja.', 'bg-warning text-dark'];
            }
        @endphp
        <div class="card shadow-sm mb-3">
            <div class="card-body d-flex align-items-start align-items-md-center gap-3">
                <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width:44px;height:44px;background:var(--cs-abu)">
                    <i class="bi {{ $tahap[0] }} fs-5"></i>
                </div>
                <div class="flex-grow-1" style="min-width:0">
                    <span class="badge {{ $tahap[3] }} d-md-none mb-1">{{ $tahap[1] }}</span>
                    <div class="fw-semibold">{{ $r->paket->nama_paket ?? '-' }} <span class="text-muted fw-normal small">· {{ $r->kode_reservasi }}</span></div>
                    <div class="small text-muted">{{ $r->tanggal->translatedFormat('l, d F Y') }} · {{ substr($r->jam_mulai, 0, 5) }}–{{ substr($r->jam_selesai, 0, 5) }}</div>
                    <div class="small mt-1">{{ $tahap[2] }}</div>
                </div>
                <span class="badge {{ $tahap[3] }} d-none d-md-inline-block flex-shrink-0">{{ $tahap[1] }}</span>
            </div>

            @if ($g && $g->bisaDibuka())
                @php($pin = $g->pinAsli())
                <div class="border-top px-3 py-2 d-flex align-items-center flex-wrap gap-2 small" style="background:var(--cs-kuning-muda);border-radius:0 0 16px 16px">
                    @if ($pin)
                        <span>PIN galeri:</span>
                        <code class="pin-galeri fs-6 fw-bold text-dark bg-white rounded px-2" data-pin="{{ $pin }}">••••••</code>
                        <button type="button" class="btn btn-sm btn-outline-dark py-0 tombol-lihat-pin" title="Tampilkan PIN"><i class="bi bi-eye"></i></button>
                        <button type="button" class="btn btn-sm btn-outline-dark py-0 tombol-salin-pin" title="Salin PIN"><i class="bi bi-copy"></i></button>
                    @else
                        <span class="text-muted">PIN belum tersedia, hubungi studio.</span>
                    @endif
                    <a href="{{ route('galeri.pin', $g) }}" class="btn btn-sm btn-dark ms-auto"><i class="bi bi-unlock me-1"></i>Buka Galeri</a>
                </div>
            @endif
        </div>
    @empty
        <div class="text-center text-muted py-5">
            <i class="bi bi-images fs-1 d-block mb-2"></i>
            Belum ada galeri. Galeri muncul di sini setelah kamu memesan sesi foto.
            <div class="mt-3"><a href="{{ route('paket.index') }}" class="btn btn-dark">Lihat Paket</a></div>
        </div>
    @endforelse
</div>

<script>
    // Tampilkan / sembunyikan PIN, dan salin PIN
    document.querySelectorAll('.tombol-lihat-pin').forEach(b => b.addEventListener('click', () => {
        const kode = b.parentElement.querySelector('.pin-galeri');
        const tampil = kode.textContent.includes('•');
        kode.textContent = tampil ? kode.dataset.pin : '••••••';
        b.innerHTML = tampil ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
    }));
    document.querySelectorAll('.tombol-salin-pin').forEach(b => b.addEventListener('click', () => {
        const pin = b.parentElement.querySelector('.pin-galeri').dataset.pin;
        navigator.clipboard.writeText(pin).then(() => {
            b.innerHTML = '<i class="bi bi-check2"></i>';
            setTimeout(() => b.innerHTML = '<i class="bi bi-copy"></i>', 1500);
        });
    }));
</script>
@endsection
