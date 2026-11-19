<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservasi', function (Blueprint $table) {
            $table->id();
            $table->string('kode_reservasi', 20)->unique();
            $table->foreignId('pelanggan_id')->constrained('pelanggan');
            $table->foreignId('paket_id')->constrained('paket');
            $table->foreignId('fotografer_id')->nullable()
                  ->constrained('pengguna')->nullOnDelete();
            $table->date('tanggal');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->integer('jumlah_orang')->default(1);
            $table->string('latar', 50)->nullable();
            $table->text('catatan')->nullable();
            $table->string('sumber', 20); // online atau kasir
            $table->decimal('total_harga', 12, 2);
            $table->string('status', 30)->default('Menunggu Pembayaran');
            $table->dateTime('batas_bayar')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservasi');
    }
};