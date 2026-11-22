@extends('layouts.admin')
@section('judul', 'Promo & Diskon')

@section('isi')
<p class="text-muted mt-n3">Promo otomatis terpasang pada pesanan yang dibuat dalam periodenya, tanpa kode kupon. Jika ada beberapa promo, sistem memakai yang paling menguntungkan pelanggan.</p>

@if ($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<div class="card shadow-sm">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="fw-bold mb-0"><i class="bi bi-tag me-1"></i> Daftar Promo</h6>
            <button class="btn btn-dark btn-sm" type="button" onclick="bukaPromo(null)">+ Tambah Promo</button>
        </div>
        <div class="table-responsive">
            <table class="table tabel-hp align-middle small mb-0">
                <thead class="table-light">
                    <tr><th>Promo</th><th>Diskon</th><th>Berlaku untuk</th><th>Periode</th><th>Dipakai</th><th>Status</th><th class="text-end">Aksi</th></tr>
                </thead>
                <tbody>
                @forelse ($daftar as $p)
                    @php
                        $hariIni  = today();
                        $status   = ! $p->aktif ? 'Nonaktif' : ($hariIni->lt($p->mulai) ? 'Akan datang' : ($hariIni->gt($p->selesai) ? 'Berakhir' : 'Berlaku'));
                        $warna    = ['Berlaku' => 'bg-success', 'Akan datang' => 'bg-info', 'Berakhir' => 'bg-secondary', 'Nonaktif' => 'bg-secondary'][$status];
                        $pakai    = $pemakaian->get($p->id);
                        $dataEdit = [
                            'aksi' => route('admin.promo.perbarui', $p), 'nama' => $p->nama, 'keterangan' => $p->keterangan,
                            'jenis' => $p->jenis, 'nilai' => (float) $p->nilai, 'kategori' => $p->kategori ?? [],
                            'mulai' => $p->mulai->toDateString(), 'selesai' => $p->selesai->toDateString(),
                        ];
                    @endphp
                    <tr class="{{ $status === 'Berlaku' ? '' : 'text-muted' }}">
                        <td><div class="fw-semibold">{{ $p->nama }}</div><div class="text-muted">{{ $p->keterangan }}</div></td>
                        <td class="fw-semibold">{{ $p->label() }}</td>
                        <td>{{ $p->labelKategori() }}</td>
                        <td>{{ $p->mulai->translatedFormat('d M Y') }} – {{ $p->selesai->translatedFormat('d M Y') }}</td>
                        <td>{{ $pakai->jumlah ?? 0 }}× <div class="text-muted">−Rp{{ number_format($pakai->total ?? 0, 0, ',', '.') }}</div></td>
                        <td><span class="badge {{ $warna }}">{{ $status }}</span></td>
                        <td class="text-end text-nowrap">
                            <button type="button" class="btn btn-sm btn-outline-dark" data-promo="{{ json_encode($dataEdit) }}" onclick="bukaPromo(JSON.parse(this.dataset.promo))"><i class="bi bi-pencil"></i></button>
                            <form method="POST" action="{{ route('admin.promo.status', $p) }}" class="d-inline">
                                @csrf @method('PATCH')
                                <button class="btn btn-sm {{ $p->aktif ? 'btn-outline-secondary' : 'btn-success' }}">{{ $p->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada promo. Contoh: <i>Promo Wisuda</i> diskon 10% untuk paket Graduation selama musim wisuda.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- ===== Pop up tambah / ubah promo ===== --}}
<div class="modal fade" id="modalPromo" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content" id="formPromo" action="{{ route('admin.promo.simpan') }}">
            @csrf
            <input type="hidden" name="_method" id="metodePromo" value="POST">
            <div class="modal-header">
                <h6 class="modal-title fw-bold" id="judulPromo">Tambah Promo</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" style="max-height:65vh;overflow-y:auto">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Nama promo</label>
                    <input type="text" name="nama" class="form-control" placeholder="Contoh: Promo Wisuda" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Keterangan <span class="text-muted fw-normal">(opsional)</span></label>
                    <input type="text" name="keterangan" class="form-control" placeholder="Contoh: Spesial musim wisuda UNIPDU & UNWAHA">
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-5">
                        <label class="form-label small fw-semibold">Jenis</label>
                        <select name="jenis" class="form-select">
                            <option value="persen">Persen (%)</option>
                            <option value="nominal">Nominal (Rp)</option>
                        </select>
                    </div>
                    <div class="col-7">
                        <label class="form-label small fw-semibold">Besar diskon</label>
                        <input type="number" name="nilai" min="1" class="form-control" placeholder="10 atau 15000" required>
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold mb-1">Berlaku untuk</label>
                    <div class="border rounded-3 p-2">
                        <div class="form-check mb-1">
                            <input class="form-check-input" type="checkbox" id="promoSemua" checked>
                            <label class="form-check-label small fw-semibold" for="promoSemua">Semua paket</label>
                        </div>
                        <div class="row g-1" id="daftarKategoriPromo">
                            @foreach ($kategori as $i => $k)
                                <div class="col-6">
                                    <div class="form-check">
                                        <input class="form-check-input cek-kategori" type="checkbox" name="kategori[]" value="{{ $k }}" id="kat{{ $i }}">
                                        <label class="form-check-label small" for="kat{{ $i }}">{{ $k }}</label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="form-text">Centang satu atau beberapa kategori. Jika tidak ada yang dicentang, promo berlaku untuk semua paket.</div>
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Mulai</label>
                        <input type="date" name="mulai" class="form-control" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Selesai</label>
                        <input type="date" name="selesai" class="form-control" required>
                    </div>
                </div>
                <div class="form-text">Promo dipakai untuk pesanan yang <b>dibuat</b> dalam periode ini.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-dark" data-bs-dismiss="modal">Batal</button>
                <button class="btn btn-dark">Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
    // "Semua paket" dicentang = kategori lain dikosongkan; kategori dicentang = "Semua paket" lepas
    function aturSemua() {
        const ada = Array.from(document.querySelectorAll('.cek-kategori')).some(c => c.checked);
        document.getElementById('promoSemua').checked = !ada;
    }
    document.getElementById('promoSemua').addEventListener('change', function () {
        if (this.checked) document.querySelectorAll('.cek-kategori').forEach(c => c.checked = false);
        else aturSemua();
    });
    document.querySelectorAll('.cek-kategori').forEach(c => c.addEventListener('change', aturSemua));

    function bukaPromo(p) {
        const f = document.getElementById('formPromo');
        f.reset();
        f.action = p ? p.aksi : '{{ route('admin.promo.simpan') }}';
        document.getElementById('metodePromo').value = p ? 'PUT' : 'POST';
        document.getElementById('judulPromo').textContent = p ? 'Ubah Promo' : 'Tambah Promo';
        if (p) {
            ['nama', 'keterangan', 'jenis', 'nilai', 'mulai', 'selesai'].forEach(k => f.elements[k].value = p[k] ?? '');
        } else {
            f.elements['mulai'].value = new Date().toISOString().slice(0, 10);
        }
        // Centang kategori yang dipilih
        const dipilih = p ? (p.kategori || []) : [];
        document.querySelectorAll('.cek-kategori').forEach(c => c.checked = dipilih.includes(c.value));
        aturSemua();
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalPromo')).show();
    }
</script>
@endsection
