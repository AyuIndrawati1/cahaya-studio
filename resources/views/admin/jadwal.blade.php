@extends('layouts.admin')
@section('judul', 'Jadwal Operasional')

@php
    // Data untuk kalender (disiapkan di sini agar aman dipakai @json)
    $urlData   = route('admin.jadwal.data');
    $urlCari   = route('admin.jadwal.cari');
    $urlHapus  = route('admin.jadwal.libur.hapus', '__ID__');
    $hariIni   = today()->toDateString();
    $petaLibur = $libur->mapWithKeys(fn ($l) => [
        $l->tanggal->toDateString() => ['id' => $l->id, 'ket' => $l->keterangan],
    ]);
@endphp

@section('isi')
{{-- ===== Ukuran kalender dibuat ringkas ===== --}}
<style>
    #kalender { font-size: .8rem; }
    #kalender .fc-toolbar-title { font-size: 1.1rem; font-weight: 600; }
    #kalender .fc-button { padding: .2rem .55rem; font-size: .8rem; text-transform: capitalize; }
    #kalender .fc-timegrid-slot { height: 1.6rem; }
    #kalender .fc-event { font-size: .75rem; }
    @media (max-width: 767.98px) {
        #kalender .fc-toolbar-title { font-size: .95rem; }
        #kalender .fc-header-toolbar { gap: .4rem; }
    }
</style>

@if ($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

{{-- ===== Baris atas: cari kode + atur jam buka ===== --}}
<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
    <div class="input-group" style="max-width:360px">
        <input type="text" id="cariKode" class="form-control" placeholder="Cari kode reservasi, mis. CS-0005">
        <button class="btn btn-dark" id="tombolCari">Cari</button>
    </div>
    <div class="d-flex flex-wrap gap-2 align-items-center small">
        <span class="badge" style="background:#0d6efd">Terbooking</span>
        <span class="badge text-dark" style="background:#ffc107">Menunggu bayar</span>
        <span class="badge" style="background:#198754">Selesai</span>
        <span class="badge text-dark border" style="background:#f8d7da">Libur</span>
        <button class="btn btn-outline-dark btn-sm ms-sm-2 text-nowrap" data-bs-toggle="modal" data-bs-target="#popupJam">Atur Jam Buka</button>
    </div>
</div>
<div id="pesanCari" class="small mb-2"></div>

{{-- ===== Kalender ===== --}}
<div class="card shadow-sm">
    <div class="card-body">
        <div id="kalender"></div>
        <p class="small text-muted mt-2 mb-0">
            Area abu-abu = di luar jam operasional. Klik kotak reservasi untuk melihat detail.
            Klik sebuah <b>tanggal</b> untuk menjadikannya hari libur (atau membatalkan libur).
        </p>
    </div>
</div>

{{-- ===== Pop up: Atur Jam Buka ===== --}}
<div class="modal fade" id="popupJam" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form method="POST" action="{{ route('admin.jadwal.perbarui') }}" class="modal-content">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title">Atur Jam Buka Mingguan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <table class="table tabel-hp table-bordered align-middle small mb-0">
                    <thead class="table-light">
                        <tr><th>Hari</th><th>Buka</th><th>Tutup</th><th class="text-center">Libur rutin</th></tr>
                    </thead>
                    <tbody>
                    @foreach ($jadwal as $j)
                        @php($isLibur = old("jadwal.$j->id.libur", $j->libur))
                        <tr>
                            <td class="fw-semibold">{{ $j->hari }}</td>
                            <td><input type="time" name="jadwal[{{ $j->id }}][jam_buka]" value="{{ old("jadwal.$j->id.jam_buka", substr($j->jam_buka, 0, 5)) }}" class="form-control form-control-sm"></td>
                            <td><input type="time" name="jadwal[{{ $j->id }}][jam_tutup]" value="{{ old("jadwal.$j->id.jam_tutup", substr($j->jam_tutup, 0, 5)) }}" class="form-control form-control-sm"></td>
                            <td class="text-center"><input type="checkbox" name="jadwal[{{ $j->id }}][libur]" value="1" class="form-check-input" {{ $isLibur ? 'checked' : '' }}></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-dark" data-bs-dismiss="modal">Batal</button>
                <button class="btn btn-dark">Simpan Jadwal</button>
            </div>
        </form>
    </div>
</div>

{{-- ===== Pop up: Tanggal Libur (muncul saat tanggal diklik) ===== --}}
<div class="modal fade" id="popupLibur" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="judulLibur">Tanggal Libur</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            {{-- Jika tanggal belum libur: formulir tambah --}}
            <form method="POST" action="{{ route('admin.jadwal.libur.simpan') }}" id="formTambahLibur">
                @csrf
                <div class="modal-body">
                    <input type="hidden" name="tanggal" id="liburTanggal">
                    <p class="mb-2">Jadikan tanggal ini <b>hari libur</b>? Pelanggan dan kasir tidak bisa memesan jadwal di tanggal ini.</p>
                    <label class="form-label small fw-semibold">Keterangan</label>
                    <input type="text" name="keterangan" class="form-control" placeholder="Hari raya / acara keluarga">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-dark" data-bs-dismiss="modal">Batal</button>
                    <button class="btn btn-danger">Jadikan Libur</button>
                </div>
            </form>

            {{-- Jika tanggal sudah libur: batalkan libur --}}
            <form method="POST" action="" id="formHapusLibur">
                @csrf
                @method('DELETE')
                <div class="modal-body">
                    <p class="mb-1">Tanggal ini tercatat sebagai <b>hari libur</b>.</p>
                    <p class="text-muted small mb-0" id="ketLibur"></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-dark" data-bs-dismiss="modal">Tutup</button>
                    <button class="btn btn-outline-danger">Batalkan Libur</button>
                </div>
            </form>

            {{-- Jika tanggal sudah lewat --}}
            <div id="infoLewat" class="modal-body">
                <p class="mb-0 text-muted">Tanggal yang sudah lewat tidak bisa dijadikan hari libur.</p>
            </div>
        </div>
    </div>
</div>

{{-- ===== FullCalendar (tampilan ala Google Calendar) ===== --}}
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@fullcalendar/core@6.1.15/locales-all.global.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const urlData   = @json($urlData);
    const urlCari   = @json($urlCari);
    const urlHapus  = @json($urlHapus);
    const hariIni   = @json($hariIni);
    const petaLibur = @json($petaLibur);
    const jamKerja  = @json($jamKerja);
    const jamAwal   = @json($jamAwal);
    const jamAkhir  = @json($jamAkhir);
    let sorotId = null;

    // Di HP layar sempit: tampil per hari, tombol pilihan tampilan dipindah ke bawah
    const layarHp = window.innerWidth < 768;

    const kalender = new FullCalendar.Calendar(document.getElementById('kalender'), {
        locale: 'id',
        initialView: layarHp ? 'timeGridDay' : 'timeGridWeek',
        headerToolbar: layarHp
            ? { left: 'prev,next', center: 'title', right: 'today' }
            : { left: 'prev,next today', center: 'title', right: 'dayGridMonth,timeGridWeek,timeGridDay,listWeek' },
        footerToolbar: layarHp ? { center: 'dayGridMonth,timeGridDay,listWeek' } : false,
        buttonText: { today: 'Hari ini', month: 'Bulan', week: 'Minggu', day: 'Hari', list: 'Daftar' },
        noEventsText: 'Tidak ada reservasi pada rentang ini.',
        slotMinTime: jamAwal,
        slotMaxTime: jamAkhir,
        slotDuration: '00:30:00',
        slotLabelInterval: '01:00',
        allDayText: 'Libur',
        businessHours: jamKerja,
        nowIndicator: true,
        height: layarHp ? Math.max(520, window.innerHeight - 200) : window.innerHeight - 230,
        expandRows: true,
        events: urlData,

        // Info tambahan saat kursor di atas kotak reservasi
        eventDidMount(info) {
            const p = info.event.extendedProps;
            if (p.kode) {
                info.el.title = `${p.kode}\nPelanggan: ${p.pelanggan}\nFotografer: ${p.fotografer}\nStatus: ${p.status}`;
            }
            if (sorotId && info.event.id === String(sorotId)) {
                info.el.style.outline = '3px solid #dc3545';
                info.el.style.boxShadow = '0 0 12px #dc3545';
            }
        },

        // Klik tanggal -> pop up hari libur
        dateClick(info) {
            bukaPopupLibur(info.dateStr.substring(0, 10));
        },
    });
    kalender.render();

    // ===== Pop up libur =====
    function bukaPopupLibur(tgl) {
        const libur = petaLibur[tgl];
        const lewat = tgl < hariIni;
        document.getElementById('judulLibur').textContent = 'Tanggal ' + tgl.split('-').reverse().join('/');
        document.getElementById('formTambahLibur').style.display = (!libur && !lewat) ? 'block' : 'none';
        document.getElementById('formHapusLibur').style.display  = libur ? 'block' : 'none';
        document.getElementById('infoLewat').style.display       = (!libur && lewat) ? 'block' : 'none';
        document.getElementById('liburTanggal').value = tgl;
        if (libur) {
            document.getElementById('formHapusLibur').action = urlHapus.replace('__ID__', libur.id);
            document.getElementById('ketLibur').textContent = 'Keterangan: ' + (libur.ket ?? '-');
        }
        bootstrap.Modal.getOrCreateInstance(document.getElementById('popupLibur')).show();
    }

    // ===== Cari kode reservasi =====
    async function cari() {
        const kode  = document.getElementById('cariKode').value.trim();
        const pesan = document.getElementById('pesanCari');
        if (!kode) return;

        const res  = await fetch(`${urlCari}?kode=${encodeURIComponent(kode)}`, { headers: { 'Accept': 'application/json' } });
        const data = await res.json();

        if (!res.ok) {
            pesan.innerHTML = `<span class="text-danger">${data.pesan}</span>`;
            return;
        }
        sorotId = data.id;
        pesan.innerHTML = `<span class="text-success">Ditemukan: ${kode.toUpperCase()} pada ${data.tanggal.split('-').reverse().join('/')} pukul ${data.jam} (${data.status}). Jadwalnya disorot merah.</span>`;
        kalender.changeView('timeGridDay', data.tanggal);
        kalender.refetchEvents();
    }
    document.getElementById('tombolCari').addEventListener('click', cari);
    document.getElementById('cariKode').addEventListener('keydown', e => { if (e.key === 'Enter') cari(); });

    // Buka ulang pop up Jam Buka jika isian salah
    @if (session('bukaPopup') === 'popupJam')
        bootstrap.Modal.getOrCreateInstance(document.getElementById('popupJam')).show();
    @endif
});
</script>
@endsection