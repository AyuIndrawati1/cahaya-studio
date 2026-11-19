<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profil_studio', function (Blueprint $table) {
            $table->id();
            $table->string('nama_studio', 100);
            $table->text('alamat')->nullable();
            $table->string('no_kontak', 20)->nullable();
            $table->string('logo', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profil_studio');
    }
};