<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Promo / diskon musiman (otomatis berlaku pada periodenya)
        Schema::create('promo', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 80);
            $table->string('keterangan', 150)->nullable();
            $table->string('jenis', 10)->default('persen');   // persen / nominal
            $table->decimal('nilai', 12, 2);                   // 10 (=10%) atau 15000
            $table->json('kategori')->nullable();              // daftar kategori paket, kosong = semua paket
            $table->date('mulai');
            $table->date('selesai');
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::table('reservasi', function (Blueprint $table) {
            $table->foreignId('promo_id')->nullable()->constrained('promo')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('reservasi', function (Blueprint $table) {
            $table->dropConstrainedForeignId('promo_id');
        });
        Schema::dropIfExists('promo');
    }
};
