<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Isi landing page diatur dari menu Profil Studio
        Schema::table('profil_studio', function (Blueprint $table) {
            $table->string('slogan', 150)->nullable();
            $table->text('tentang')->nullable();
            $table->text('fasilitas')->nullable();          // satu baris satu fasilitas
            $table->string('jam_operasional', 100)->nullable(); // contoh: Setiap hari 08.00–21.00
            $table->unsignedSmallInteger('tahun_berdiri')->nullable();
            $table->unsignedInteger('jumlah_pelanggan')->nullable();  // jumlah pelanggan sebelum memakai sistem
            $table->string('instagram', 150)->nullable();
            $table->string('tiktok', 150)->nullable();
            $table->text('peta')->nullable();               // link / kode sematan Google Maps
            $table->string('foto_sampul')->nullable();
        });

        // Foto portofolio (hasil karya studio)
        Schema::create('portofolio', function (Blueprint $table) {
            $table->id();
            $table->string('foto');
            $table->string('judul', 100)->nullable();
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('portofolio');
        Schema::table('profil_studio', function (Blueprint $table) {
            $table->dropColumn(['slogan', 'tentang', 'fasilitas', 'jam_operasional', 'tahun_berdiri', 'jumlah_pelanggan', 'instagram', 'tiktok', 'peta', 'foto_sampul']);
        });
    }
};
