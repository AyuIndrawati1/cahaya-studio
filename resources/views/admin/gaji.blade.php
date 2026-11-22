@extends('layouts.admin')
@section('judul', 'Gaji Fotografer')

@section('isi')
@php $rp = fn ($n) => 'Rp'.number_format((float) $n, 0, ',', '.'); @endphp

@if (! $fiturAktif)
    {{-- ===== Fitur gaji sedang nonaktif ===== --}}
    <div class="card shadow-sm" style="max-width:620px">
        <div class="card-body p-4">
            <div class="d-flex align-items-center gap-2 mb-2">
                <i class="bi bi-toggle-off fs-3 text-muted"></i>
                <h6 class="fw-semibold mb-0">Fitur gaji fotografer sedang nonaktif</h6>
            </div>
            <p class="small text-muted mb-3">
                Cocok untuk studio yang pemotretannya dilakukan sendiri oleh pemilik.
                Selama nonaktif, menu <b>Gaji Saya</b> di akun fotografer disembunyikan.
                Jadwal tugas dan unggah foto tetap berjalan seperti biasa.
            </p>
            <form method="POST" action="{{ route('admin.gaji.fitur') }}">
                @csrf @method('PATCH')
                <input type="hidden" name="aktif" value="1">
                <button class="btn btn-dark"><i class="bi bi-toggle-on me-1"></i> Aktifkan Fitur Gaji</button>
            </form>
        </div>
    </div>
@else

<div class="d-flex flex-wrap gap-2 align-items-center mt-n3 mb-3">
    <form method="GET" class="d-flex gap-2 align-items-center">
        <label class="small text-muted">Periode</label>
        <input type="month" name="bulan" value="{{ $bulan }}" class="form-control" style="max-width:200px" onchange="this.form.submit()">
    </form>
    <div class="ms-auto d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-dark" data-bs-toggle="modal" data-bs-target="#modalSkema">
            <i class="bi bi-person-gear me-1"></i> Atur Cara Gaji
        </button>
        <button type="button" class="btn btn-outline-dark" data-bs-toggle="modal" data-bs-target="#modalTarif">
            <i class="bi bi-gear me-1"></i> Gaji per Paket
        </button>
        <form method="POST" action="{{ route('admin.gaji.fitur') }}"
              onsubmit="return confirm('Nonaktifkan fitur gaji? Menu Gaji Saya di akun fotografer akan disembunyikan. Data gaji tidak dihapus.')">
            @csrf @method('PATCH')
            <input type="hidden" name="aktif" value="0">
            <button class="btn btn-outline-secondary" title="Nonaktifkan fitur gaji"><i class="bi bi-toggle-on"></i> Nonaktifkan</button>
        </form>
    </div>
</div>

<div class="card shadow-sm mb-3">
    <div class="card-body">
        <h6 class="fw-semibold mb-3">Rekap {{ $awal->translatedFormat('F Y') }}</h6>
        <table class="table tabel-hp table-bordered align-middle small mb-0">
            <thead class="table-light">
                <tr>
                    <th>Fotografer</th>
                    <th>Cara Gaji</th>
                    <th>Jumlah Sesi</th>
                    <th>Total Gaji</th>
                    <th>Sudah Dibayar</th>
                    <th>Belum Dibayar</th>
                    <th style="width:150px">Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($rekap as $x)
                <tr class="{{ $x['skema'] === 'tidak_digaji' ? 'text-muted' : '' }}">
                    <td class="fw-semibold">{{ $x['nama'] }}</td>
                    <td>{{ $x['label'] }}</td>
                    <td>{{ $x['sesi'] }}</td>
                    <td>{{ $rp($x['total']) }}</td>
                    <td>{{ $rp($x['dibayar']) }}</td>
                    <td class="{{ $x['belum'] > 0 ? 'text-danger fw-semibold' : '' }}">{{ $rp($x['belum']) }}</td>
                    <td>
                        @if ($x['skema'] === 'tidak_digaji')
                            <span class="badge bg-light text-muted border">Tidak digaji</span>
                        @elseif ($x['belum'] > 0)
                            <form method="POST" action="{{ route('admin.gaji.bayar') }}"
                                  onsubmit="return confirm('Tandai gaji {{ $x['nama'] }} bulan ini sudah dibayar?')">
                                @csrf
                                <input type="hidden" name="fotografer_id" value="{{ $x['id'] }}">
                                <input type="hidden" name="bulan" value="{{ $bulan }}">
                                <button class="btn btn-sm btn-success">Tandai Dibayar</button>
                            </form>
                        @elseif ($x['total'] > 0)
                            <span class="badge bg-success">Lunas</span>
                        @else
                            <span class="text-muted">–</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted">Belum ada fotografer.</td></tr>
            @endforelse
            </tbody>
            @if ($rekap->isNotEmpty())
                <tfoot class="table-light fw-semibold">
                    <tr>
                        <td colspan="2">Total</td>
                        <td>{{ $rekap->sum('sesi') }}</td>
                        <td>{{ $rp($rekap->sum('total')) }}</td>
                        <td>{{ $rp($rekap->sum('dibayar')) }}</td>
                        <td>{{ $rp($rekap->sum('belum')) }}</td>
                        <td></td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <h6 class="fw-semibold mb-3">Rincian Sesi</h6>
        <table class="table tabel-hp table-sm align-middle small mb-0">
            <thead class="table-light">
                <tr><th>Tanggal</th><th>Kode</th><th>Fotografer</th><th>Paket</th><th>Gaji</th><th>Status</th></tr>
            </thead>
            <tbody>
            @forelse ($detail as $r)
                @php $skemaR = $r->fotografer?->skemaGaji(); @endphp
                <tr>
                    <td>{{ $r->tanggal->format('d/m/Y') }}</td>
                    <td>{{ $r->kode_reservasi }}</td>
                    <td>{{ $r->fotografer->nama ?? '-' }}</td>
                    <td>{{ $r->paket->nama_paket ?? '-' }}</td>
                    @if ($skemaR === 'bulanan')
                        <td colspan="2" class="text-muted">Termasuk gaji tetap bulanan</td>
                    @elseif ($skemaR === 'tidak_digaji' || (float) $r->gaji <= 0)
                        <td class="text-muted">–</td><td class="text-muted">Tidak digaji</td>
                    @else
                        <td>{{ $rp($r->gaji) }}</td>
                        <td>
                            @if ($r->gaji_dibayar_pada)
                                <span class="badge bg-success">Dibayar {{ $r->gaji_dibayar_pada->format('d/m/Y') }}</span>
                            @else
                                <span class="badge bg-warning text-dark">Belum dibayar</span>
                            @endif
                        </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted">Belum ada sesi selesai pada periode ini.</td></tr>
            @endforelse
            </tbody>
        </table>
        <p class="small text-muted mt-2 mb-0">Gaji per sesi dihitung otomatis saat sesi berstatus Selesai, sesuai cara gaji masing-masing fotografer.</p>
    </div>
</div>

{{-- ===== Pop up atur cara gaji per fotografer ===== --}}
<div class="modal fade" id="modalSkema" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form method="POST" action="{{ route('admin.gaji.skema') }}">
                @csrf @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title">Atur Cara Gaji Fotografer</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" style="max-height:65vh; overflow-y:auto;">
                    <div class="small text-muted mb-3">
                        <b>Tidak digaji</b>: misalnya pemilik studio yang memotret sendiri.
                        <b>Per sesi menurut paket</b>: nominal per paket diatur di tombol "Gaji per Paket".
                        <b>Persentase</b>: persen dari harga paket tiap sesi.
                        <b>Bulanan</b>: jumlah tetap tiap bulan, berapa pun sesinya.
                    </div>
                    @if ($errors->any() && old('skema'))
                        <div class="alert alert-danger small py-2">{{ $errors->first() }}</div>
                    @endif
                    <table class="table tabel-hp table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr><th>Fotografer</th><th style="width:250px">Cara gaji</th><th style="width:210px">Angka</th></tr>
                        </thead>
                        <tbody>
                        @forelse ($daftarFotografer as $f)
                            @php $pilih = old('skema.'.$f->id, $f->skemaGaji()); @endphp
                            <tr class="baris-skema {{ $f->aktif ? '' : 'text-muted' }}">
                                <td>{{ $f->nama }} @unless ($f->aktif)<span class="badge bg-secondary">Nonaktif</span>@endunless</td>
                                <td>
                                    <select name="skema[{{ $f->id }}]" class="form-select form-select-sm pilih-skema">
                                        @foreach (\App\Models\User::SKEMA_GAJI as $kunci => $nama)
                                            <option value="{{ $kunci }}" @selected($pilih === $kunci)>{{ $nama }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td>
                                    <div class="input-group input-group-sm kolom-nilai">
                                        <span class="input-group-text awalan">Rp</span>
                                        <input type="number" step="any" min="0" name="nilai[{{ $f->id }}]" class="form-control"
                                               value="{{ old('nilai.'.$f->id, (float) $f->nilai_gaji ?: '') }}">
                                        <span class="input-group-text akhiran">/ bulan</span>
                                    </div>
                                    <span class="small text-muted ket-nilai"></span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted">Belum ada akun fotografer.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-dark" data-bs-dismiss="modal">Batal</button>
                    <button class="btn btn-dark">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ===== Pop up atur gaji per paket ===== --}}
<div class="modal fade" id="modalTarif" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('admin.gaji.tarif') }}">
                @csrf @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title">Gaji per Sesi Menurut Paket</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" style="max-height:65vh; overflow-y:auto;">
                    <p class="small text-muted">Dipakai untuk fotografer dengan cara gaji <b>Per sesi menurut paket</b>. Paket tanpa fotografer (misalnya Self Studio) cukup diisi 0.</p>
                    @if ($errors->any() && old('gaji'))
                        <div class="alert alert-danger small py-2">{{ $errors->first() }}</div>
                    @endif
                    <table class="table tabel-hp table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr><th>Paket</th><th>Harga</th><th style="width:150px">Gaji (Rp)</th></tr>
                        </thead>
                        <tbody>
                        @foreach ($daftarPaket as $p)
                            <tr class="{{ $p->aktif ? '' : 'text-muted' }}">
                                <td>{{ $p->nama_paket }} @unless ($p->aktif)<span class="badge bg-secondary">Nonaktif</span>@endunless</td>
                                <td>{{ $rp($p->harga) }}</td>
                                <td>
                                    <input type="number" name="gaji[{{ $p->id }}]" min="0"
                                           value="{{ old('gaji.'.$p->id, (int) $p->gaji_fotografer) }}" class="form-control form-control-sm">
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-dark" data-bs-dismiss="modal">Batal</button>
                    <button class="btn btn-dark">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    // Kolom angka menyesuaikan cara gaji yang dipilih
    document.querySelectorAll('.baris-skema').forEach(function (baris) {
        const pilih = baris.querySelector('.pilih-skema');
        const grup = baris.querySelector('.kolom-nilai');
        const awal = baris.querySelector('.awalan');
        const akhir = baris.querySelector('.akhiran');
        const input = grup.querySelector('input');
        const ket = baris.querySelector('.ket-nilai');

        function atur() {
            const s = pilih.value;
            grup.classList.toggle('d-none', s === 'tidak_digaji' || s === 'per_paket');
            ket.textContent = s === 'tidak_digaji' ? 'Tidak ada gaji' : (s === 'per_paket' ? 'Mengikuti gaji per paket' : '');
            if (s === 'persen') {
                awal.classList.add('d-none'); akhir.textContent = '% harga paket';
                input.max = 100; input.placeholder = 'contoh: 20';
            } else if (s === 'bulanan') {
                awal.classList.remove('d-none'); akhir.textContent = '/ bulan';
                input.removeAttribute('max'); input.placeholder = 'contoh: 1500000';
            }
        }
        pilih.addEventListener('change', atur);
        atur();
    });
</script>

@if ($errors->any())
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const id = {!! json_encode(old('skema') ? 'modalSkema' : 'modalTarif') !!};
            bootstrap.Modal.getOrCreateInstance(document.getElementById(id)).show();
        });
    </script>
@endif

@endif
@endsection
