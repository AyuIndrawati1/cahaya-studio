@extends('layouts.pelanggan')
@section('judul', 'Data Diri')

@section('isi')
@include('pelanggan._langkah', ['aktif' => 'data'])

<div class="text-center mb-2">
    <h4 class="fw-bold mb-0">Data Diri</h4>
    <p class="text-muted small mb-0">Data pemesan diambil dari akunmu. Lengkapi detail sesi foto.</p>
</div>

@if ($errors->any())
    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
@endif

<form method="POST" action="{{ route('pesan.simpan', $paket) }}">
    @csrf
    <input type="hidden" name="tanggal" value="{{ $tanggal }}">
    <input type="hidden" name="jam_mulai" value="{{ $jamMulai }}">
    <input type="hidden" name="durasi" value="{{ $durasi }}">
    @foreach ($tambahanIds as $id)
        <input type="hidden" name="tambahan[]" value="{{ $id }}">
    @endforeach
    @foreach ($temaIds as $id)
        <input type="hidden" name="tema[]" value="{{ $id }}">
    @endforeach
    @foreach ($addonQty as $id => $jumlah)
        <input type="hidden" name="addon[{{ $id }}]" value="{{ $jumlah }}">
    @endforeach

    <div class="row g-3">
        {{-- ===== Data pemesan + detail sesi ===== --}}
        <div class="col-lg-7">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h6 class="fw-bold mb-2">Data Pemesan</h6>
                    <div class="row g-2">
                        <div class="col-md-4">
                            <label class="form-label small mb-1">Nama lengkap</label>
                            <input type="text" class="form-control form-control-sm" style="background:var(--cs-abu)" value="{{ $user->nama }}" readonly>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small mb-1">Email</label>
                            <input type="text" class="form-control form-control-sm" style="background:var(--cs-abu)" value="{{ $user->email }}" readonly>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small mb-1">Nomor WhatsApp</label>
                            <input type="text" class="form-control form-control-sm" style="background:var(--cs-abu)" value="{{ $user->no_wa }}" readonly>
                        </div>
                    </div>
                    <div class="form-text mb-3">Data dapat diubah di menu <a href="{{ route('profil') }}">Profil</a>.</div>

                    <hr class="my-3">

                    <h6 class="fw-bold mb-2">Detail Sesi</h6>
                    <div class="row g-2">
                        <div class="col-md-4">
                            <label class="form-label small mb-1">Jumlah orang</label>
                            <input type="number" name="jumlah_orang" id="jumlahOrang" min="1" max="50" value="{{ old('jumlah_orang', 1) }}" class="form-control @error('jumlah_orang') is-invalid @enderror">
                            @error('jumlah_orang') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <div class="form-text" id="infoOrang">
                                @if ($aturanOrang['maks'])
                                    Maks. {{ $aturanOrang['maks'] }} orang
                                    @if ($aturanOrang['biaya'] > 0)
                                        · lebih: +Rp{{ number_format($aturanOrang['biaya'], 0, ',', '.') }}{{ $aturanOrang['cara'] === 'per_orang' ? '/orang' : '' }}
                                    @endif
                                @endif
                            </div>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label small mb-1">Catatan (opsional)</label>
                            <input type="text" name="catatan" value="{{ old('catatan') }}" class="form-control" placeholder="Kostum, pose, atau permintaan khusus">
                        </div>
                        <div class="col-12">
                            <div class="form-check mt-1">
                                <input class="form-check-input" type="checkbox" name="izin_publikasi" value="1" id="izinPublikasi" {{ old('izin_publikasi') ? 'checked' : '' }}>
                                <label class="form-check-label small" for="izinPublikasi">
                                    Saya mengizinkan hasil foto saya ditampilkan sebagai portofolio Cahaya Studio (opsional).
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ===== Ringkasan + tombol ===== --}}
        <div class="col-lg-5">
            <div class="card shadow-sm h-100">
                <div class="card-body d-flex flex-column">
                    <h6 class="fw-bold mb-2">Ringkasan Pesanan</h6>
                    <div class="d-flex justify-content-between small mb-1"><span>Tanggal</span><b>{{ \Carbon\Carbon::parse($tanggal)->translatedFormat('l, d M Y') }}</b></div>
                    <div class="d-flex justify-content-between small mb-2"><span>Jam</span><b>{{ $jamMulai }}–{{ $jamSelesai }} ({{ $durasi }} menit)</b></div>

                    @foreach ($semuaPaket as $p)
                        <div class="d-flex justify-content-between small mb-1">
                            <span>{{ $p->nama_paket }} <span class="text-muted">· {{ $p->durasi_menit }} mnt</span></span>
                            <span>Rp{{ number_format($p->harga, 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                    @if ($biayaTambahan > 0)
                        <div class="d-flex justify-content-between small mb-1">
                            <span>Tambahan durasi <span class="text-muted">· {{ $tambahMenit }} mnt</span></span>
                            <span>Rp{{ number_format($biayaTambahan, 0, ',', '.') }}</span>
                        </div>
                    @endif

                    @foreach ($tema as $t)
                        <div class="d-flex justify-content-between small mb-1">
                            <span>Tema: {{ $t['tema']->nama }}</span>
                            <span>{{ $t['harga'] > 0 ? 'Rp'.number_format($t['harga'], 0, ',', '.') : 'Gratis' }}</span>
                        </div>
                    @endforeach

                    @foreach ($addon as $a)
                        <div class="d-flex justify-content-between small mb-1">
                            <span>{{ $a['addon']->nama }} <span class="text-muted">× {{ $a['jumlah'] }}</span></span>
                            <span>{{ $a['harga'] > 0 ? 'Rp'.number_format($a['jumlah'] * $a['harga'], 0, ',', '.') : 'Gratis' }}</span>
                        </div>
                    @endforeach

                    @if ($promo)
                        <div class="d-flex justify-content-between small mb-1 text-success">
                            <span><i class="bi bi-tag me-1"></i>{{ $promo->nama }} ({{ $promo->label() }})</span>
                            <span>−Rp{{ number_format($diskon, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    <div class="justify-content-between small mb-1" id="barisOrang" style="display:none">
                        <span id="labelOrang">Tambahan orang</span>
                        <span id="biayaOrang">Rp0</span>
                    </div>

                    <hr class="my-2">
                    <div class="d-flex justify-content-between align-items-center mt-1 p-2 rounded-3" style="background:var(--cs-kuning-muda)">
                        <span class="fw-semibold">Total bayar</span>
                        <span class="fs-4 fw-bold" id="totalAkhir">Rp{{ number_format($total, 0, ',', '.') }}</span>
                    </div>
                    <p class="small text-muted mt-2 mb-3">
                        Bayar dalam <b>{{ $batasMenit }} menit</b> setelah pesanan dibuat; jika lewat, pesanan batal otomatis.
                        {{ \App\Models\Pengaturan::kebijakanBatal() }}
                    </p>

                    <div class="mt-auto">
                        <button class="btn btn-dark w-100 mb-2" id="tombolBayar">Lanjut ke Pembayaran →</button>
                        <a href="{{ $urlKembali }}" class="btn btn-outline-dark w-100">← Kembali ke Tema & Add-on</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
    const DASAR      = {{ (int) ($total - $biayaOrang) }}; // total tanpa biaya kelebihan orang
    const ATURAN     = {!! json_encode($aturanOrang) !!};
    const rupiah = n => 'Rp' + Math.round(n).toLocaleString('id-ID');
    const el = id => document.getElementById(id);
    const INFO_AWAL = el('infoOrang').innerHTML;

    // Hitung ulang total saat jumlah orang diubah
    function hitungOrang() {
        const jumlah = Math.max(1, parseInt(el('jumlahOrang').value || 1));
        let biaya = 0, melebihi = false;
        if (ATURAN.maks && jumlah > ATURAN.maks) {
            if (ATURAN.biaya > 0) {
                const lebih = jumlah - ATURAN.maks;
                biaya = ATURAN.cara === 'sekali' ? ATURAN.biaya : lebih * ATURAN.biaya;
            } else {
                melebihi = true;
            }
        }
        const total = DASAR + biaya;

        el('barisOrang').style.display = biaya > 0 ? 'flex' : 'none';
        el('labelOrang').textContent = `Tambahan orang (${jumlah - (ATURAN.maks || 0)})`;
        el('biayaOrang').textContent = rupiah(biaya);
        el('totalAkhir').textContent = rupiah(total);

        el('jumlahOrang').classList.toggle('is-invalid', melebihi);
        el('tombolBayar').disabled = melebihi;
        el('infoOrang').innerHTML = melebihi ? `<span class="text-danger">Paket ini maksimal ${ATURAN.maks} orang.</span>` : INFO_AWAL;
    }
    el('jumlahOrang').addEventListener('input', hitungOrang);
    hitungOrang();
</script>
@endsection
