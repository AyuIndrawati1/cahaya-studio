<?php

use App\Models\Galeri;
use App\Models\Reservasi;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;

// Perintah: php artisan reservasi:batalkan
Artisan::command('reservasi:batalkan', function () {
    $jumlah = Reservasi::batalkanKedaluwarsa();
    $this->info("$jumlah reservasi ditandai Kedaluwarsa (tidak dibayar sampai batas waktu).");
})->purpose('Menandai reservasi online yang tidak dibayar sampai batas waktu menjadi Kedaluwarsa');

// Perintah: php artisan galeri:hapus
Artisan::command('galeri:hapus', function () {
    $daftar = Galeri::whereNotNull('hapus_pada')
        ->where('hapus_pada', '<', now())
        ->where('status_pengerjaan', '!=', 'Dihapus')
        ->get();

    foreach ($daftar as $galeri) {
        Storage::disk('local')->deleteDirectory('galeri/'.$galeri->id);
        $galeri->foto()->delete();
        $galeri->update(['status_pengerjaan' => 'Dihapus', 'pin_hash' => null, 'pin_terenkripsi' => null]);
    }

    $this->info($daftar->count().' galeri dihapus otomatis.');
})->purpose('Menghapus foto galeri yang sudah melewati masa simpan');

// Dijalankan otomatis
Schedule::command('reservasi:batalkan')->everyMinute();
Schedule::command('galeri:hapus')->hourly();
