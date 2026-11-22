@extends('layouts.admin')
@section('judul', 'Detail Reservasi ' . $r->kode_reservasi)

@php
    $rp      = fn ($n) => 'Rp'.number_format($n, 0, ',', '.');
    $dibayar = (float) $r->pembayaran->where('status', 'Berhasil')->sum('jumlah');
    $sisa    = max(0, (float) $r->total_harga - $dibayar);
    $aktif   = in_array($r->status, ['Menunggu Pembayaran', 'Terkonfirmasi']);
    $persenKembali = \App\Models\Pengaturan::persenPengembalian();
    $kembaliKira   = round($dibayar * $persenKembali / 100);
    $no      = preg_replace('/\D/', '', (string) $r->pelanggan->no_wa);
    $no      = str_starts_with($no, '0') ? '62'.substr($no, 1) : $no;
@endphp

@section('isi')
<a href="{{ route('admin.reservasi.index') }}" class="btn btn-sm btn-outline-dark mb-3">← Kembali ke daftar</a>

@if ($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<div class="row g-3">
    {{-- ===== Data reservasi ===== --}}
    <div class="col-lg-7">
        <div class="card shadow-sm mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <h6 class="fw-bold mb-0">Data Reservasi</h6>
                    <span class="badge {{ ['Menunggu Pembayaran' => 'bg-warning', 'Terkonfirmasi' => 'bg-primary', 'Selesai' => 'bg-success', 'Tidak Hadir' => 'bg-danger'][$r->status] ?? 'bg-secondary' }}">{{ $r->status }}</span>
                </div>
                <table class="table table-sm small mb-0">
                    <tr><th style="width:36%">Kode</th><td class="fw-semibold">{{ $r->kode_reservasi }} · {{ $r->sumber === 'online' ? 'Online' : 'Registrasi' }}</td></tr>
                    <tr><th>Pelanggan</th><td>{{ $r->pelanggan->nama }} · {{ $r->pelanggan->no_wa }}
                        @if ($no) <a href="https://wa.me/{{ $no }}" target="_blank" class="ms-1"><i class="bi bi-whatsapp"></i></a> @endif
                    </td></tr>
                    <tr><th>Jadwal</th><td>{{ $r->tanggal->translatedFormat('l, d M Y') }} · {{ substr($r->jam_mulai, 0, 5) }}–{{ substr($r->jam_selesai, 0, 5) }} ({{ $r->durasi_menit }} menit)</td></tr>
                    <tr><th>Ruang · Fotografer</th><td>{{ $r->ruang->nama ?? '-' }} · {{ $r->fotografer->nama ?? ($r->paket && ! ($r->paket->butuh_fotografer ?? true) ? 'Foto sendiri' : 'Belum ditugaskan') }}</td></tr>
                    <tr><th>Jumlah orang</th><td>{{ $r->jumlah_orang }}</td></tr>
                    <tr><th>Catatan</th><td>{{ $r->catatan ?? '-' }}</td></tr>
                    <tr><th>Izin portofolio</th><td>{{ $r->izin_publikasi ? 'Diizinkan' : 'Tidak' }}</td></tr>
                    @if ($r->checkin_pada)
                        <tr><th>Check-in</th><td>{{ $r->checkin_pada->format('d/m/Y H:i') }}</td></tr>
                    @endif
                    @if ($r->batas_bayar && $r->status === 'Menunggu Pembayaran')
                        <tr><th>Batas bayar</th><td>{{ $r->batas_bayar->format('d/m/Y H:i') }}</td></tr>
                    @endif
                    @if ($r->alasan_batal)
                        <tr><th>Keterangan batal</th><td>{{ $r->alasan_batal }} ({{ optional($r->dibatalkan_pada)->format('d/m/Y H:i') }})</td></tr>
                    @endif
                </table>
            </div>
        </div>

        <div class="card shadow-sm mb-3">
            <div class="card-body">
                <h6 class="fw-bold mb-2">Rincian Pesanan</h6>
                @include('pelanggan._rincian', ['r' => $r])
                <hr class="my-2">
                <div class="d-flex justify-content-between small"><span>Total</span><b>{{ $rp($r->total_harga) }}</b></div>
                <div class="d-flex justify-content-between small"><span>Sudah dibayar</span><b class="text-success">{{ $rp($dibayar) }}</b></div>
                <div class="d-flex justify-content-between"><span>Sisa</span><b class="fs-5">{{ $sisa > 0 ? $rp($sisa) : 'Lunas' }}</b></div>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="fw-bold mb-0">Riwayat Pembayaran</h6>
                    @if ($r->sumber === 'kasir')
                        <a href="{{ route('admin.registrasi.nota', $r) }}" class="btn btn-sm btn-outline-dark">Lihat Nota</a>
                    @endif
                </div>
                <table class="table tabel-hp table-sm small mb-0">
                    <thead class="table-light">
                        <tr><th>Waktu</th><th>Kanal</th><th>Metode</th><th>Jumlah</th><th>Status</th><th>Dicatat</th></tr>
                    </thead>
                    <tbody>
                    @forelse ($r->pembayaran as $b)
                        <tr>
                            <td>{{ optional($b->dibayar_pada ?? $b->created_at)->format('d/m/Y H:i') }}</td>
                            <td>{{ $b->kanal === 'online' ? 'Online' : 'Di studio' }}</td>
                            <td>{{ $b->metode ?? '-' }}</td>
                            <td>{{ $rp($b->jumlah) }}</td>
                            <td>{{ $b->status }}</td>
                            <td>{{ $b->admin->nama ?? 'Otomatis (Midtrans)' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted">Belum ada pembayaran.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- ===== Tindakan ===== --}}
    <div class="col-lg-5">
        <div class="card shadow-sm mb-3">
            <div class="card-body">
                <h6 class="fw-bold mb-3">Tindakan</h6>
                <div class="d-grid gap-2">
                    @if ($r->status === 'Terkonfirmasi' && ! $r->checkin_pada)
                        <form method="POST" action="{{ route('admin.reservasi.checkin', $r) }}" class="d-grid">
                            @csrf @method('PATCH')
                            <button class="btn btn-dark"><i class="bi bi-box-arrow-in-right me-1"></i>Check-in (pelanggan datang)</button>
                        </form>
                    @endif

                    @if (in_array($r->status, ['Terkonfirmasi', 'Selesai']) && $sisa > 0)
                        <form method="POST" action="{{ route('admin.reservasi.lunasi', $r) }}" class="border rounded-3 p-2">
                            @csrf
                            @if ($r->status === 'Selesai')
                                <div class="small text-danger mb-1"><i class="bi bi-exclamation-circle me-1"></i>Sesi sudah selesai tapi pembayaran belum lunas.</div>
                            @endif
                            <div class="small mb-2">Lunasi sisa <b>{{ $rp($sisa) }}</b></div>
                            <div class="btn-group w-100 mb-2" role="group">
                                @foreach (['Tunai', 'QRIS', 'Transfer'] as $m)
                                    <input type="radio" class="btn-check" name="metode" id="m{{ $m }}" value="{{ $m }}" {{ $m === 'Tunai' ? 'checked' : '' }}>
                                    <label class="btn btn-outline-dark btn-sm" for="m{{ $m }}">{{ $m }}</label>
                                @endforeach
                            </div>
                            <button class="btn btn-warning w-100"><i class="bi bi-cash-coin me-1"></i>Catat Pelunasan</button>
                        </form>
                    @endif

                    @if ($r->status === 'Terkonfirmasi' && $sisa <= 0)
                        <form method="POST" action="{{ route('admin.reservasi.status', $r) }}" class="d-grid">
                            @csrf @method('PATCH')
                            <input type="hidden" name="status" value="Selesai">
                            <button class="btn btn-success"><i class="bi bi-check2 me-1"></i>Tandai Selesai</button>
                        </form>
                    @endif

                    @if ($r->status === 'Terkonfirmasi' && ! $r->checkin_pada)
                        <form method="POST" action="{{ route('admin.reservasi.tidak-hadir', $r) }}" class="d-grid" onsubmit="return confirm('Tandai TIDAK HADIR? Jadwal dibuka kembali{{ $kembaliKira > 0 ? ' dan uang Rp'.number_format($kembaliKira, 0, ',', '.').' ('.$persenKembali.'%) perlu dikembalikan' : '' }}.')">
                            @csrf @method('PATCH')
                            <button class="btn btn-outline-danger">Tidak Hadir</button>
                        </form>
                    @endif

                    @if ($aktif)
                        <form method="POST" action="{{ route('admin.reservasi.batalkan', $r) }}" onsubmit="return confirm('Batalkan reservasi ini?{{ $kembaliKira > 0 ? ' Uang Rp'.number_format($kembaliKira, 0, ',', '.').' ('.$persenKembali.'%) perlu dikembalikan ke pelanggan.' : '' }}')">
                            @csrf @method('PATCH')
                            <div class="input-group">
                                <input type="text" name="alasan_batal" class="form-control form-control-sm" placeholder="Alasan batal (opsional)">
                                <button class="btn btn-outline-danger btn-sm">Batalkan</button>
                            </div>
                        </form>
                    @endif

                    {{-- Pengembalian uang (batal / tidak hadir) --}}
                    @if ((float) $r->pengembalian > 0)
                        <div class="border rounded-3 p-2 {{ $r->dikembalikan_pada ? '' : 'border-warning' }}">
                            <div class="small mb-1">Uang kembali ke pelanggan: <b>{{ $rp($r->pengembalian) }}</b></div>
                            @if ($r->dikembalikan_pada)
                                <span class="badge bg-success"><i class="bi bi-check2 me-1"></i>Sudah dikembalikan {{ $r->dikembalikan_pada->format('d/m/Y H:i') }}</span>
                            @else
                                <form method="POST" action="{{ route('admin.reservasi.kembalikan', $r) }}" class="d-grid"
                                      onsubmit="return confirm('Uang {{ $rp($r->pengembalian) }} sudah diberikan ke pelanggan?')">
                                    @csrf @method('PATCH')
                                    <button class="btn btn-warning btn-sm"><i class="bi bi-arrow-return-left me-1"></i>Tandai Sudah Dikembalikan</button>
                                </form>
                            @endif
                        </div>
                    @endif

                    @if (! $aktif && $r->status !== 'Selesai')
                        <p class="small text-muted mb-0">Reservasi ini sudah {{ strtolower($r->status) }}. Pelanggan bisa diajak memesan ulang lewat WhatsApp.</p>
                    @endif
                </div>

                <details class="mt-3">
                    <summary class="small text-muted">Ubah status manual</summary>
                    <form method="POST" action="{{ route('admin.reservasi.status', $r) }}" class="d-flex gap-2 mt-2">
                        @csrf @method('PATCH')
                        <select name="status" class="form-select form-select-sm">
                            @foreach ($status as $s)
                                <option {{ $r->status === $s ? 'selected' : '' }}>{{ $s }}</option>
                            @endforeach
                        </select>
                        <button class="btn btn-sm btn-outline-dark">Simpan</button>
                    </form>
                </details>
            </div>
        </div>

        {{-- ===== Ganti paket (cara studio menambah waktu sesi) ===== --}}
        @if ($r->status === 'Terkonfirmasi')
            <div class="card shadow-sm mb-3">
                <div class="card-body">
                    <h6 class="fw-bold mb-1">Ganti Paket <span class="text-muted fw-normal small">(tambah waktu)</span></h6>
                    <p class="small text-muted mb-2">
                        Jika pelanggan ingin waktu lebih lama, ganti ke paket yang durasinya lebih panjang.
                        Hanya bisa jika sesudah jadwal ini tidak ada antrean. Kekurangan bayar dilunasi lewat <b>Catat Pelunasan</b>.
                    </p>
                    @if ($pilihanPaket->isEmpty())
                        <p class="small text-muted mb-0">Tidak ada paket yang waktunya lebih lama dari {{ $r->paket->nama_paket ?? 'paket ini' }}.</p>
                    @else
                        <form method="POST" action="{{ route('admin.reservasi.ganti-paket', $r) }}"
                              onsubmit="return confirm('Ganti paket reservasi ini?')">
                            @csrf @method('PATCH')
                            <select name="paket_id" class="form-select mb-2" required>
                                <option value="">Pilih paket pengganti</option>
                                @foreach ($pilihanPaket as $pp)
                                    <option value="{{ $pp['paket']->id }}" @disabled($pp['alasan'])>
                                        {{ $pp['paket']->nama_paket }} · {{ $pp['paket']->durasi_menit }} mnt · +{{ $rp(max(0, $pp['selisih'])) }}{{ $pp['alasan'] ? ' — '.$pp['alasan'] : '' }}
                                    </option>
                                @endforeach
                            </select>
                            <button class="btn btn-outline-dark w-100"><i class="bi bi-arrow-left-right me-1"></i>Ganti Paket</button>
                        </form>
                    @endif
                </div>
            </div>
        @endif

        {{-- ===== Jadwal ulang (reschedule) ===== --}}
        <div class="card shadow-sm">
            <div class="card-body">
                <h6 class="fw-bold mb-1">Reschedule</h6>
                @if (! $aktif)
                    <p class="text-muted small mb-0">Reservasi berstatus {{ $r->status }} tidak bisa dijadwal ulang.</p>
                @else
                    <p class="small text-muted">Pindah ke jam lain yang masih kosong (pembayaran tetap berlaku).</p>
                    <form method="POST" action="{{ route('admin.reservasi.jadwal-ulang', $r) }}">
                        @csrf
                        @method('PUT')
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Tanggal baru</label>
                            <input type="date" name="tanggal" id="tanggal" value="{{ old('tanggal', $r->tanggal->toDateString()) }}" min="{{ today()->toDateString() }}" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Jam mulai baru <span class="text-muted fw-normal">(hanya jam kosong)</span></label>
                            <select name="jam_mulai" id="jam_mulai" class="form-select"></select>
                        </div>
                        <button class="btn btn-dark w-100">Simpan Jadwal Baru</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>

@if ($aktif)
    @php($jamAwal = old('jam_mulai', substr($r->jam_mulai, 0, 5)))
    <script>
        const urlSlot = {!! json_encode(route('slot')) !!};
        const paketId = {!! json_encode($r->paket_id) !!};
        const durasi  = {!! json_encode((int) $r->durasi_menit) !!};
        const abaikan = {!! json_encode($r->id) !!};
        const jamLama = {!! json_encode($jamAwal) !!};
        const elTgl   = document.getElementById('tanggal');
        const elJam   = document.getElementById('jam_mulai');

        async function muatSlot() {
            elJam.innerHTML = '<option value="">Memuat jam kosong...</option>';
            const res  = await fetch(`${urlSlot}?paket_id=${paketId}&durasi=${durasi}&tanggal=${elTgl.value}&abaikan=${abaikan}`, { headers: { 'Accept': 'application/json' } });
            const data = await res.json();
            const kosong = (data.semua ?? []).filter(s => s.status === 'kosong').map(s => s.jam);
            const daftar = kosong.length ? kosong : (data.slot ?? []).map(s => typeof s === 'string' ? s : s.jam);
            if (!daftar.includes(jamLama) && elTgl.value === {!! json_encode($r->tanggal->toDateString()) !!}) daftar.unshift(jamLama);
            elJam.innerHTML = daftar.length
                ? daftar.map(j => `<option value="${j}" ${j === jamLama ? 'selected' : ''}>${j}</option>`).join('')
                : `<option value="">${data.pesan ?? 'Tidak ada jam kosong'}</option>`;
        }

        elTgl.addEventListener('change', muatSlot);
        muatSlot();
    </script>
@endif
@endsection
