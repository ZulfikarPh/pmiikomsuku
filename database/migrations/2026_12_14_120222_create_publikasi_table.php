<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('publikasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penulis_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('rayon_id')->nullable()->constrained('rayon')->onDelete('set null');
            $table->string('judul');
            $table->string('slug')->unique();
            $table->enum('kategori', ['Berita', 'Artikel', 'Opini', 'Karya Kader']);
            $table->string('gambar_sampul')->nullable();
            $table->longText('isi_konten');
            $table->enum('status_publikasi', ['Menunggu Review', 'Terbit', 'Ditolak'])->default('Menunggu Review');
            $table->text('catatan_reviewer')->nullable();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();

            $table->index(['status_publikasi', 'kategori']);
            $table->index('rayon_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('publikasi');
    }
};
