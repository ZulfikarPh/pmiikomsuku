<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('peserta_kaderisasi', function (Blueprint $table) {
            $table->id();

            $table->foreignId('kegiatan_id')
                ->constrained('kegiatan_kaderisasi')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->foreignId('rayon_tujuan_id')
                ->nullable()
                ->constrained('rayon')
                ->cascadeOnUpdate()
                ->nullOnDelete();

            $table->string('kelompok', 100)->nullable();
            $table->enum('status_pendaftaran', ['Menunggu', 'Terverifikasi', 'Lolos Screening', 'Aktif', 'Ditolak'])
                ->default('Menunggu');
            $table->string('bukti_bayar', 255)->nullable();
            $table->json('data_pendaftaran')->nullable();
            $table->json('absensi_sesi')->nullable();

            // Rekap kehadiran tersinkron dari tabel absensi_kaderisasi
            $table->unsignedSmallInteger('jumlah_sesi_hadir')->default(0);
            $table->unsignedSmallInteger('total_sesi_wajib')->default(0);
            $table->decimal('persen_kehadiran', 5, 2)->default(0.00);

            // Penilaian, RTL & Kelulusan
            $table->json('nilai_peserta')->nullable();
            $table->decimal('nilai_akhir', 5, 2)->nullable();
            $table->text('catatan_evaluasi')->nullable();
            $table->text('rtl')->nullable();
            $table->enum('status_kelulusan', ['Menunggu', 'Lulus / ACC', 'Lulus Bersyarat', 'Tidak Lulus'])
                ->default('Menunggu');
            $table->string('nomor_piagam', 100)->nullable()->unique();

            $table->foreignId('disetujui_oleh')
                ->nullable()
                ->constrained('users')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->timestamp('disetujui_pada')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['kegiatan_id', 'user_id'], 'peserta_keg_kegiatan_user_uniq');
            $table->index(['kegiatan_id', 'status_pendaftaran', 'status_kelulusan'], 'peserta_keg_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('peserta_kaderisasi');
    }
};
