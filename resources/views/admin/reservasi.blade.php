@extends('layouts.admin')
@section('judul', 'Kelola Reservasi')

@php
    $warna = [
        'Menunggu Pembayaran' => 'bg-warning',
        'Terkonfirmasi'       => 'bg-primary',
        'Selesai'             => 'bg-success',
        'Dibatalkan'          => 'bg-secondary',
        'Kedaluwarsa'         => 'bg-secondary',
        'Tidak Hadir'         => 'bg-danger',
    ];
    $rp = fn ($n) => 'Rp'.number_format($n, 0, ',', '.');
@endphp

@section('isi')
@php $namaStudio = \App\Models\ProfilStudio::ambilProfil()?->nama_studio; @endphp
<style>
    .tab-reservasi { display:flex; gap:6px; flex-wrap:wrap; }
    .tab-reservasi a { display:flex; align-items:center; gap:6px; border:1px solid var(--cs-garis); background:#fff; border-radius:12px; padding:7px 12px; font-size:.86rem; font-weight:500; color:var(--cs-gelap-2); text-decoration:none; }
    .tab-reservasi a:hover { background:var(--cs-abu); }
    .tab-reservasi a.aktif { background:var(--cs-gelap); border-color:var(--cs-gelap); color:#fff; }
    .tab-reservasi .angka { background:var(--cs-abu); color:var(--cs-gelap); border-radius:20px; padding:0 8px; font-size:.75rem; font-weight:600; }
    .tab-reservasi a.aktif .angka { background:var(--cs-kuning); }
    .kotak-tunggu { background:var(--cs-kuning-muda); border:1.5px solid #ffe08a; border-radius:18px; padding:14px 16px; }
    .ikon-tunggu { width:42px; height:42px; border-radius:12px; background:var(--cs-gelap); color:var(--cs-kuning); display:flex; align-items:center; justify-content:center; font-size:1.2rem; }
    .pil-tunggu { background:#fff; border:1px solid var(--cs-garis); border-radius:30px; padding:4px 12px; font-size:.82rem; }
    .pil-tunggu.hijau { background:#e6f6ec; border-color:#bfe3cd; color:#167a41; }
    .aksi .btn { white-space:nowrap; }
</style>

<div class="d-flex justify-content-between align-items-start mt-n3 mb-3 gap-2 flex-wrap">
    <p class="text-muted mb-0">Check-in pelanggan, lunasi sisa pembayaran, tugaskan fotografer, dan pantau status.</p>
    <a href="{{ route('admin.registrasi.index') }}" class="btn btn-dark"><i class="bi bi-person-plus me-1"></i>Registrasi</a>
</div>

@if ($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

{{-- ===== KOTAK DAFTAR TUNGGU (terpisah dari daftar reservasi) ===== --}}
@php
    $nKosong    = $daftarTunggu->filter(fn ($w) => $w->kosong && in_array($w->status, ['Menunggu', 'Dihubungi']))->count();
    $nMenunggu  = $daftarTunggu->where('status', 'Menunggu')->count();
    $nDihubungi = $daftarTunggu->where('status', 'Dihubungi')->count();
@endphp
<div class="kotak-tunggu mb-3">
    <div class="d-flex align-items-center gap-3 flex-wrap">
        <div class="ikon-tunggu"><i class="bi bi-people-fill"></i></div>
        <div class="flex-grow-1">
            <div class="fw-bold">Daftar Tunggu</div>
            <div class="small">Pelanggan yang "antre" karena jam pilihannya penuh. Jika ada yang batal, kabari mereka.</div>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <span class="pil-tunggu {{ $nKosong ? 'hijau' : '' }}"><b>{{ $nKosong }}</b> jadwal kosong</span>
            <span class="pil-tunggu"><b>{{ $nMenunggu }}</b> menunggu</span>
            <span class="pil-tunggu"><b>{{ $nDihubungi }}</b> sudah dikabari</span>
        </div>
        <button class="btn btn-dark btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#isiTunggu" {{ $daftarTunggu->isEmpty() ? 'disabled' : '' }}>
            {{ $daftarTunggu->isEmpty() ? 'Kosong' : 'Lihat daftar' }} <i class="bi bi-chevron-down"></i>
        </button>
    </div>
    <div class="collapse {{ $nKosong ? 'show' : '' }}" id="isiTunggu">
        <div class="bg-white rounded-3 border mt-3 p-2">
            <div class="table-responsive">
                <table class="table tabel-hp align-middle small mb-0">
                    <thead class="table-light">
                        <tr><th>Jadwal diinginkan</th><th>Pelanggan</th><th>Paket</th><th>Ketersediaan</th><th>Status</th><th class="text-end">Aksi</th></tr>
                    </thead>
                    <tbody>
                    @forelse ($daftarTunggu as $w)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $w->tanggal->translatedFormat('D, d M Y') }}</div>
                                <div class="text-muted">{{ $w->jam ? 'Jam '.substr($w->jam, 0, 5) : 'Jam berapa saja' }}</div>
                            </td>
                            <td>{{ $w->pelanggan->nama ?? '-' }}<div class="text-muted">{{ $w->pelanggan->no_wa ?? '' }} · daftar {{ $w->created_at->diffForHumans() }}</div></td>
                            <td>{{ $w->paket->nama_paket ?? '-' }}</td>
                            <td>
                                @if ($w->kosong)
                                    <span class="badge bg-success"><i class="bi bi-check-circle"></i> Jadwal kosong!</span>
                                    <div class="text-muted">{{ implode(', ', $w->kosong) }}</div>
                                @else
                                    <span class="badge bg-secondary">Masih penuh</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ ['Menunggu' => 'bg-warning', 'Dihubungi' => 'bg-info', 'Selesai' => 'bg-success'][$w->status] ?? 'bg-secondary' }}">{{ $w->status }}</span>
                                @if ($w->dihubungi_pada)
                                    <div class="text-muted">{{ $w->dihubungi_pada->format('d/m H:i') }}</div>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="d-flex gap-1 justify-content-end flex-wrap">
                                    @if ($w->linkWa && in_array($w->status, ['Menunggu', 'Dihubungi']))
                                        <a href="{{ $w->linkWa }}" target="_blank" class="btn btn-sm {{ $w->kosong ? 'btn-wa' : 'btn-outline-dark' }}"
                                           onclick="setTimeout(() => document.getElementById('dihubungi-{{ $w->id }}').submit(), 300)"><i class="bi bi-whatsapp me-1"></i>Kabari</a>
                                        <form method="POST" id="dihubungi-{{ $w->id }}" action="{{ route('admin.daftar-tunggu.status', $w) }}" class="d-none">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="status" value="Dihubungi">
                                        </form>
                                    @endif
                                    @if (in_array($w->status, ['Menunggu', 'Dihubungi']))
                                        <form method="POST" action="{{ route('admin.daftar-tunggu.status', $w) }}">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="status" value="Selesai">
                                            <button class="btn btn-sm btn-outline-success" title="Pelanggan sudah memesan"><i class="bi bi-check2"></i></button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.daftar-tunggu.status', $w) }}">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="status" value="Batal">
                                            <button class="btn btn-sm btn-outline-secondary" title="Hapus dari daftar tunggu"><i class="bi bi-x"></i></button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Belum ada pelanggan di daftar tunggu.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- ===== Tab ===== --}}
<div class="tab-reservasi mb-3">
    @foreach ($daftarTab as $kode => [$judul, $ikon])
        <a href="{{ route('admin.reservasi.index', ['tab' => $kode]) }}" class="{{ $tab === $kode ? 'aktif' : '' }}">
            <i class="bi {{ $ikon }}"></i> {{ $judul }} <span class="angka">{{ $jumlah[$kode] }}</span>
        </a>
    @endforeach
</div>

{{-- ===== Pencarian ===== --}}
<form method="GET" class="row g-2 mb-3">
    <input type="hidden" name="tab" value="{{ $tab }}">
    <div class="col-md-5">
        <input type="text" name="cari" value="{{ request('cari') }}" class="form-control" placeholder="Cari kode / nama pelanggan">
    </div>
    <div class="col-md-4">
        <input type="date" name="tanggal" value="{{ request('tanggal') }}" class="form-control">
    </div>
    <div class="col-md-3 d-flex gap-1">
        <button class="btn btn-dark w-100">Cari</button>
        <a href="{{ route('admin.reservasi.index', ['tab' => $tab]) }}" class="btn btn-outline-dark">Reset</a>
    </div>
</form>

<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table tabel-hp align-middle small mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Jadwal</th>
                        <th>Pelanggan</th>
                        <th>Paket</th>
                        <th>Pembayaran</th>
                        <th style="width:200px">Fotografer</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($daftar as $r)
                    @php
                        $dibayar  = (float) $r->pembayaran->where('status', 'Berhasil')->sum('jumlah');
                        $sisa     = max(0, (float) $r->total_harga - $dibayar);
                        $mulai    = \Carbon\Carbon::parse($r->tanggal->toDateString().' '.substr($r->jam_mulai, 0, 5));
                        $telat    = now()->gt($mulai->copy()->addMinutes($toleransi));
                        $fotoSendiri = $r->paket && ! ($r->paket->butuh_fotografer ?? true);

                        // Pengingat jadwal foto lewat WhatsApp (untuk sesi yang belum berlangsung)
                        $linkIngat = null;
                        $noWa = preg_replace('/\D/', '', (string) ($r->pelanggan->no_wa ?? ''));
                        if ($r->status === 'Terkonfirmasi' && ! $r->checkin_pada && ! $r->tanggal->lt(today())) {
                            if ($noWa !== '') {
                                $noWa = str_starts_with($noWa, '0') ? '62'.substr($noWa, 1) : $noWa;
                                $hari = $r->tanggal->isToday() ? 'hari ini' : ($r->tanggal->isTomorrow() ? 'besok' : 'pada');
                                $linkIngat = 'https://wa.me/'.$noWa.'?text='.rawurlencode(
                                    'Halo '.($r->pelanggan->nama ?? '').', mengingatkan jadwal foto kamu di '.($namaStudio ?? 'studio').' '.$hari.' '
                                    .$r->tanggal->translatedFormat('l, d F Y').' pukul '.substr($r->jam_mulai, 0, 5).' WIB '
                                    .'('.($r->paket->nama_paket ?? '').', kode '.$r->kode_reservasi.'). Mohon datang 10 menit lebih awal ya.'
                                    .($sisa > 0 ? ' Sisa pembayaran Rp'.number_format($sisa, 0, ',', '.').' dilunasi di studio.' : '')
                                    .' Sampai jumpa!');
                            }
                        }
                    @endphp
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ substr($r->jam_mulai, 0, 5) }}–{{ substr($r->jam_selesai, 0, 5) }}</div>
                            <div class="text-muted">{{ $r->tanggal->translatedFormat('D, d M Y') }}</div>
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $r->pelanggan->nama }}</div>
                            <div class="text-muted">{{ $r->kode_reservasi }} · {{ $r->sumber === 'online' ? 'Online' : 'Registrasi' }}</div>
                        </td>
                        <td>{{ $r->paket->nama_paket }}<div class="text-muted">{{ $r->jumlah_orang }} orang</div></td>
                        <td>
                            <div>{{ $rp($r->total_harga) }}</div>
                            @if ($dibayar <= 0)
                                <span class="badge bg-secondary">Belum bayar</span>
                            @elseif ($sisa > 0)
                                <span class="badge bg-warning">Sisa {{ $rp($sisa) }}</span>
                            @else
                                <span class="badge bg-success">Lunas</span>
                            @endif
                        </td>
                        <td>
                            @if ($fotoSendiri)
                                <span class="badge bg-info">Foto sendiri</span>
                            @elseif (in_array($r->status, ['Menunggu Pembayaran', 'Terkonfirmasi']))
                                <form method="POST" action="{{ route('admin.reservasi.tugaskan', $r) }}">
                                    @csrf
                                    @method('PATCH')
                                    <select name="fotografer_id" class="form-select form-select-sm" onchange="this.form.submit()">
                                        <option value="">— Pilih —</option>
                                        @foreach ($r->pilihanFotografer as $pf)
                                            <option value="{{ $pf['id'] }}"
                                                {{ $r->fotografer_id == $pf['id'] ? 'selected' : '' }}
                                                {{ ! $pf['bisa'] && $r->fotografer_id != $pf['id'] ? 'disabled' : '' }}>
                                                {{ $pf['nama'] }}{{ $pf['bisa'] ? '' : ' — ' . $pf['alasan'] }}
                                            </option>
                                        @endforeach
                                    </select>
                                </form>
                            @else
                                {{ $r->fotografer->nama ?? '-' }}
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $warna[$r->status] ?? 'bg-secondary' }}">{{ $r->status }}</span>
                            @if ($r->checkin_pada && $r->status === 'Terkonfirmasi')
                                <div><span class="badge bg-dark mt-1"><i class="bi bi-geo-alt"></i> Check-in {{ $r->checkin_pada->format('H:i') }}</span></div>
                            @endif
                        </td>
                        <td class="text-end aksi">
                            <div class="d-flex gap-1 justify-content-end flex-wrap">
                                @if ($r->status === 'Terkonfirmasi' && ! $r->checkin_pada)
                                    <form method="POST" action="{{ route('admin.reservasi.checkin', $r) }}">
                                        @csrf @method('PATCH')
                                        <button class="btn btn-sm btn-dark"><i class="bi bi-box-arrow-in-right me-1"></i>Check-in</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.reservasi.tidak-hadir', $r) }}"
                                          onsubmit="return confirm('Tandai {{ $r->kode_reservasi }} TIDAK HADIR? Jadwal dibuka kembali dan uang dikembalikan {{ \App\Models\Pengaturan::persenPengembalian() }}%.{{ $telat ? '' : ' Catatan: belum lewat toleransi '.$toleransi.' menit.' }}')">
                                        @csrf @method('PATCH')
                                        <button class="btn btn-sm {{ $telat ? 'btn-outline-danger' : 'btn-outline-secondary' }}" title="Tidak hadir">Tidak Hadir</button>
                                    </form>
                                @elseif (in_array($r->status, ['Terkonfirmasi', 'Selesai']) && $sisa > 0)
                                    <button type="button" class="btn btn-sm btn-warning" onclick="bukaLunasi('{{ route('admin.reservasi.lunasi', $r) }}', '{{ $r->kode_reservasi }}', '{{ $rp($sisa) }}')">
                                        <i class="bi bi-cash-coin me-1"></i>Lunasi
                                    </button>
                                @elseif ($r->status === 'Terkonfirmasi')
                                    <form method="POST" action="{{ route('admin.reservasi.status', $r) }}">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="status" value="Selesai">
                                        <button class="btn btn-sm btn-success"><i class="bi bi-check2 me-1"></i>Selesai</button>
                                    </form>
                                @elseif ($r->status === 'Menunggu Pembayaran')
                                    <form method="POST" action="{{ route('admin.reservasi.batalkan', $r) }}" onsubmit="return confirm('Batalkan {{ $r->kode_reservasi }}?')">
                                        @csrf @method('PATCH')
                                        <button class="btn btn-sm btn-outline-danger">Batalkan</button>
                                    </form>
                                @endif
                                @if ($linkIngat)
                                    <a href="{{ $linkIngat }}" target="_blank" class="btn btn-sm btn-outline-success" title="Kirim pengingat jadwal foto lewat WhatsApp">
                                        <i class="bi bi-whatsapp"></i> Ingatkan
                                    </a>
                                @endif
                                <a href="{{ route('admin.reservasi.detail', $r) }}" class="btn btn-sm btn-outline-dark">Detail</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada reservasi di tab ini.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $daftar->links('pagination::bootstrap-5') }}</div>
        <p class="small text-muted mb-0">
            Alur di studio: <b>Check-in</b> → <b>Selesai</b> (jika masih ada sisa pembayaran, klik <b>Lunasi</b>).
            Pelanggan yang terlambat lebih dari {{ $toleransi }} menit tanpa kabar dapat ditandai <b>Tidak Hadir</b> (uang dikembalikan {{ \App\Models\Pengaturan::persenPengembalian() }}%).
            Pesanan yang tidak dibayar sampai batas waktu otomatis menjadi <b>Kedaluwarsa</b>.
        </p>
    </div>
</div>

{{-- ===== Pop up pelunasan ===== --}}
<div class="modal fade" id="modalLunasi" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <form method="POST" class="modal-content" id="formLunasi">
            @csrf
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Pelunasan <span id="lunasiKode"></span></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center">
                <div class="small text-muted">Sisa yang harus dibayar</div>
                <div class="fs-3 fw-bold mb-3" id="lunasiJumlah"></div>
                <div class="btn-group w-100" role="group">
                    @foreach (['Tunai', 'QRIS', 'Transfer'] as $m)
                        <input type="radio" class="btn-check" name="metode" id="lunasi{{ $m }}" value="{{ $m }}" {{ $m === 'Tunai' ? 'checked' : '' }}>
                        <label class="btn btn-outline-dark" for="lunasi{{ $m }}">{{ $m }}</label>
                    @endforeach
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-dark w-100">Catat Pelunasan</button>
            </div>
        </form>
    </div>
</div>

<script>
    function bukaLunasi(url, kode, jumlah) {
        document.getElementById('formLunasi').action = url;
        document.getElementById('lunasiKode').textContent = kode;
        document.getElementById('lunasiJumlah').textContent = jumlah;
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalLunasi')).show();
    }
</script>
@endsection
