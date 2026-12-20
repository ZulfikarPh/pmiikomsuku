<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengajuan_surat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pemohon_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('rayon_id')->nullable()->constrained('rayon')->nullOnDelete();
            $table->foreignId('diproses_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('ditandatangani_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->string('jenis_pengajuan', 100); // Surat Rekomendasi, Surat Mandat, Surat Keterangan Aktif, Surat Pengantar
            $table->string('tujuan_surat');
            $table->string('perihal');
            $table->text('rincian_keperluan');
            $table->date('tanggal_dibutuhkan')->nullable();
            $table->enum('status_pengajuan', ['Diajukan', 'Diproses', 'Disetujui', 'Ditolak'])->default('Diajukan');
            $table->string('nomor_surat_terbit')->nullable();
            $table->date('tanggal_terbit')->nullable();
            $table->timestamp('tanggal_acc_ketua')->nullable();
            $table->string('nama_penandatangan_ketua')->nullable();
            $table->longText('tanda_tangan_ketua')->nullable();
            $table->text('isi_surat_resmi')->nullable();
            $table->string('file_hasil_surat')->nullable();
            $table->text('catatan_admin')->nullable();
            $table->timestamps();

            $table->index(['status_pengajuan', 'rayon_id']);
            $table->index('pemohon_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajuan_surat');
    }
};
