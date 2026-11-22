@extends('layouts.admin')
@section('judul', 'Paket Layanan')

@php
    $aksiSimpan = route('admin.paket.simpan');
    $sedangUbah = old('_metode') === 'PUT';
@endphp

@section('isi')
<div class="card shadow-sm">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0">Daftar Paket</h5>
            <button type="button" class="btn btn-dark" onclick="bukaFormPaket(null)">+ Tambah Paket</button>
        </div>
        <div class="table-responsive">
            <table class="table tabel-hp table-bordered align-middle small mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Paket</th>
                        <th>Kategori</th>
                        <th>Harga</th>
                        <th>Durasi</th>
                        <th>Orang</th>
                        <th>Tema</th>
                        <th>Status</th>
                        <th style="width:170px">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @foreach ($daftar as $p)
                    @php
                        $dataPaket = [
                            'aksi'         => route('admin.paket.perbarui', $p),
                            'nama_paket'   => $p->nama_paket,
                            'kategori'     => $p->kategori,
                            'harga'        => (int) $p->harga,
                            'durasi_menit' => $p->durasi_menit,
                            'jumlah_tema_gratis' => (int) ($p->jumlah_tema_gratis ?? 1),
                            'maks_orang'   => $p->maks_orang,
                            'biaya_lebih_orang' => (int) ($p->biaya_lebih_orang ?? 0),
                            'cara_lebih_orang'  => $p->cara_lebih_orang ?: 'per_orang',
                            'butuh_fotografer'  => (bool) ($p->butuh_fotografer ?? true),
                            'tema'         => isset($temaPaket[$p->id]) ? $temaPaket[$p->id]->all() : [],
                            'isi_paket'    => $p->isi_paket,
                            'foto'         => $p->foto_contoh ? asset('storage/'.$p->foto_contoh) : null,
                        ];
                    @endphp
                    <tr class="{{ $p->aktif ? '' : 'text-muted' }}">
                        <td class="fw-semibold">
                            @if ($p->foto_contoh)
                                <img src="{{ asset('storage/'.$p->foto_contoh) }}" class="rounded me-1" style="width:36px;height:36px;object-fit:cover">
                            @endif
                            {{ $p->nama_paket }}
                        </td>
                        <td>{{ $p->kategori }}</td>
                        <td>Rp{{ number_format($p->harga, 0, ',', '.') }}</td>
                        <td>{{ $p->durasi_menit }} mnt</td>
                        <td>
                            @if ($p->maks_orang)
                                maks. {{ $p->maks_orang }}
                                @if ($p->biaya_lebih_orang > 0)
                                    <div class="text-muted" style="font-size:.72rem">+Rp{{ number_format($p->biaya_lebih_orang, 0, ',', '.') }}{{ $p->cara_lebih_orang === 'per_orang' ? '/orang' : ' sekali' }}</div>
                                @endif
                            @else
                                <span class="text-muted">bebas</span>
                            @endif
                            @unless ($p->butuh_fotografer ?? true)
                                <div><span class="badge bg-info">Foto sendiri</span></div>
                            @endunless
                        </td>
                        <td>{{ isset($temaPaket[$p->id]) ? $temaPaket[$p->id]->count().' tema' : 'semua' }}</td>
                        <td>
                            <span class="badge {{ $p->aktif ? 'bg-success' : 'bg-secondary' }}">
                                {{ $p->aktif ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td>
                            <button type="button" class="btn btn-sm btn-outline-dark"
                                    data-paket="{{ json_encode($dataPaket) }}"
                                    onclick="bukaFormPaket(JSON.parse(this.dataset.paket))">Ubah</button>
                            <form method="POST" action="{{ route('admin.paket.status', $p) }}" class="d-inline">
                                @csrf
                                @method('PATCH')
                                <button class="btn btn-sm {{ $p->aktif ? 'btn-outline-danger' : 'btn-outline-success' }}">
                                    {{ $p->aktif ? 'Nonaktif' : 'Aktifkan' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <p class="small text-muted mt-2 mb-0">
            Paket yang dinonaktifkan tidak ditampilkan kepada pelanggan, tetapi riwayat reservasinya tetap tersimpan.
        </p>
    </div>
</div>

{{-- ===== Pop up tambah / ubah paket ===== --}}
<div class="modal fade" id="modalPaket" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form id="formPaket" method="POST" enctype="multipart/form-data" action="{{ old('_aksi', $aksiSimpan) }}">
                @csrf
                <input type="hidden" name="_method" id="fMethod" value="{{ old('_metode', 'POST') }}">
                <input type="hidden" name="_metode" id="fMetode" value="{{ old('_metode', 'POST') }}">
                <input type="hidden" name="_aksi" id="fAksi" value="{{ old('_aksi', $aksiSimpan) }}">

                <div class="modal-header">
                    <h5 class="modal-title" id="judulPaket">{{ $sedangUbah ? 'Ubah Paket' : 'Tambah Paket' }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body" style="max-height: 65vh; overflow-y: auto;">
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Nama Paket</label>
                        <input type="text" name="nama_paket" value="{{ old('nama_paket') }}" class="form-control @error('nama_paket') is-invalid @enderror" placeholder="Foto Wisuda">
                        @error('nama_paket') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Kategori</label>
                        <input type="text" name="kategori" list="daftarKategori" value="{{ old('kategori') }}" class="form-control @error('kategori') is-invalid @enderror" placeholder="Foto Momen">
                        <datalist id="daftarKategori">
                            @foreach ($daftar->pluck('kategori')->unique() as $k)
                                <option value="{{ $k }}">
                            @endforeach
                        </datalist>
                        @error('kategori') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="row">
                        <div class="col-12 col-sm-5 mb-2">
                            <label class="form-label small fw-semibold">Harga (Rp)</label>
                            <input type="number" name="harga" value="{{ old('harga') }}" class="form-control @error('harga') is-invalid @enderror" placeholder="150000">
                            @error('harga') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-6 col-sm-4 mb-2">
                            <label class="form-label small fw-semibold">Durasi (menit)</label>
                            <input type="number" name="durasi_menit" value="{{ old('durasi_menit') }}" class="form-control @error('durasi_menit') is-invalid @enderror" placeholder="45">
                            @error('durasi_menit') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-6 col-sm-3 mb-2">
                            <label class="form-label small fw-semibold">Tema gratis</label>
                            <input type="number" name="jumlah_tema_gratis" value="{{ old('jumlah_tema_gratis', 1) }}" min="1" max="10" class="form-control @error('jumlah_tema_gratis') is-invalid @enderror">
                            @error('jumlah_tema_gratis') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-12 form-text mt-n1 mb-2">
                            Durasi sebaiknya kelipatan 15 menit (15, 30, 45, 60…) agar pas dengan slot jadwal.
                            Tema gratis = jumlah tema/background yang sudah termasuk harga paket.
                        </div>
                    </div>

                    {{-- Aturan orang & fotografer --}}
                    <div class="row g-2 mb-2">
                        <div class="col-6 col-sm-3">
                            <label class="form-label small fw-semibold">Maks. orang</label>
                            <input type="number" name="maks_orang" min="1" max="50" value="{{ old('maks_orang') }}" class="form-control" placeholder="bebas">
                        </div>
                        <div class="col-6 col-sm-4">
                            <label class="form-label small fw-semibold">Biaya jika lebih (Rp)</label>
                            <input type="number" name="biaya_lebih_orang" min="0" value="{{ old('biaya_lebih_orang', 0) }}" class="form-control">
                        </div>
                        <div class="col-6 col-sm-3">
                            <label class="form-label small fw-semibold">Dihitung</label>
                            <select name="cara_lebih_orang" class="form-select">
                                <option value="per_orang">per orang</option>
                                <option value="sekali">sekali bayar</option>
                            </select>
                        </div>
                        <div class="col-6 col-sm-2 d-flex align-items-end">
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" name="butuh_fotografer" value="1" id="fFotografer" checked>
                                <label class="form-check-label small" for="fFotografer">Fotografer</label>
                            </div>
                        </div>
                        <div class="col-12 form-text mt-0">
                            Biaya 0 = jumlah orang tidak boleh melebihi maks. Matikan <b>Fotografer</b> untuk paket foto sendiri (Self Studio).
                        </div>
                    </div>

                    {{-- Tema yang tersedia --}}
                    <div class="mb-2">
                        <label class="form-label small fw-semibold mb-1">Tema/background yang tersedia <span class="text-muted fw-normal">(tidak dicentang semua = semua tema boleh)</span></label>
                        <div class="row g-1">
                            @forelse ($tema as $t)
                                <div class="col-6 col-sm-4">
                                    <label class="d-flex align-items-center gap-2 border rounded-3 px-2 py-1 small {{ $t->aktif ? '' : 'text-muted' }}" style="cursor:pointer">
                                        <input type="checkbox" class="form-check-input m-0 cek-tema" name="tema[]" value="{{ $t->id }}">
                                        @if ($t->urlFoto())
                                            <img src="{{ $t->urlFoto() }}" style="width:26px;height:26px;object-fit:cover;border-radius:6px">
                                        @endif
                                        <span class="text-truncate">{{ $t->nama }}</span>
                                    </label>
                                </div>
                            @empty
                                <div class="col-12 small text-muted">Belum ada tema. Tambahkan di menu Tema &amp; Add-on.</div>
                            @endforelse
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Isi Paket <span class="text-muted fw-normal">(satu baris satu poin)</span></label>
                        <textarea name="isi_paket" rows="4" class="form-control" placeholder="Sesi foto 45 menit&#10;10 file edit">{{ old('isi_paket') }}</textarea>
                    </div>

                    <div class="mb-1">
                        <label class="form-label small fw-semibold">Foto Contoh <span class="text-muted fw-normal">(JPG/PNG, maks. 2 MB)</span></label>
                        <img id="pratinjauFoto" class="d-none rounded mb-2" style="max-height:100px">
                        <input type="file" name="foto_contoh" accept="image/png,image/jpeg" class="form-control @error('foto_contoh') is-invalid @enderror">
                        @error('foto_contoh') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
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
    function bukaFormPaket(p) {
        const f    = document.getElementById('formPaket');
        const ubah = p !== null;
        const aksi = ubah ? p.aksi : '{{ $aksiSimpan }}';

        f.action = aksi;
        document.getElementById('fAksi').value   = aksi;
        document.getElementById('fMethod').value = ubah ? 'PUT' : 'POST';
        document.getElementById('fMetode').value = ubah ? 'PUT' : 'POST';
        document.getElementById('judulPaket').textContent = ubah ? 'Ubah Paket' : 'Tambah Paket';

        ['nama_paket', 'kategori', 'harga', 'durasi_menit', 'isi_paket'].forEach(function (k) {
            f.elements[k].value = ubah ? (p[k] ?? '') : '';
        });
        f.elements['jumlah_tema_gratis'].value = ubah ? (p.jumlah_tema_gratis ?? 1) : 1;
        f.elements['maks_orang'].value        = ubah ? (p.maks_orang ?? '') : '';
        f.elements['biaya_lebih_orang'].value = ubah ? (p.biaya_lebih_orang ?? 0) : 0;
        f.elements['cara_lebih_orang'].value  = ubah ? (p.cara_lebih_orang || 'per_orang') : 'per_orang';
        document.getElementById('fFotografer').checked = ubah ? !!p.butuh_fotografer : true;
        const temaPaket = ubah ? (p.tema || []).map(Number) : [];
        f.querySelectorAll('.cek-tema').forEach(c => c.checked = temaPaket.includes(Number(c.value)));
        f.elements['foto_contoh'].value = '';

        const img = document.getElementById('pratinjauFoto');
        if (ubah && p.foto) {
            img.src = p.foto;
            img.classList.remove('d-none');
            img.classList.add('d-block');
        } else {
            img.removeAttribute('src');
            img.classList.remove('d-block');
            img.classList.add('d-none');
        }

        // Bersihkan tanda error lama
        f.querySelectorAll('.is-invalid').forEach(e => e.classList.remove('is-invalid'));
        f.querySelectorAll('.invalid-feedback').forEach(e => e.remove());

        // Kembali ke bagian atas isi pop up
        f.querySelector('.modal-body').scrollTop = 0;

        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalPaket')).show();
    }

    // Jika simpan gagal (validasi), pop up dibuka lagi beserta pesan errornya
    @if ($errors->any())
        document.addEventListener('DOMContentLoaded', function () {
            bootstrap.Modal.getOrCreateInstance(document.getElementById('modalPaket')).show();
        });
    @endif
</script>
@endsection