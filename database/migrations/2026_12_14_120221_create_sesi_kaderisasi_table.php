<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sesi_kaderisasi', function (Blueprint $table) {
            $table->id();

            $table->foreignId('kegiatan_id')
                ->constrained('kegiatan_kaderisasi')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->unsignedInteger('urutan')->default(1);
            $table->enum('kategori_sesi', ['Materi Pokok', 'Materi Khusus', 'Pengayaan', 'Forum / RTL'])
                ->default('Materi Pokok');
            $table->string('judul_sesi', 255);
            $table->unsignedSmallInteger('durasi_menit')->default(90);
            $table->string('pemateri', 255)->nullable();
            $table->dateTime('waktu_mulai')->nullable();
            $table->dateTime('waktu_selesai')->nullable();
            $table->boolean('wajib_hadir')->default(true);

            // Status & kode absensi
            $table->enum('status_absensi', ['Tutup', 'Buka'])->default('Tutup');
            $table->boolean('buka_absensi')->default(false);
            $table->timestamp('dibuka_pada')->nullable();
            $table->string('kode_sesi', 20)->nullable();
            $table->string('kode_absen', 32)->nullable();
            $table->string('qr_token', 64)->nullable();
            $table->unsignedSmallInteger('toleransi_menit')->default(15);
            $table->text('catatan')->nullable();

            $table->timestamps();

            $table->unique(['kegiatan_id', 'urutan'], 'sesi_kader_kegiatan_urutan_uniq');
            $table->index(['kegiatan_id', 'status_absensi'], 'sesi_kader_kegiatan_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sesi_kaderisasi');
    }
};
