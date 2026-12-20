<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('absensi_kaderisasi', function (Blueprint $table) {
            $table->id();

            $table->foreignId('sesi_id')
                ->constrained('sesi_kaderisasi')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->foreignId('peserta_id')
                ->constrained('peserta_kaderisasi')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->enum('status_kehadiran', ['Hadir', 'Terlambat', 'Izin', 'Sakit', 'Alpa'])
                ->default('Hadir');
            $table->string('metode_absen', 40)->default('QR / PIN + GPS');
            $table->decimal('latitude_peserta', 10, 7)->nullable();
            $table->decimal('longitude_peserta', 10, 7)->nullable();
            $table->unsignedInteger('jarak_meter')->nullable();
            $table->timestamp('waktu_checkin')->nullable();
            $table->string('keterangan', 255)->nullable();

            $table->foreignId('diubah_oleh')
                ->nullable()
                ->constrained('users')
                ->cascadeOnUpdate()
                ->nullOnDelete();

            $table->timestamps();

            $table->unique(['sesi_id', 'peserta_id'], 'absensi_keg_sesi_peserta_uniq');
            $table->index(['peserta_id', 'status_kehadiran'], 'absensi_keg_peserta_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('absensi_kaderisasi');
    }
};
