<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Aturan per paket
        Schema::table('paket', function (Blueprint $table) {
            $table->unsignedSmallInteger('maks_orang')->nullable();            // kosong = tidak dibatasi
            $table->decimal('biaya_lebih_orang', 12, 2)->default(0);           // 0 = tidak boleh melebihi maks_orang
            $table->string('cara_lebih_orang', 10)->default('per_orang');      // per_orang / sekali
            $table->boolean('butuh_fotografer')->default(true);                // Self Studio = false
        });

        // Tema yang boleh dipilih untuk setiap paket (kosong = semua tema boleh)
        Schema::create('paket_tema', function (Blueprint $table) {
            $table->foreignId('paket_id')->constrained('paket')->cascadeOnDelete();
            $table->foreignId('tema_id')->constrained('tema')->cascadeOnDelete();
            $table->primary(['paket_id', 'tema_id']);
        });

        // Rincian tambahan di reservasi
        Schema::table('reservasi', function (Blueprint $table) {
            $table->decimal('biaya_orang', 12, 2)->default(0)->after('biaya_addon'); // biaya kelebihan orang
            $table->boolean('izin_publikasi')->default(false);                       // izin foto untuk portofolio
        });
    }

    public function down(): void
    {
        Schema::table('reservasi', function (Blueprint $table) {
            $table->dropColumn(['biaya_orang', 'izin_publikasi']);
        });
        Schema::dropIfExists('paket_tema');
        Schema::table('paket', function (Blueprint $table) {
            $table->dropColumn(['maks_orang', 'biaya_lebih_orang', 'cara_lebih_orang', 'butuh_fotografer']);
        });
    }
};
