<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Gaji fotografer untuk setiap paket (per pemotretan)
        Schema::table('paket', function (Blueprint $table) {
            $table->decimal('gaji_fotografer', 12, 2)->default(0)->after('harga');
        });

        // Gaji yang tercatat saat sesi selesai + kapan dibayarkan
        Schema::table('reservasi', function (Blueprint $table) {
            $table->decimal('gaji', 12, 2)->nullable()->after('total_harga');
            $table->dateTime('gaji_dibayar_pada')->nullable()->after('gaji');
        });
    }

    public function down(): void
    {
        Schema::table('reservasi', function (Blueprint $table) {
            $table->dropColumn(['gaji', 'gaji_dibayar_pada']);
        });
        Schema::table('paket', function (Blueprint $table) {
            $table->dropColumn('gaji_fotografer');
        });
    }
};