<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('libur_fotografer', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fotografer_id')->constrained('pengguna')->cascadeOnDelete();
            $table->date('tanggal');
            $table->string('keterangan', 100)->nullable();
            $table->timestamps();

            $table->unique(['fotografer_id', 'tanggal']); // satu fotografer, satu catatan per tanggal
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('libur_fotografer');
    }
};