<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\GajiController as AdminGajiController;
use App\Http\Controllers\Admin\GaleriController as AdminGaleriController;
use App\Http\Controllers\Admin\JadwalController as AdminJadwalController;
use App\Http\Controllers\Admin\LaporanKeuanganController as AdminLaporanKeuanganController;
use App\Http\Controllers\Admin\PaketController as AdminPaketController;
use App\Http\Controllers\Admin\PembayaranController as AdminPembayaranController;
use App\Http\Controllers\Admin\PengaturanController as AdminPengaturanController;
use App\Http\Controllers\Admin\PenggunaController as AdminPenggunaController;
use App\Http\Controllers\Admin\ProfilStudioController as AdminProfilStudioController;
use App\Http\Controllers\Admin\PromoController as AdminPromoController;
use App\Http\Controllers\Admin\RegistrasiController as AdminRegistrasiController;
use App\Http\Controllers\Admin\ReservasiController as AdminReservasiController;
use App\Http\Controllers\Admin\TemaAddonController as AdminTemaAddonController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DaftarTungguController;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\Fotografer\GajiController as FotograferGajiController;
use App\Http\Controllers\Fotografer\TugasController as FotograferTugasController;
use App\Http\Controllers\Fotografer\UnggahController as FotograferUnggahController;
use App\Http\Controllers\FotoController;
use App\Http\Controllers\GaleriController;
use App\Http\Controllers\PaketController;
use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\PemesananController;
use App\Http\Controllers\PesananController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\RegistrasiController;
use App\Http\Controllers\SlotController;
use Illuminate\Support\Facades\Route;

// ===== Halaman umum =====
Route::get('/', [BerandaController::class, 'index'])->name('beranda');
Route::get('/paket', [PaketController::class, 'index'])->name('paket.index');

// ===== Login dan Daftar (hanya untuk yang belum masuk) =====
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'formMasuk'])->name('masuk');
    Route::post('/masuk', [AuthController::class, 'masuk'])->name('masuk.proses');

    Route::get('/daftar', [RegistrasiController::class, 'formDaftar'])->name('daftar');
    Route::post('/daftar', [RegistrasiController::class, 'daftar'])->name('daftar.proses');

    Route::get('/admin/masuk', [AuthController::class, 'formMasukAdmin'])->name('admin.masuk');
    Route::post('/admin/masuk', [AuthController::class, 'masukAdmin'])->name('admin.masuk.proses');
});

Route::post('/keluar', [AuthController::class, 'keluar'])->middleware('auth')->name('keluar');

// Pengecek jam kosong (dipakai registrasi & pemesanan online)
Route::get('/slot', [SlotController::class, 'index'])->middleware('auth')->name('slot');

// Menampilkan foto privat (admin & fotografer yang bertugas)
Route::get('/foto/{foto}', [FotoController::class, 'lihat'])->middleware('auth')->name('foto.lihat');

// Notifikasi otomatis dari Midtrans (tanpa login, keaslian dicek lewat tanda tangan)
Route::post('/midtrans/notifikasi', [PembayaranController::class, 'notifikasi'])->name('midtrans.notifikasi');

// ===== Halaman Pelanggan (wajib login) =====
Route::middleware(['auth', 'peran:Pelanggan'])->group(function () {
    Route::get('/profil', [ProfilController::class, 'edit'])->name('profil');
    Route::put('/profil', [ProfilController::class, 'update'])->name('profil.update');
    Route::put('/profil/password', [ProfilController::class, 'ubahPassword'])->name('profil.password');

    // Pesanan Saya
    Route::get('/pesanan', [PesananController::class, 'index'])->name('pesanan.index');

    // Daftar tunggu (jadwal penuh)
    Route::post('/daftar-tunggu', [DaftarTungguController::class, 'simpan'])->name('daftar-tunggu.simpan');
    Route::patch('/daftar-tunggu/{daftarTunggu}/batal', [DaftarTungguController::class, 'batal'])->name('daftar-tunggu.batal');

    // Galeri Digital Privat: hanya dari akun pemilik + PIN (PIN tampil di menu Galeri Foto)
    Route::get('/galeri', [GaleriController::class, 'index'])->name('galeri.index');
    Route::post('/galeri/keluar', [GaleriController::class, 'keluar'])->name('galeri.keluar');
    Route::get('/galeri/{galeri}', [GaleriController::class, 'show'])->whereNumber('galeri')->name('galeri.show');
    Route::get('/galeri/{galeri}/pin', [GaleriController::class, 'formPin'])->name('galeri.pin');
    Route::post('/galeri/{galeri}/pin', [GaleriController::class, 'cekPin'])->middleware('throttle:10,1')->name('galeri.pin.cek');
    Route::get('/galeri/{galeri}/foto/{foto}', [GaleriController::class, 'foto'])->name('galeri.foto');
    Route::get('/galeri/{galeri}/unduh/{foto}', [GaleriController::class, 'unduh'])->name('galeri.unduh');

    // Pemesanan online: Pilih Jadwal -> Tema & Add-on -> Data Diri -> simpan
    Route::get('/pesan/{paket}', [PemesananController::class, 'pilihJadwal'])->name('pesan.jadwal');
    Route::get('/pesan/{paket}/tema', [PemesananController::class, 'temaAddon'])->name('pesan.tema');
    Route::get('/pesan/{paket}/data-diri', [PemesananController::class, 'dataDiri'])->name('pesan.data');
    Route::post('/pesan/{paket}', [PemesananController::class, 'simpan'])->name('pesan.simpan');

    // Pembayaran online (Midtrans)
    Route::get('/bayar/{reservasi}', [PembayaranController::class, 'show'])->name('bayar.show');
    Route::post('/bayar/{reservasi}/token', [PembayaranController::class, 'token'])->name('bayar.token');
    Route::get('/bayar/{reservasi}/cek', [PembayaranController::class, 'cek'])->name('bayar.cek');
    Route::get('/bayar/{reservasi}/bukti', [PembayaranController::class, 'invoice'])->name('bayar.invoice');
    Route::post('/bayar/{reservasi}/batal', [PembayaranController::class, 'batal'])->name('bayar.batal');
});

// ===== Halaman Admin =====
Route::middleware(['auth', 'peran:Admin'])->prefix('admin')->name('admin.')->group(function () {
    // Dashboard
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    // Registrasi (pelanggan yang datang langsung + akun otomatis)
    Route::get('/registrasi', [AdminRegistrasiController::class, 'index'])->name('registrasi.index');
    Route::post('/registrasi', [AdminRegistrasiController::class, 'simpan'])->name('registrasi.simpan');
    Route::get('/registrasi/nota/{reservasi}', [AdminRegistrasiController::class, 'nota'])->name('registrasi.nota');

    // Kelola Reservasi
    Route::get('/reservasi', [AdminReservasiController::class, 'index'])->name('reservasi.index');
    Route::get('/reservasi/{reservasi}', [AdminReservasiController::class, 'detail'])->name('reservasi.detail');
    Route::patch('/reservasi/{reservasi}/fotografer', [AdminReservasiController::class, 'tugaskan'])->name('reservasi.tugaskan');
    Route::patch('/reservasi/{reservasi}/status', [AdminReservasiController::class, 'ubahStatus'])->name('reservasi.status');
    Route::put('/reservasi/{reservasi}/jadwal', [AdminReservasiController::class, 'jadwalUlang'])->name('reservasi.jadwal-ulang');
    Route::patch('/reservasi/{reservasi}/ganti-paket', [AdminReservasiController::class, 'gantiPaket'])->name('reservasi.ganti-paket');
    Route::patch('/reservasi/{reservasi}/checkin', [AdminReservasiController::class, 'checkin'])->name('reservasi.checkin');
    Route::post('/reservasi/{reservasi}/lunasi', [AdminReservasiController::class, 'lunasi'])->name('reservasi.lunasi');
    Route::patch('/reservasi/{reservasi}/tidak-hadir', [AdminReservasiController::class, 'tidakHadir'])->name('reservasi.tidak-hadir');
    Route::patch('/reservasi/{reservasi}/batalkan', [AdminReservasiController::class, 'batalkan'])->name('reservasi.batalkan');
    Route::patch('/reservasi/{reservasi}/kembalikan', [AdminReservasiController::class, 'kembalikan'])->name('reservasi.kembalikan');
    Route::patch('/reservasi/{reservasi}/followup', [AdminReservasiController::class, 'followup'])->name('reservasi.followup');
    Route::patch('/daftar-tunggu/{daftarTunggu}/status', [AdminReservasiController::class, 'statusTunggu'])->name('daftar-tunggu.status');
    Route::get('/fotografer-tersedia', [AdminReservasiController::class, 'fotograferTersedia'])->name('fotografer.tersedia');

    // Data Pembayaran
    Route::get('/pembayaran', [AdminPembayaranController::class, 'index'])->name('pembayaran.index');

    // Galeri Digital Privat
    Route::get('/galeri', [AdminGaleriController::class, 'index'])->name('galeri.index');
    Route::post('/galeri/{galeri}/kirim', [AdminGaleriController::class, 'kirim'])->name('galeri.kirim');
    Route::get('/galeri/{galeri}/akses', [AdminGaleriController::class, 'akses'])->name('galeri.akses');
    Route::post('/galeri/{galeri}/perpanjang', [AdminGaleriController::class, 'perpanjang'])->name('galeri.perpanjang');

    // Gaji Fotografer
    Route::get('/gaji', [AdminGajiController::class, 'index'])->name('gaji.index');
    Route::post('/gaji/bayar', [AdminGajiController::class, 'bayar'])->name('gaji.bayar');
    Route::put('/gaji/tarif', [AdminGajiController::class, 'aturTarif'])->name('gaji.tarif');
    Route::put('/gaji/skema', [AdminGajiController::class, 'aturSkema'])->name('gaji.skema');
    Route::patch('/gaji/fitur', [AdminGajiController::class, 'ubahFitur'])->name('gaji.fitur');

    // Laporan Keuangan
    Route::get('/laporan-keuangan', [AdminLaporanKeuanganController::class, 'index'])->name('laporan-keuangan.index');
    Route::get('/laporan-keuangan/cetak', [AdminLaporanKeuanganController::class, 'cetak'])->name('laporan-keuangan.cetak');
    Route::get('/laporan-keuangan/excel', [AdminLaporanKeuanganController::class, 'excel'])->name('laporan-keuangan.excel');

    // Kelola Paket Layanan
    Route::get('/paket', [AdminPaketController::class, 'index'])->name('paket.index');
    Route::post('/paket', [AdminPaketController::class, 'simpan'])->name('paket.simpan');
    Route::put('/paket/{paket}', [AdminPaketController::class, 'perbarui'])->name('paket.perbarui');
    Route::patch('/paket/{paket}/status', [AdminPaketController::class, 'ubahStatus'])->name('paket.status');

    // Tema / Background & Add-on
    Route::get('/tema-addon', [AdminTemaAddonController::class, 'index'])->name('tema-addon.index');
    Route::post('/tema', [AdminTemaAddonController::class, 'simpanTema'])->name('tema.simpan');
    Route::put('/tema/{tema}', [AdminTemaAddonController::class, 'perbaruiTema'])->name('tema.perbarui');
    Route::patch('/tema/{tema}/status', [AdminTemaAddonController::class, 'statusTema'])->name('tema.status');
    Route::post('/addon', [AdminTemaAddonController::class, 'simpanAddon'])->name('addon.simpan');
    Route::put('/addon/{addon}', [AdminTemaAddonController::class, 'perbaruiAddon'])->name('addon.perbarui');
    Route::patch('/addon/{addon}/status', [AdminTemaAddonController::class, 'statusAddon'])->name('addon.status');

    // Promo / diskon musiman
    Route::get('/promo', [AdminPromoController::class, 'index'])->name('promo.index');
    Route::post('/promo', [AdminPromoController::class, 'simpan'])->name('promo.simpan');
    Route::put('/promo/{promo}', [AdminPromoController::class, 'perbarui'])->name('promo.perbarui');
    Route::patch('/promo/{promo}/status', [AdminPromoController::class, 'status'])->name('promo.status');

    // Jadwal Operasional dan Tanggal Libur
    Route::get('/jadwal', [AdminJadwalController::class, 'index'])->name('jadwal.index');
    Route::get('/jadwal/data', [AdminJadwalController::class, 'data'])->name('jadwal.data');
    Route::get('/jadwal/cari', [AdminJadwalController::class, 'cari'])->name('jadwal.cari');
    Route::put('/jadwal', [AdminJadwalController::class, 'perbaruiJadwal'])->name('jadwal.perbarui');
    Route::post('/jadwal/libur', [AdminJadwalController::class, 'simpanLibur'])->name('jadwal.libur.simpan');
    Route::delete('/jadwal/libur/{tanggalLibur}', [AdminJadwalController::class, 'hapusLibur'])->name('jadwal.libur.hapus');

    // Kelola Pengguna
    Route::get('/pengguna', [AdminPenggunaController::class, 'index'])->name('pengguna.index');
    Route::post('/pengguna', [AdminPenggunaController::class, 'simpan'])->name('pengguna.simpan');
    Route::put('/pengguna/{pengguna}', [AdminPenggunaController::class, 'perbarui'])->name('pengguna.perbarui');
    Route::patch('/pengguna/{pengguna}/status', [AdminPenggunaController::class, 'ubahStatus'])->name('pengguna.status');
    Route::delete('/pengguna/{pengguna}', [AdminPenggunaController::class, 'hapus'])->name('pengguna.hapus');
    Route::post('/pengguna/{pengguna}/libur', [AdminPenggunaController::class, 'simpanLibur'])->name('pengguna.libur.simpan');
    Route::delete('/pengguna/libur/{libur}', [AdminPenggunaController::class, 'hapusLibur'])->name('pengguna.libur.hapus');

    // Profil Studio + Portofolio (isi landing page)
    Route::get('/profil-studio', [AdminProfilStudioController::class, 'edit'])->name('profil-studio.edit');
    Route::put('/profil-studio', [AdminProfilStudioController::class, 'perbarui'])->name('profil-studio.perbarui');

    // Pengaturan Sistem
    Route::get('/pengaturan', [AdminPengaturanController::class, 'index'])->name('pengaturan.index');
    Route::put('/pengaturan', [AdminPengaturanController::class, 'simpan'])->name('pengaturan.simpan');
    Route::post('/portofolio', [AdminProfilStudioController::class, 'simpanPortofolio'])->name('portofolio.simpan');
    Route::delete('/portofolio/{portofolio}', [AdminProfilStudioController::class, 'hapusPortofolio'])->name('portofolio.hapus');
});

// ===== Halaman Fotografer =====
Route::middleware(['auth', 'peran:Fotografer'])->prefix('fotografer')->name('fotografer.')->group(function () {
    // Jadwal Tugas
    Route::get('/jadwal', [FotograferTugasController::class, 'index'])->name('jadwal');
    Route::patch('/jadwal/{reservasi}/selesai', [FotograferTugasController::class, 'selesai'])->name('jadwal.selesai');

    // Unggah Hasil Foto
    Route::get('/unggah', [FotograferUnggahController::class, 'index'])->name('unggah.index');
    Route::get('/unggah/{reservasi}', [FotograferUnggahController::class, 'form'])->name('unggah.form');
    Route::post('/unggah/{reservasi}', [FotograferUnggahController::class, 'simpan'])->name('unggah.simpan');
    Route::post('/unggah/{reservasi}/siap', [FotograferUnggahController::class, 'siap'])->name('unggah.siap');
    Route::delete('/foto/{foto}', [FotograferUnggahController::class, 'hapus'])->name('foto.hapus');

    // Gaji Saya
    Route::get('/gaji', [FotograferGajiController::class, 'index'])->name('gaji');
});
