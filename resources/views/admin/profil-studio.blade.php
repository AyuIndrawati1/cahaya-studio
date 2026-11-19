@extends('layouts.admin')
@section('judul', 'Profil Studio')

@section('isi')
<style>
    .judul-bagian { font-size:.78rem; font-weight:600; text-transform:uppercase; letter-spacing:.05em; color:var(--cs-teks-muda); margin:1.1rem 0 .5rem; }
    .judul-bagian:first-child { margin-top:0; }
    .foto-sampul { width:100%; max-width:520px; aspect-ratio:16/7; object-fit:cover; border-radius:12px; background:var(--cs-abu); }
    .grid-porto { display:grid; grid-template-columns:repeat(auto-fill,minmax(130px,1fr)); gap:8px; }
    .grid-porto .item { position:relative; border-radius:10px; overflow:hidden; aspect-ratio:1; background:var(--cs-abu); }
    .grid-porto img { width:100%; height:100%; object-fit:cover; }
    .grid-porto .hapus { width:26px; position:absolute; top:5px; right:5px; height:26px; border-radius:50%; border:none; background:rgba(0,0,0,.6); color:#fff; font-size:.8rem; line-height:1; }
    .grid-porto .hapus:hover { background:#d13b3b; }
    .grid-porto .judul { position:absolute; left:0; right:0; bottom:0; background:linear-gradient(transparent, rgba(0,0,0,.65)); color:#fff; font-size:.7rem; padding:10px 6px 4px; }
</style>

<p class="text-muted mt-n3">Semua isi di halaman ini tampil di <b>Beranda</b> (landing page), nota, dan laporan.
    <a href="{{ route('beranda') }}" target="_blank" class="ms-1"><i class="bi bi-box-arrow-up-right"></i> Lihat Beranda</a>
</p>

@if ($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<div style="max-width:1000px">
    {{-- ===== Satu kotak: profil + portofolio ===== --}}
        <form method="POST" action="{{ route('admin.profil-studio.perbarui') }}" enctype="multipart/form-data" class="card shadow-sm">
            @csrf
            @method('PUT')
            <div class="card-body">
                {{-- Identitas --}}
                <div class="judul-bagian">Identitas</div>
                <div class="d-flex align-items-center gap-3 mb-2">
                    @if ($profil->logo)
                        <img src="{{ asset('storage/'.$profil->logo) }}" class="border rounded-3 p-1 bg-white" style="height:56px;width:auto;max-width:130px;object-fit:contain">
                    @else
                        <div class="rounded-circle border d-flex align-items-center justify-content-center text-muted small" style="width:56px;height:56px">Logo</div>
                    @endif
                    <div class="flex-grow-1">
                        <label class="form-label small fw-semibold mb-1">Logo <span class="text-muted fw-normal">(JPG/PNG, maks. 1 MB · kosongkan jika tidak diganti)</span></label>
                        <input type="file" name="logo" accept="image/png,image/jpeg" class="form-control form-control-sm">
                    </div>
                </div>
                <div class="row g-2">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Nama Studio</label>
                        <input type="text" name="nama_studio" value="{{ old('nama_studio', $profil->nama_studio) }}" class="form-control @error('nama_studio') is-invalid @enderror">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Slogan</label>
                        <input type="text" name="slogan" value="{{ old('slogan', $profil->slogan) }}" class="form-control" placeholder="Abadikan momen terbaikmu">
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Alamat</label>
                        <input type="text" name="alamat" value="{{ old('alamat', $profil->alamat) }}" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Tahun Berdiri</label>
                        <input type="number" name="tahun_berdiri" value="{{ old('tahun_berdiri', $profil->tahun_berdiri) }}" class="form-control @error('tahun_berdiri') is-invalid @enderror" placeholder="2019">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Jumlah Pelanggan</label>
                        <input type="number" name="jumlah_pelanggan" value="{{ old('jumlah_pelanggan', $profil->jumlah_pelanggan) }}" class="form-control" placeholder="2000">
                        <div class="form-text">Ditampilkan di Beranda, contoh 2000+.</div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Nomor Kontak / WhatsApp</label>
                        <input type="text" name="no_kontak" value="{{ old('no_kontak', $profil->no_kontak) }}" class="form-control @error('no_kontak') is-invalid @enderror" placeholder="081234567890">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Jam Operasional <span class="text-muted fw-normal">(teks)</span></label>
                        <input type="text" name="jam_operasional" value="{{ old('jam_operasional', $profil->jam_operasional) }}" class="form-control" placeholder="Setiap hari, 08.00–21.00">
                    </div>
                </div>

                {{-- Tentang & fasilitas --}}
                <div class="judul-bagian">Tentang & Fasilitas</div>
                <div class="row g-2">
                    <div class="col-md-7">
                        <label class="form-label small fw-semibold">Tentang Studio</label>
                        <textarea name="tentang" rows="5" class="form-control" placeholder="Ceritakan singkat tentang studio, gaya foto, dan keunggulannya.">{{ old('tentang', $profil->tentang) }}</textarea>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Fasilitas <span class="text-muted fw-normal">(satu baris satu)</span></label>
                        <textarea name="fasilitas" rows="5" class="form-control" placeholder="Ruang ber-AC&#10;Ruang ganti&#10;Parkir motor & mobil&#10;Wi-Fi gratis">{{ old('fasilitas', $profil->fasilitas) }}</textarea>
                    </div>
                </div>

                {{-- Media sosial & lokasi --}}
                <div class="judul-bagian">Media Sosial & Lokasi</div>
                <div class="row g-2">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold"><i class="bi bi-instagram me-1"></i>Instagram</label>
                        <input type="text" name="instagram" value="{{ old('instagram', $profil->instagram) }}" class="form-control" placeholder="@cahayastudio atau link">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold"><i class="bi bi-tiktok me-1"></i>TikTok</label>
                        <input type="text" name="tiktok" value="{{ old('tiktok', $profil->tiktok) }}" class="form-control" placeholder="@cahayastudio atau link">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold"><i class="bi bi-geo-alt me-1"></i>Google Maps</label>
                        <textarea name="peta" rows="2" class="form-control" placeholder="Tempel link Google Maps atau kode sematan (Bagikan → Sematkan peta → Salin HTML)">{{ old('peta', $profil->peta) }}</textarea>
                        <div class="form-text">Jika dikosongkan, peta otomatis dicari dari alamat studio.</div>
                    </div>
                </div>

                {{-- Foto sampul --}}
                <div class="judul-bagian">Foto Sampul Beranda</div>
                @if ($profil->foto_sampul)
                    <img src="{{ asset('storage/'.$profil->foto_sampul) }}" class="foto-sampul mb-2" alt="Foto sampul">
                @endif
                <input type="file" name="foto_sampul" accept="image/*" class="form-control @error('foto_sampul') is-invalid @enderror">
                <div class="form-text">Foto studio atau hasil foto terbaik (mendatar). Maks. 5 MB, otomatis diperkecil.</div>

                {{-- Portofolio (punya tombol Unggah sendiri) --}}
                <div class="judul-bagian">Portofolio</div>
                <div class="form-text mt-0 mb-2">Foto hasil karya studio yang tampil di Beranda. Pilih foto terbaik yang sudah ada izin dari pelanggan. Bisa pilih beberapa foto sekaligus (maks. 10).</div>
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <input type="file" name="foto[]" form="formPortofolio" accept="image/*" multiple class="form-control" style="max-width:340px">
                    <input type="text" name="judul" form="formPortofolio" class="form-control" style="max-width:280px" placeholder="Judul (opsional), mis. Foto Wisuda">
                    <button type="submit" form="formPortofolio" class="btn btn-outline-dark text-nowrap"><i class="bi bi-upload me-1"></i>Unggah Foto</button>
                </div>
                @if ($portofolio->isEmpty())
                    <div class="text-center text-muted small py-3 border rounded-3">Belum ada foto portofolio. Bagian Portofolio di Beranda akan muncul setelah ada foto.</div>
                @else
                    <div class="grid-porto">
                        @foreach ($portofolio as $f)
                            <div class="item">
                                <img src="{{ $f->urlFoto() }}" alt="{{ $f->judul }}">
                                <button type="submit" form="hapusPorto{{ $f->id }}" class="hapus" title="Hapus"><i class="bi bi-x-lg"></i></button>
                                @if ($f->judul)
                                    <div class="judul">{{ $f->judul }}</div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
            <div class="card-footer d-flex justify-content-end gap-2 py-3">
                <a href="{{ route('beranda') }}" target="_blank" class="btn btn-outline-dark">Lihat Beranda</a>
                <button type="submit" class="btn btn-dark px-4">Simpan Profil</button>
            </div>
        </form>

</div>

{{-- Form tersembunyi untuk unggah & hapus portofolio (tombolnya ada di dalam kotak di atas) --}}
<form method="POST" action="{{ route('admin.portofolio.simpan') }}" enctype="multipart/form-data" id="formPortofolio">@csrf</form>
@foreach ($portofolio as $f)
    <form method="POST" action="{{ route('admin.portofolio.hapus', $f) }}" id="hapusPorto{{ $f->id }}" onsubmit="return confirm('Hapus foto ini?')">
        @csrf
        @method('DELETE')
    </form>
@endforeach
@endsection
