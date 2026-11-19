<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Master tema / background (dengan foto contoh)
        Schema::create('tema', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 60);
            $table->string('foto')->nullable();
            $table->string('keterangan', 150)->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        // Master add-on (cetak foto, bingkai, tambah orang, dll.)
        Schema::create('addon', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 80);
            $table->decimal('harga', 12, 2);
            $table->string('satuan', 20)->default('pcs');
            $table->string('keterangan', 150)->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        // Tema yang dipilih pada satu reservasi (bisa lebih dari satu)
        Schema::create('reservasi_tema', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservasi_id')->constrained('reservasi')->cascadeOnDelete();
            $table->foreignId('tema_id')->constrained('tema');
            $table->decimal('harga', 12, 2)->default(0); // 0 = gratis (jatah paket)
            $table->timestamps();
            $table->unique(['reservasi_id', 'tema_id']);
        });

        // Add-on yang dipilih pada satu reservasi
        Schema::create('reservasi_addon', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservasi_id')->constrained('reservasi')->cascadeOnDelete();
            $table->foreignId('addon_id')->constrained('addon');
            $table->unsignedInteger('jumlah');
            $table->decimal('harga', 12, 2); // harga satuan saat dipesan
            $table->timestamps();
        });

        // Rincian biaya di reservasi
        Schema::table('reservasi', function (Blueprint $table) {
            $table->decimal('biaya_tema', 12, 2)->default(0)->after('biaya_tambahan');
            $table->decimal('biaya_addon', 12, 2)->default(0)->after('biaya_tema');
        });

        // Setiap paket minimal dapat 1 tema gratis
        DB::table('paket')
            ->where(fn ($q) => $q->whereNull('jumlah_tema_gratis')->orWhere('jumlah_tema_gratis', 0))
            ->update(['jumlah_tema_gratis' => 1]);
    }

    public function down(): void
    {
        Schema::table('reservasi', function (Blueprint $table) {
            $table->dropColumn(['biaya_tema', 'biaya_addon']);
        });
        Schema::dropIfExists('reservasi_addon');
        Schema::dropIfExists('reservasi_tema');
        Schema::dropIfExists('addon');
        Schema::dropIfExists('tema');
    }
};