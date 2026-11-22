@extends('layouts.admin')
@section('judul', 'Pengguna')

@php
    $urlPerbarui = route('admin.pengguna.perbarui', '__ID__');
    $urlSimpan   = route('admin.pengguna.simpan');
    $tabList = [
        'admin'      => ['Admin', $admin],
        'fotografer' => ['Fotografer', $fotografer],
        'pelanggan'  => ['Pelanggan', $pelanggan],
    ];
    // Data untuk membuka ulang pop up akun jika isian salah
    $akunLama = old('_id') ? ['id' => (int) old('_id')] : null;
@endphp

@section('isi')
@error('akun')
    <div class="alert alert-danger">{{ $message }}</div>
@enderror

{{-- ===== Baris atas: cari + tambah akun ===== --}}
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <form method="GET" class="input-group" style="max-width:340px">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <input type="text" name="cari" value="{{ request('cari') }}" class="form-control" placeholder="Cari nama / email">
        <button class="btn btn-dark">Cari</button>
    </form>
    <button type="button" class="btn btn-dark" onclick="bukaFormAkun()">+ Tambah Akun</button>
</div>

{{-- ===== Tab per peran ===== --}}
<ul class="nav nav-tabs">
    @foreach ($tabList as $kunci => [$nama, $isi])
        <li class="nav-item">
            <button class="nav-link {{ $tab === $kunci ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tab-{{ $kunci }}" type="button">
                {{ $nama }} <span class="badge bg-secondary">{{ $isi->count() }}</span>
            </button>
        </li>
    @endforeach
</ul>

<div class="tab-content card border-top-0 shadow-sm">
    @foreach ($tabList as $kunci => [$nama, $isi])
    <div class="tab-pane fade {{ $tab === $kunci ? 'show active' : '' }} card-body" id="tab-{{ $kunci }}">
        <div class="table-responsive">
            <table class="table tabel-hp table-bordered align-middle small mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Nomor WhatsApp</th>
                        <th>Status</th>
                        <th style="width:310px">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($isi as $u)
                    <tr class="{{ $u->aktif ? '' : 'text-muted' }}">
                        <td class="fw-semibold">
                            {{ $u->nama }}
                            @if ($u->id === auth()->id()) <span class="badge bg-info">Anda</span> @endif
                            @if ($u->isFotografer() && $u->libur->isNotEmpty())
                                <div class="small text-danger fw-normal">Libur terdekat: {{ $u->libur->first()->tanggal->format('d/m/Y') }}</div>
                            @endif
                        </td>
                        <td>{{ $u->email }}</td>
                        <td>{{ $u->no_wa ?? '-' }}</td>
                        <td>
                            <span class="badge {{ $u->aktif ? 'bg-success' : 'bg-secondary' }}">{{ $u->aktif ? 'Aktif' : 'Nonaktif' }}</span>
                        </td>
                        <td>
                            @unless ($u->isPelanggan())
                                <button type="button" class="btn btn-sm btn-outline-dark"
                                        data-akun="{{ json_encode(['id' => $u->id, 'nama' => $u->nama, 'email' => $u->email, 'no_wa' => $u->no_wa, 'peran' => $u->peran, 'diriSendiri' => $u->id === auth()->id()]) }}"
                                        onclick="bukaFormAkun(JSON.parse(this.dataset.akun))">
                                    Ubah
                                </button>
                            @endunless
                            @if ($u->isFotografer())
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#libur-{{ $u->id }}"><i class="bi bi-calendar-x me-1"></i>Libur</button>
                            @endif
                            @if ($u->id !== auth()->id())
                                <form method="POST" action="{{ route('admin.pengguna.status', $u) }}" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button class="btn btn-sm {{ $u->aktif ? 'btn-outline-secondary' : 'btn-outline-success' }}">
                                        {{ $u->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.pengguna.hapus', $u) }}" class="d-inline"
                                      onsubmit="return confirm('Yakin hapus akun {{ addslashes($u->nama) }}? Akun yang dihapus tidak bisa dikembalikan.')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" title="Hapus akun"><i class="bi bi-trash"></i> Hapus</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted">Belum ada akun {{ strtolower($nama) }}.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($kunci === 'pelanggan')
            <p class="small text-muted mt-2 mb-0">Akun pelanggan dibuat sendiri oleh pelanggan melalui halaman Daftar. Admin dapat menonaktifkan, atau menghapus akun yang belum pernah memesan.</p>
        @elseif ($kunci === 'fotografer')
            <p class="small text-muted mt-2 mb-0">Fotografer yang libur pada suatu tanggal tidak bisa ditugaskan pada tanggal itu.</p>
        @endif
        <p class="small text-muted mt-1 mb-0"><i class="bi bi-info-circle me-1"></i>Akun yang sudah punya riwayat (pesanan, tugas, atau pembayaran) tidak bisa dihapus, cukup dinonaktifkan.</p>
    </div>
    @endforeach
</div>

{{-- ===== Pop up: Tambah / Ubah Akun ===== --}}
<div class="modal fade" id="popupAkun" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ $urlSimpan }}" id="formAkun" class="modal-content">
            @csrf
            <input type="hidden" name="_method" id="akunMethod" value="POST">
            <input type="hidden" name="_id" id="akunId" value="{{ old('_id') }}">
            <div class="modal-header">
                <h5 class="modal-title" id="judulAkun">Tambah Akun</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                @if ($errors->getBag('default')->any() && ! $errors->has('akun'))
                    <div class="alert alert-danger small py-2">{{ $errors->first() }}</div>
                @endif
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Nama</label>
                    <input type="text" name="nama" id="akunNama" value="{{ old('nama') }}" class="form-control">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Email</label>
                    <input type="email" name="email" id="akunEmail" value="{{ old('email') }}" class="form-control" placeholder="nama@cahayastudio.id">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Nomor WhatsApp</label>
                    <input type="text" name="no_wa" id="akunWa" value="{{ old('no_wa') }}" class="form-control" placeholder="081234567890">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Password <span class="text-muted fw-normal" id="ketPassword"></span></label>
                    <input type="password" name="password" class="form-control" placeholder="Minimal 8 karakter">
                </div>
                <div class="mb-1">
                    <label class="form-label small fw-semibold">Peran</label>
                    <select name="peran" id="akunPeran" class="form-select">
                        <option value="Fotografer" {{ old('peran') === 'Fotografer' ? 'selected' : '' }}>Fotografer</option>
                        <option value="Admin" {{ old('peran') === 'Admin' ? 'selected' : '' }}>Admin</option>
                    </select>
                    <div class="form-text" id="ketPeran"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-dark" data-bs-dismiss="modal">Batal</button>
                <button class="btn btn-dark">Simpan</button>
            </div>
        </form>
    </div>
</div>

{{-- ===== Pop up libur untuk setiap fotografer ===== --}}
@foreach ($fotografer as $f)
<div class="modal fade" id="libur-{{ $f->id }}" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Libur · {{ $f->nama }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                @if (session('bukaPopup') === 'libur-' . $f->id && $errors->getBag('libur')->any())
                    <div class="alert alert-danger small py-2">{{ $errors->getBag('libur')->first() }}</div>
                @endif

                <h6 class="small fw-bold">Tanggal libur yang akan datang</h6>
                @forelse ($f->libur as $l)
                    <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                        <div>
                            <div class="fw-semibold">{{ $l->tanggal->translatedFormat('l, d M Y') }}</div>
                            <div class="small text-muted">{{ $l->keterangan ?? '-' }}</div>
                        </div>
                        <form method="POST" action="{{ route('admin.pengguna.libur.hapus', $l) }}">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger">Hapus</button>
                        </form>
                    </div>
                @empty
                    <p class="small text-muted">Belum ada tanggal libur.</p>
                @endforelse

                <form method="POST" action="{{ route('admin.pengguna.libur.simpan', $f) }}" class="mt-3">
                    @csrf
                    <div class="row g-2">
                        <div class="col-5">
                            <input type="date" name="tanggal" min="{{ today()->toDateString() }}" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-7">
                            <input type="text" name="keterangan" class="form-control form-control-sm" placeholder="Keterangan (sakit, acara, ...)">
                        </div>
                    </div>
                    <button class="btn btn-dark btn-sm w-100 mt-2">+ Tambah Tanggal Libur</button>
                </form>
                <p class="small text-muted mt-2 mb-0">Pada tanggal libur, fotografer ini tidak muncul sebagai pilihan saat menugaskan reservasi.</p>
            </div>
        </div>
    </div>
</div>
@endforeach

<script>
    const urlSimpan   = @json($urlSimpan);
    const urlPerbarui = @json($urlPerbarui);

    // Buka pop up akun: tanpa data = Tambah, dengan data = Ubah
    function bukaFormAkun(akun = null, pertahankanIsian = false) {
        const form = document.getElementById('formAkun');
        document.getElementById('judulAkun').textContent = akun ? 'Ubah Akun' : 'Tambah Akun';
        document.getElementById('akunMethod').value = akun ? 'PUT' : 'POST';
        document.getElementById('akunId').value = akun ? akun.id : '';
        form.action = akun ? urlPerbarui.replace('__ID__', akun.id) : urlSimpan;
        document.getElementById('ketPassword').textContent = akun ? '(kosongkan jika tidak diganti)' : '';

        if (!pertahankanIsian) {
            document.getElementById('akunNama').value  = akun?.nama ?? '';
            document.getElementById('akunEmail').value = akun?.email ?? '';
            document.getElementById('akunWa').value    = akun?.no_wa ?? '';
            document.getElementById('akunPeran').value = akun?.peran ?? 'Fotografer';
        }

        // Admin tidak bisa mengubah perannya sendiri
        const diriSendiri = akun?.diriSendiri ?? false;
        document.getElementById('akunPeran').disabled = diriSendiri;
        document.getElementById('ketPeran').textContent = diriSendiri ? 'Peran akun Anda sendiri tidak bisa diubah.' : '';
        if (diriSendiri) document.getElementById('akunPeran').value = 'Admin';

        bootstrap.Modal.getOrCreateInstance(document.getElementById('popupAkun')).show();
    }

    document.addEventListener('DOMContentLoaded', function () {
        // Isian salah -> buka lagi pop up akun dengan isian sebelumnya
        @if ($errors->getBag('default')->any() && ! $errors->has('akun') && old('nama') !== null)
            bukaFormAkun({!! json_encode($akunLama) !!}, true);
        @endif

        // Buka lagi pop up libur setelah simpan/hapus/gagal
        @if (str_starts_with((string) session('bukaPopup'), 'libur-'))
            const el = document.getElementById(@json(session('bukaPopup')));
            if (el) bootstrap.Modal.getOrCreateInstance(el).show();
        @endif
    });
</script>
@endsection