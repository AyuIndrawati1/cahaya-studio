<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cara gaji tiap fotografer
        Schema::table('pengguna', function (Blueprint $table) {
            $table->string('skema_gaji', 20)->default('per_paket')->after('peran');
            $table->decimal('nilai_gaji', 12, 2)->default(0)->after('skema_gaji');
        });

        // Gaji tetap bulanan yang sudah dibayar
        Schema::create('gaji_bulanan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fotografer_id')->constrained('pengguna')->cascadeOnDelete();
            $table->string('periode', 7); // contoh: 2026-11
            $table->decimal('jumlah', 12, 2);
            $table->timestamp('dibayar_pada')->nullable();
            $table->timestamps();
            $table->unique(['fotografer_id', 'periode']);
        });

        // Saklar fitur gaji (1 = aktif)
        if (! DB::table('pengaturan')->where('kunci', 'fitur_gaji')->exists()) {
            DB::table('pengaturan')->insert(['kunci' => 'fitur_gaji', 'nilai' => '1']);
        }
    }

    public function down(): void
    {
        DB::table('pengaturan')->where('kunci', 'fitur_gaji')->delete();
        Schema::dropIfExists('gaji_bulanan');
        Schema::table('pengguna', function (Blueprint $table) {
            $table->dropColumn(['skema_gaji', 'nilai_gaji']);
        });
    }
};
