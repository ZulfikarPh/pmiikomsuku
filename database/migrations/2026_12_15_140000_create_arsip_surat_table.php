<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arsip_surat', function (Blueprint $table) {
            $table->id();$table->foreignId('rayon_id')->nullable()->constrained('rayon')->nullOnDelete();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();$table->enum('jenis_surat', ['Surat Masuk', 'Surat Keluar']);
            $table->string('nomor_surat')->unique();$table->string('klasifikasi', 100)->default('Umum'); // Undangan, Mandat, Rekomendasi, SK, Pemberitahuan, dll.
            $table->date('tanggal_surat');$table->date('tanggal_agenda')->nullable(); // Tanggal diterima / dikirim
            $table->string('asal_atau_tujuan');$table->string('perihal');
            $table->text('ringkasan_isi')->nullable();$table->string('file_lampiran')->nullable();
            $table->enum('status_arsip', ['Aktif', 'Diarsipkan'])->default('Aktif');$table->timestamps();

            $table->index(['jenis_surat', 'tanggal_surat']);$table->index(['rayon_id', 'status_arsip']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arsip_surat');
    }
};
