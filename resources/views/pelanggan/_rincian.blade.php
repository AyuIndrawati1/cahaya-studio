{{-- Rincian biaya pesanan (dipakai halaman Pembayaran & Bukti Bayar). Variabel: $r --}}
@php($rp = fn ($n) => 'Rp'.number_format($n, 0, ',', '.'))
<div class="rincian-biaya small">
    @forelse ($r->item as $it)
        <div class="d-flex justify-content-between mb-1"><span>{{ $it->paket->nama_paket ?? '-' }}</span><span>{{ $rp($it->harga) }}</span></div>
    @empty
        <div class="d-flex justify-content-between mb-1"><span>{{ $r->paket->nama_paket }}</span><span>{{ $rp($r->subtotal ?? $r->total_harga) }}</span></div>
    @endforelse

    @foreach ($r->tema as $t)
        <div class="d-flex justify-content-between mb-1 text-muted"><span>Tema: {{ $t->tema->nama ?? '-' }}</span><span>{{ $t->harga > 0 ? $rp($t->harga) : 'Termasuk' }}</span></div>
    @endforeach
    @if ($r->tema->isEmpty() && $r->latar)
        <div class="d-flex justify-content-between mb-1 text-muted"><span>Latar: {{ $r->latar }}</span><span>Termasuk</span></div>
    @endif

    @foreach ($r->addon as $a)
        <div class="d-flex justify-content-between mb-1"><span>{{ $a->addon->nama ?? '-' }} × {{ $a->jumlah }}</span><span>{{ $a->harga > 0 ? $rp($a->harga * $a->jumlah) : 'Gratis' }}</span></div>
    @endforeach

    @if ($r->biaya_orang > 0)
        <div class="d-flex justify-content-between mb-1"><span>Tambahan orang ({{ $r->jumlah_orang }} orang)</span><span>{{ $rp($r->biaya_orang) }}</span></div>
    @endif
    @if ($r->biaya_tambahan > 0)
        <div class="d-flex justify-content-between mb-1"><span>Tambahan waktu</span><span>{{ $rp($r->biaya_tambahan) }}</span></div>
    @endif
    @if ($r->diskon > 0)
        <div class="d-flex justify-content-between mb-1 text-success"><span>Diskon</span><span>−{{ $rp($r->diskon) }}</span></div>
    @endif
</div>
