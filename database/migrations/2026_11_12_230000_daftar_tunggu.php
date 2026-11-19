<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Daftar tunggu: pelanggan yang menginginkan jadwal yang sedang penuh
        Schema::create('daftar_tunggu', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pelanggan_id')->constrained('pelanggan')->cascadeOnDelete();
            $table->foreignId('paket_id')->constrained('paket');
            $table->date('tanggal');
            $table->time('jam')->nullable();            // jam yang diinginkan (kosong = jam berapa saja)
            $table->string('status', 20)->default('Menunggu'); // Menunggu / Dihubungi / Selesai / Batal
            $table->timestamp('dihubungi_pada')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daftar_tunggu');
    }
};
