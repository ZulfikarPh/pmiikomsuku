<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rayon', function (Blueprint $table) {
            $table->id();
            $table->string('nama_rayon');
            $table->string('slug')->unique();
            $table->string('fakultas');
            $table->string('periode')->nullable();
            $table->string('ketua_nama')->nullable();
            $table->string('sekretaris_nama')->nullable();
            $table->string('logo')->nullable();
            $table->string('banner')->nullable();
            $table->text('deskripsi')->nullable();
            $table->text('visi_misi')->nullable();
            $table->string('sekretariat')->nullable();
            $table->string('kontak')->nullable();
            $table->string('instagram')->nullable();
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();

            $table->index('is_aktif');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rayon');
    }
};
