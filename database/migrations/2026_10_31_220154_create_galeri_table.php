<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('galeri', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservasi_id')->unique()
                  ->constrained('reservasi')->cascadeOnDelete();
            $table->string('token', 64)->unique();
            $table->string('pin_hash', 255)->nullable();
            $table->string('status_pengerjaan', 20)->default('Diproses');
            $table->dateTime('aktif_sampai')->nullable();
            $table->dateTime('hapus_pada')->nullable();
            $table->integer('percobaan_gagal')->default(0);
            $table->dateTime('terkunci_sampai')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('galeri');
    }
};