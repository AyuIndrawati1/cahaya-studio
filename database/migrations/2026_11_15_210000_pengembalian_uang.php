<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Uang yang dikembalikan saat pesanan batal / pelanggan tidak hadir
        Schema::table('reservasi', function (Blueprint $table) {
            $table->decimal('pengembalian', 12, 2)->default(0)->after('total_harga');
            $table->timestamp('dikembalikan_pada')->nullable()->after('pengembalian');
        });

        // Pengembalian uang 50% saat batal / tidak hadir
        if (! DB::table('pengaturan')->where('kunci', 'pengembalian_persen')->exists()) {
            DB::table('pengaturan')->insert(['kunci' => 'pengembalian_persen', 'nilai' => '50']);
        }
    }

    public function down(): void
    {
        Schema::table('reservasi', function (Blueprint $table) {
            $table->dropColumn(['pengembalian', 'dikembalikan_pada']);
        });
        DB::table('pengaturan')->where('kunci', 'pengembalian_persen')->delete();
    }
};
