<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservasi_id')->constrained('reservasi')->cascadeOnDelete();
            $table->foreignId('admin_id')->nullable()
                  ->constrained('pengguna')->nullOnDelete();
            $table->string('kanal', 10); // online atau kasir
            $table->string('metode', 30)->nullable();
            $table->string('order_id', 50)->nullable()->unique();
            $table->string('snap_token', 255)->nullable();
            $table->decimal('jumlah', 12, 2);
            $table->string('status', 20)->default('Menunggu');
            $table->dateTime('dibayar_pada')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
    }
};