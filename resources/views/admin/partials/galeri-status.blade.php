{{-- Badge status galeri (dipakai di tabel laptop dan kartu HP) --}}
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
<span class="badge {{ $warna }}">{{ $status }}</span>
@if ($terkunci)
    <br><span class="badge bg-danger mt-1">Terkunci s.d. {{ $g->terkunci_sampai->format('H:i') }}</span>
@endif
