<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kegiatan_kaderisasi', function (Blueprint $table) {
            $table->id();

            $table->foreignId('rayon_id')
                ->nullable()
                ->constrained('rayon')
                ->cascadeOnUpdate()
                ->nullOnDelete();

            $table->string('nama_kegiatan', 200);
            $table->string('slug', 220)->unique();
            $table->text('deskripsi')->nullable();
            $table->string('poster', 255)->nullable();

            $table->enum('jenis_kaderisasi', ['Formal', 'Informal', 'Nonformal'])->default('Formal');
            $table->enum('jenjang', ['Mapaba', 'PKD', 'PKL', 'PKN', 'Lainnya'])->default('Mapaba');
            $table->string('syarat_jenjang', 30)->nullable();
            $table->string('kategori_materi_khusus', 180)->nullable();

            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->string('lokasi', 200)->nullable();
            $table->string('kontak_panitia', 100)->nullable();

            $table->enum('status_kegiatan', ['Draft', 'Aktif', 'Selesai', 'Dibatalkan'])->default('Draft');
            $table->boolean('buka_pendaftaran')->default(false);
            $table->timestamp('pendaftaran_dibuka_pada')->nullable();
            $table->timestamp('pendaftaran_ditutup_pada')->nullable();
            $table->unsignedInteger('kuota')->nullable();
            $table->unsignedInteger('biaya')->default(0);

            $table->unsignedTinyInteger('min_persen_kehadiran')->default(80);
            $table->json('komponen_penilaian')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['jenis_kaderisasi', 'jenjang', 'status_kegiatan'], 'keg_kader_jenis_jenjang_status_idx');
            $table->index(['buka_pendaftaran', 'status_kegiatan'], 'keg_kader_buka_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kegiatan_kaderisasi');
    }
};
