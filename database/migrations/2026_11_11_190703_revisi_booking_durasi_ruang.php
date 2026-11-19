<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ===== 1. Ruang studio (Studio 1, 2, 3, ...) =====
        Schema::create('ruang_studio', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 50);
            $table->string('keterangan', 255)->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        $ruangUtama = DB::table('ruang_studio')->insertGetId([
            'nama'       => 'Studio Utama',
            'keterangan' => 'Ruang pemotretan utama',
            'aktif'      => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // ===== 2. Pengaturan (kebijakan yang bisa diubah admin) =====
        Schema::create('pengaturan', function (Blueprint $table) {
            $table->id();
            $table->string('kunci', 50)->unique();
            $table->string('nilai', 255);
            $table->string('keterangan', 255)->nullable();
            $table->timestamps();
        });

        $aturan = [
            ['batas_bayar_menit',           '15',      'Batas waktu pembayaran online (menit)'],
            ['interval_slot_menit',         '15',      'Jarak antar jam mulai (menit)'],
            ['biaya_per_15_menit',          '10000',   'Biaya tambahan setiap 15 menit di atas durasi paket'],
            ['toleransi_tidak_hadir_menit', '15',      'Batas terlambat sebelum dianggap tidak hadir (menit)'],
            ['cara_bayar_gaji',             'bulanan', 'Pembayaran gaji fotografer: bulanan atau per_sesi'],
        ];
        foreach ($aturan as [$kunci, $nilai, $ket]) {
            DB::table('pengaturan')->insert([
                'kunci' => $kunci, 'nilai' => $nilai, 'keterangan' => $ket,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        // ===== 3. Paket: durasi_menit kini berarti durasi MINIMAL =====
        Schema::table('paket', function (Blueprint $table) {
            $table->unsignedTinyInteger('jumlah_tema_gratis')->default(1)->after('durasi_menit');
        });

        // ===== 4. Reservasi: ruang, durasi, rincian biaya, check-in, pembatalan =====
        Schema::table('reservasi', function (Blueprint $table) {
            $table->foreignId('ruang_id')->nullable()->after('paket_id')
                  ->constrained('ruang_studio')->nullOnDelete();
            $table->unsignedSmallInteger('durasi_menit')->nullable()->after('jam_selesai');
            $table->decimal('subtotal', 12, 2)->nullable()->after('sumber');
            $table->decimal('biaya_tambahan', 12, 2)->default(0)->after('subtotal');
            $table->decimal('diskon', 12, 2)->default(0)->after('biaya_tambahan');
            $table->dateTime('checkin_pada')->nullable();
            $table->dateTime('dibatalkan_pada')->nullable();
            $table->string('alasan_batal', 255)->nullable();
            $table->dateTime('difollowup_pada')->nullable();
        });

        // Status dibuat teks bebas agar bisa menampung status baru
        // (Kedaluwarsa, Check-in, Tidak Hadir)
        Schema::table('reservasi', function (Blueprint $table) {
            $table->string('status', 30)->default('Menunggu Pembayaran')->change();
        });

        // Isi data lama ke format baru
        DB::table('reservasi')->update([
            'ruang_id'     => $ruangUtama,
            'durasi_menit' => DB::raw('TIME_TO_SEC(TIMEDIFF(jam_selesai, jam_mulai)) / 60'),
            'subtotal'     => DB::raw('total_harga'),
        ]);

        // ===== 5. Isi pesanan (1 pesanan bisa lebih dari 1 paket) =====
        Schema::create('reservasi_item', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservasi_id')->constrained('reservasi')->cascadeOnDelete();
            $table->foreignId('paket_id')->constrained('paket');
            $table->unsignedSmallInteger('durasi_menit');
            $table->decimal('harga', 12, 2);
            $table->timestamps();
        });

        // Reservasi lama -> masing-masing 1 item paket
        DB::statement("
            INSERT INTO reservasi_item (reservasi_id, paket_id, durasi_menit, harga, created_at, updated_at)
            SELECT r.id, r.paket_id, p.durasi_menit, r.total_harga, NOW(), NOW()
            FROM reservasi r JOIN paket p ON p.id = r.paket_id
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('reservasi_item');

        Schema::table('reservasi', function (Blueprint $table) {
            $table->dropConstrainedForeignId('ruang_id');
            $table->dropColumn(['durasi_menit', 'subtotal', 'biaya_tambahan', 'diskon',
                'checkin_pada', 'dibatalkan_pada', 'alasan_batal', 'difollowup_pada']);
        });

        Schema::table('paket', function (Blueprint $table) {
            $table->dropColumn('jumlah_tema_gratis');
        });

        Schema::dropIfExists('pengaturan');
        Schema::dropIfExists('ruang_studio');
    }
};