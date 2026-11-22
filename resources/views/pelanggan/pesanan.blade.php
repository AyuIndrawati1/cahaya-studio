@extends('layouts.pelanggan')
@section('judul', 'Pesanan Saya')

@php
    $warna = [
        'Menunggu Pembayaran' => 'bg-warning',
        'Terkonfirmasi'       => 'bg-primary',
        'Selesai'             => 'bg-success',
        'Dibatalkan'          => 'bg-secondary',
        'Kedaluwarsa'         => 'bg-secondary',
        'Tidak Hadir'         => 'bg-danger',
    ];
@endphp

@section('isi')
<div class="mx-auto" style="max-width: 820px">
    <h4 class="fw-bold mb-1">Pesanan Saya</h4>
    <p class="text-muted mb-4">Pantau status reservasi, pembayaran, dan hasil fotomu di sini.</p>

    {{-- PESANAN AKTIF --}}
    <h6 class="fw-semibold mb-2">Pesanan Aktif</h6>
    @forelse ($aktif as $r)
        @php
            $batas   = $r->batas_bayar ? \Carbon\Carbon::parse($r->batas_bayar) : null;
            $dibayar = (float) $r->pembayaran->where('status', 'Berhasil')->sum('jumlah');
            $sisa    = max(0, (float) $r->total_harga - $dibayar);
        @endphp
        <div class="card shadow-sm mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="fw-bold">{{ $r->kode_reservasi }}</div>
                        <div>{{ $r->paket->nama_paket }}</div>
                        <div class="small text-muted">
                            {{ $r->tanggal->translatedFormat('l, d F Y') }} ·
                            {{ substr($r->jam_mulai, 0, 5) }}–{{ substr($r->jam_selesai, 0, 5) }}
                        </div>
                    </div>
                    <span class="badge {{ $warna[$r->status] ?? 'bg-light text-dark' }}">{{ $r->status }}</span>
                </div>

                <hr class="my-2">

                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <div class="fw-semibold">Total Rp{{ number_format($r->total_harga, 0, ',', '.') }}</div>
                        @if ($dibayar > 0)
                            <div class="small">
                                <span class="text-success">Dibayar Rp{{ number_format($dibayar, 0, ',', '.') }}</span>
                                @if ($sisa > 0)
                                    · <span class="text-muted">sisa Rp{{ number_format($sisa, 0, ',', '.') }} di studio</span>
                                @else
                                    · <span class="text-success">Lunas</span>
                                @endif
                            </div>
                        @endif
                    </div>

                    @if ($r->status === 'Menunggu Pembayaran' && $batas)
                        <div class="text-end">
                            <div class="small text-danger">Bayar sebelum {{ $batas->format('H:i') }} WIB</div>
                            <a href="{{ route('bayar.show', $r) }}" class="btn btn-sm btn-dark mt-1">Bayar Sekarang</a>
                        </div>
                    @elseif ($r->status === 'Terkonfirmasi')
                        <div class="small text-muted text-end">
                            Fotografer: <strong>{{ $r->fotografer->nama ?? (($r->paket->butuh_fotografer ?? true) ? 'Ditentukan studio' : 'Foto sendiri') }}</strong><br>
                            Datang 10 menit sebelum jadwal ya.<br>
                            <span><i class="bi bi-images me-1"></i>Hasil foto nanti ada di menu <a href="{{ route('galeri.index') }}">Galeri Foto</a>.</span>
                            @if ($dibayar > 0)
                                <div><a href="{{ route('bayar.invoice', $r) }}" class="btn btn-sm btn-outline-dark mt-1"><i class="bi bi-receipt me-1"></i>Bukti Bayar</a></div>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @empty
        <div class="alert alert-light border">
            Belum ada pesanan aktif. <a href="{{ route('paket.index') }}">Pesan sekarang</a>
        </div>
    @endforelse

    {{-- DAFTAR TUNGGU --}}
    @if ($tunggu->isNotEmpty())
        <h6 class="fw-semibold mt-4 mb-2">Daftar Tunggu</h6>
        @foreach ($tunggu as $w)
            <div class="card mb-2">
                <div class="card-body py-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <span class="fw-semibold">{{ $w->paket->nama_paket ?? '-' }}</span>
                        <div class="small text-muted">
                            {{ $w->tanggal->translatedFormat('l, d F Y') }} · {{ $w->jam ? 'jam '.substr($w->jam, 0, 5) : 'jam berapa saja' }}
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <span class="badge {{ $w->status === 'Dihubungi' ? 'bg-info' : 'bg-warning' }}">{{ $w->status === 'Dihubungi' ? 'Sudah dikabari studio' : 'Menunggu jadwal kosong' }}</span>
                        <form method="POST" action="{{ route('daftar-tunggu.batal', $w) }}" onsubmit="return confirm('Batalkan daftar tunggu ini?')">
                            @csrf @method('PATCH')
                            <button class="btn btn-sm btn-outline-secondary">Batalkan</button>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
        <p class="small text-muted">Studio akan mengabarimu lewat WhatsApp jika jadwal yang kamu inginkan kosong.</p>
    @endif

    {{-- RIWAYAT --}}
    <h6 class="fw-semibold mt-4 mb-2">Riwayat</h6>
    @forelse ($riwayat as $r)
        @php($g = $galeri->get($r->id))
        <div class="card mb-2">
            <div class="card-body py-2">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <span class="fw-semibold">{{ $r->kode_reservasi }}</span> · {{ $r->paket->nama_paket }}
                        <div class="small text-muted">{{ $r->tanggal->translatedFormat('d F Y') }}</div>
                    </div>
                    <span class="badge {{ $warna[$r->status] ?? 'bg-light text-dark' }} flex-shrink-0">{{ $r->status }}</span>
                </div>
                @if ((float) $r->pengembalian > 0)
                    <div class="small mt-1 text-md-end">
                        Uang kembali Rp{{ number_format($r->pengembalian, 0, ',', '.') }} ·
                        @if ($r->dikembalikan_pada)
                            <span class="text-success">sudah dikembalikan</span>
                        @else
                            <span class="text-muted">sedang diproses admin</span>
                        @endif
                    </div>
                @endif
                @if ($r->status === 'Selesai')
                    <div class="mt-1 d-flex gap-2 align-items-center justify-content-between justify-content-md-end flex-wrap">
                        @if ($g && $g->bisaDibuka())
                            <span class="small text-success"><i class="bi bi-check-circle me-1"></i>Hasil foto siap</span>
                        @elseif ($g && in_array($g->status_pengerjaan, ['Terkirim', 'Dihapus']))
                            <span class="small text-muted">Masa aktif galeri berakhir</span>
                        @else
                            <span class="small text-muted">Hasil foto sedang diproses</span>
                        @endif
                        @if ($r->pembayaran->where('status', 'Berhasil')->isNotEmpty())
                            <a href="{{ route('bayar.invoice', $r) }}" class="btn btn-sm btn-outline-dark py-0" title="Bukti bayar"><i class="bi bi-receipt me-1"></i>Bukti</a>
                        @endif
                    </div>
                @endif
            </div>

            {{-- Galeri Digital Privat: PIN tampil di akun, galeri dibuka dari sini --}}
            @if ($g && $g->bisaDibuka())
                @php($pin = $g->pinAsli())
                <div class="border-top px-3 py-2 d-flex align-items-center flex-wrap gap-2 small" style="background:var(--cs-kuning-muda);border-radius:0 0 16px 16px">
                    <span><i class="bi bi-images me-1"></i><b>Galeri hasil foto</b> · aktif s.d. {{ $g->aktif_sampai->translatedFormat('d M Y H:i') }}</span>
                    <span class="ms-auto d-flex align-items-center gap-2 flex-wrap">
                        @if ($pin)
                            <span>PIN:</span>
                            <code class="pin-galeri fs-6 fw-bold text-dark bg-white rounded px-2" data-pin="{{ $pin }}">••••••</code>
                            <button type="button" class="btn btn-sm btn-outline-dark py-0 tombol-lihat-pin" title="Tampilkan PIN"><i class="bi bi-eye"></i></button>
                            <button type="button" class="btn btn-sm btn-outline-dark py-0 tombol-salin-pin" title="Salin PIN"><i class="bi bi-copy"></i></button>
                        @else
                            <span class="text-muted">PIN belum tersedia, hubungi studio.</span>
                        @endif
                        <a href="{{ route('galeri.pin', $g) }}" class="btn btn-sm btn-dark"><i class="bi bi-unlock me-1"></i>Lihat Hasil Foto</a>
                    </span>
                </div>
            @endif
        </div>
    @empty
        <p class="small text-muted">Belum ada riwayat.</p>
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