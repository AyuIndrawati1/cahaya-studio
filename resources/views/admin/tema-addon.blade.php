@extends('layouts.admin')
@section('judul', 'Tema & Add-on')

@section('isi')
<style>
    .kartu-tema { border: 1px solid #eee6d6; border-radius: 12px; overflow: hidden; background: #fff; height: 100%; display: flex; flex-direction: column; }
    .kartu-tema .foto { width: 100%; aspect-ratio: 4 / 3; object-fit: cover; background: #f6f1e7; display: flex; align-items: center; justify-content: center; color: #b3ab9e; font-size: 1.6rem; }
    .kartu-tema.mati { opacity: .5; }
    .kartu-tema .isi { padding: 8px 10px; flex-grow: 1; display: flex; flex-direction: column; }
    .pratinjau { width: 100%; aspect-ratio: 4 / 3; object-fit: cover; border-radius: 10px; background: #f6f1e7; display: none; }
    .modal-body { max-height: 65vh; overflow-y: auto; }
</style>

<p class="text-muted mt-n3">Atur pilihan tema/background bergambar dan add-on yang bisa dipilih pelanggan saat memesan.</p>

@if ($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<div class="row g-3">
    {{-- ===== TEMA ===== --}}
    <div class="col-xl-7">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <h6 class="fw-bold mb-0"><i class="bi bi-palette me-1"></i> Tema / Background</h6>
                    <button class="btn btn-dark btn-sm" type="button" onclick="bukaTema()">+ Tambah Tema</button>
                </div>
                <p class="small text-muted mb-3">
                    Setiap paket mendapat jatah tema gratis (diatur di Paket Layanan). Tema berikutnya dikenai
                    <b>Rp{{ number_format($biayaTema, 0, ',', '.') }}</b> per tema.
                </p>

                <div class="row g-2">
                    @forelse ($tema as $t)
                        <div class="col-6 col-md-4">
                            <div class="kartu-tema {{ $t->aktif ? '' : 'mati' }}">
                                @if ($t->urlFoto())
                                    <img src="{{ $t->urlFoto() }}" class="foto" alt="{{ $t->nama }}">
                                @else
                                    <div class="foto"><i class="bi bi-image"></i></div>
                                @endif
                                <div class="isi">
                                    <div class="fw-semibold small">{{ $t->nama }}</div>
                                    <div class="text-muted" style="font-size:.75rem">{{ $t->keterangan }}</div>
                                    @unless ($t->aktif)
                                        <span class="badge text-bg-secondary align-self-start mt-1">Nonaktif</span>
                                    @endunless
                                    <div class="d-flex flex-wrap gap-1 mt-auto pt-2">
                                        <button type="button" class="btn btn-outline-dark btn-sm flex-grow-1"
                                            onclick="ubahTema(this)"
                                            data-url="{{ route('admin.tema.perbarui', $t) }}"
                                            data-nama="{{ $t->nama }}"
                                            data-keterangan="{{ $t->keterangan }}"
                                            data-foto="{{ $t->urlFoto() }}">Ubah</button>
                                        <form method="POST" action="{{ route('admin.tema.status', $t) }}" class="flex-grow-1">
                                            @csrf @method('PATCH')
                                            <button class="btn btn-sm w-100 {{ $t->aktif ? 'btn-outline-secondary' : 'btn-success' }}">
                                                {{ $t->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-12 text-center text-muted py-4">
                            <i class="bi bi-palette fs-2 d-block mb-2"></i>
                            Belum ada tema. Klik <b>+ Tambah Tema</b> dan unggah foto contohnya.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- ===== ADD-ON ===== --}}
    <div class="col-xl-5">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <h6 class="fw-bold mb-0"><i class="bi bi-bag-plus me-1"></i> Add-on</h6>
                    <button class="btn btn-dark btn-sm" type="button" onclick="bukaAddon()">+ Tambah Add-on</button>
                </div>
                <p class="small text-muted mb-3">Layanan tambahan di luar paket, misalnya cetak foto, bingkai, atau tambah orang.</p>

                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr class="small text-muted">
                                <th>Nama</th>
                                <th class="text-end">Harga</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($addon as $a)
                                <tr class="{{ $a->aktif ? '' : 'opacity-50' }}">
                                    <td>
                                        <div class="fw-semibold small">{{ $a->nama }}</div>
                                        <div class="text-muted" style="font-size:.75rem">
                                            {{ $a->keterangan }}
                                            @unless ($a->aktif) <span class="badge text-bg-secondary">Nonaktif</span> @endunless
                                        </div>
                                    </td>
                                    <td class="text-end small text-nowrap">Rp{{ number_format($a->harga, 0, ',', '.') }}<span class="text-muted">/{{ $a->satuan }}</span></td>
                                    <td class="text-end text-nowrap">
                                        <button type="button" class="btn btn-outline-dark btn-sm"
                                            onclick="ubahAddon(this)"
                                            data-url="{{ route('admin.addon.perbarui', $a) }}"
                                            data-nama="{{ $a->nama }}"
                                            data-harga="{{ (int) $a->harga }}"
                                            data-satuan="{{ $a->satuan }}"
                                            data-keterangan="{{ $a->keterangan }}"><i class="bi bi-pencil"></i></button>
                                        <form method="POST" action="{{ route('admin.addon.status', $a) }}" class="d-inline">
                                            @csrf @method('PATCH')
                                            <button class="btn btn-sm {{ $a->aktif ? 'btn-outline-secondary' : 'btn-success' }}" title="{{ $a->aktif ? 'Nonaktifkan' : 'Aktifkan' }}">
                                                <i class="bi {{ $a->aktif ? 'bi-eye-slash' : 'bi-eye' }}"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center text-muted py-4">
                                        Belum ada add-on. Klik <b>+ Tambah Add-on</b>.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ===== Modal Tema ===== --}}
<div class="modal fade" id="modalTema" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" enctype="multipart/form-data" class="modal-content" id="formTema" action="{{ route('admin.tema.simpan') }}">
            @csrf
            <input type="hidden" name="_method" id="metodeTema" value="POST">
            <div class="modal-header">
                <h6 class="modal-title fw-bold" id="judulTema">Tambah Tema</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Nama tema</label>
                    <input type="text" name="nama" id="temaNama" class="form-control" placeholder="Contoh: Putih Polos, Bunga, Vintage" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Keterangan <span class="text-muted fw-normal">(opsional)</span></label>
                    <input type="text" name="keterangan" id="temaKet" class="form-control" placeholder="Contoh: cocok untuk foto keluarga">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Foto contoh</label>
                    <input type="file" name="foto" id="temaFoto" accept="image/*" class="form-control">
                    <div class="form-text" id="infoFoto">JPG/PNG/WEBP, maks. 5 MB. Foto otomatis diperkecil agar hemat penyimpanan.</div>
                </div>
                <img id="pratinjauTema" class="pratinjau" alt="Pratinjau">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-dark" data-bs-dismiss="modal">Batal</button>
                <button class="btn btn-dark">Simpan</button>
            </div>
        </form>
    </div>
</div>

{{-- ===== Modal Add-on ===== --}}
<div class="modal fade" id="modalAddon" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content" id="formAddon" action="{{ route('admin.addon.simpan') }}">
            @csrf
            <input type="hidden" name="_method" id="metodeAddon" value="POST">
            <div class="modal-header">
                <h6 class="modal-title fw-bold" id="judulAddon">Tambah Add-on</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Nama add-on</label>
                    <input type="text" name="nama" id="addonNama" class="form-control" placeholder="Contoh: Cetak foto 4R" required>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-7">
                        <label class="form-label small fw-semibold">Harga</label>
                        <input type="number" name="harga" id="addonHarga" min="0" class="form-control" placeholder="10000" required>
                    </div>
                    <div class="col-5">
                        <label class="form-label small fw-semibold">Per</label>
                        <select name="satuan" id="addonSatuan" class="form-select">
                            @foreach (['pcs', 'lembar', 'orang', 'set', 'file'] as $s)
                                <option value="{{ $s }}">{{ $s }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Keterangan <span class="text-muted fw-normal">(opsional)</span></label>
                    <input type="text" name="keterangan" id="addonKet" class="form-control" placeholder="Contoh: kertas glossy">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-dark" data-bs-dismiss="modal">Batal</button>
                <button class="btn btn-dark">Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
    const urlSimpanTema  = '{{ route('admin.tema.simpan') }}';
    const urlSimpanAddon = '{{ route('admin.addon.simpan') }}';
    const modalTema  = new bootstrap.Modal(document.getElementById('modalTema'));
    const modalAddon = new bootstrap.Modal(document.getElementById('modalAddon'));
    const $ = id => document.getElementById(id);

    // ===== Tema =====
    function tampilPratinjau(src) {
        $('pratinjauTema').src = src || '';
        $('pratinjauTema').style.display = src ? 'block' : 'none';
    }

    function bukaTema() {
        $('formTema').reset();
        $('formTema').action = urlSimpanTema;
        $('metodeTema').value = 'POST';
        $('judulTema').textContent = 'Tambah Tema';
        $('temaFoto').required = true;
        $('infoFoto').textContent = 'JPG/PNG/WEBP, maks. 5 MB. Foto otomatis diperkecil agar hemat penyimpanan.';
        tampilPratinjau(null);
        modalTema.show();
    }

    function ubahTema(btn) {
        $('formTema').reset();
        $('formTema').action = btn.dataset.url;
        $('metodeTema').value = 'PUT';
        $('judulTema').textContent = 'Ubah Tema';
        $('temaNama').value = btn.dataset.nama;
        $('temaKet').value  = btn.dataset.keterangan || '';
        $('temaFoto').required = false;
        $('infoFoto').textContent = 'Kosongkan jika tidak ingin mengganti foto.';
        tampilPratinjau(btn.dataset.foto);
        modalTema.show();
    }

    $('temaFoto').addEventListener('change', function () {
        if (this.files[0]) tampilPratinjau(URL.createObjectURL(this.files[0]));
    });

    // ===== Add-on =====
    function bukaAddon() {
        $('formAddon').reset();
        $('formAddon').action = urlSimpanAddon;
        $('metodeAddon').value = 'POST';
        $('judulAddon').textContent = 'Tambah Add-on';
        modalAddon.show();
    }

    function ubahAddon(btn) {
        $('formAddon').action = btn.dataset.url;
        $('metodeAddon').value = 'PUT';
        $('judulAddon').textContent = 'Ubah Add-on';
        $('addonNama').value   = btn.dataset.nama;
        $('addonHarga').value  = btn.dataset.harga;
        $('addonSatuan').value = btn.dataset.satuan;
        $('addonKet').value    = btn.dataset.keterangan || '';
        modalAddon.show();
    }
</script>
@endsection