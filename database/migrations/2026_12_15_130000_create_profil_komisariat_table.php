<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profil_komisariat', function (Blueprint $table) {
            $table->id();
            $table->string('nama_komisariat')->default('PMII Komisariat Sunan Kudus');
            $table->string('tagline')->nullable();
            $table->string('periode')->nullable();
            $table->string('ketua_nama')->nullable();
            $table->string('sekretaris_nama')->nullable();
            $table->string('logo')->nullable();
            $table->string('banner')->nullable();
            $table->text('deskripsi')->nullable();
            $table->text('visi_misi')->nullable();
            $table->string('sekretariat')->nullable();
            $table->string('email_resmi')->nullable();
            $table->string('kontak_resmi')->nullable();
            $table->string('instagram')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profil_komisariat');
    }
};
