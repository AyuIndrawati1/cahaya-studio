@extends('layouts.pelanggan')
@section('judul', 'Paket Layanan')

@section('isi')
@php
    // Promo yang sedang berlaku -> potongan terbaik per paket (untuk harga coret)
    $promoAktif = \App\Models\Promo::berlaku()->get();
    $potonganPaket = fn ($p) => $promoAktif->map(fn ($pr) => ['nama' => $pr->nama, 'label' => $pr->label(), 'pot' => $pr->potongan(collect([$p]))])
        ->filter(fn ($x) => $x['pot'] > 0)->sortByDesc('pot')->first();
@endphp
<div class="text-center mb-4">
    <h2 class="fw-bold">Paket Layanan</h2>
    <p class="text-muted">Pilih paket, pilih jam yang masih kosong, lalu terima hasil foto di galeri pribadimu.</p>
    @foreach ($promoAktif as $pr)
        <div class="d-inline-block alert alert-warning py-1 px-3 small mb-1">
            <i class="bi bi-tag-fill me-1"></i><b>{{ $pr->nama }}</b> diskon {{ $pr->label() }}{{ $pr->kategori ? ' untuk '.$pr->labelKategori() : '' }} · s.d. {{ $pr->selesai->translatedFormat('d M Y') }}
        </div>
    @endforeach
</div>

@foreach ($paket->groupBy('kategori') as $kategori => $daftar)
    <h5 class="fw-bold mt-4 mb-2">{{ $kategori }}</h5>
    <div class="row g-3">
        @foreach ($daftar as $p)
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 shadow-sm">
                    @if ($p->foto_contoh)
                        <img src="{{ asset('storage/'.$p->foto_contoh) }}" class="card-img-top" style="aspect-ratio:3/2;object-fit:cover;object-position:center 30%" alt="{{ $p->nama_paket }}">
                    @endif
                    <div class="card-body d-flex flex-column">
                        <h6 class="fw-bold mb-0">{{ $p->nama_paket }}</h6>
                        <div class="small text-muted mb-2">{{ $p->durasi_menit }} menit foto{{ $p->maks_orang ? ' · maks. '.$p->maks_orang.' orang' : '' }}</div>
                        <ul class="small ps-3">
                            @foreach (preg_split('/\r?\n/', (string) $p->isi_paket) as $baris)
                                @if (trim($baris) !== '') <li>{{ $baris }}</li> @endif
                            @endforeach
                        </ul>
                        @php($promo = $potonganPaket($p))
                        <div class="mt-auto mb-2">
                            @if ($promo)
                                <span class="badge bg-warning mb-1"><i class="bi bi-tag-fill"></i> {{ $promo['nama'] }}</span><br>
                                <span class="small text-muted text-decoration-line-through">Rp{{ number_format($p->harga, 0, ',', '.') }}</span>
                                <span class="fs-5 fw-bold">Rp{{ number_format($p->harga - $promo['pot'], 0, ',', '.') }}</span>
                            @else
                                <span class="fs-5 fw-bold">Rp{{ number_format($p->harga, 0, ',', '.') }}</span>
                            @endif
                        </div>
                        @if (auth()->check() && auth()->user()->isPelanggan())
                            <a href="{{ route('pesan.jadwal', $p) }}" class="btn btn-dark w-100">Pesan</a>
                        @else
                            <a href="{{ route('masuk') }}" class="btn btn-dark w-100">Pesan</a>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endforeach

@if ($paket->isEmpty())
    <p class="text-center text-muted">Belum ada paket layanan.</p>
@endif

<div class="text-center small text-muted mt-4">
    <p class="mb-1"><i class="bi bi-info-circle me-1"></i>File cetak dan edit selesai 1–7 hari kerja. Semua properti & aksesori dapat dipakai tanpa biaya tambahan.</p>
    <p class="mb-0">Paket dapat dilihat tanpa akun. Untuk memesan, silakan masuk atau daftar terlebih dahulu.</p>
</div>
@endsection
