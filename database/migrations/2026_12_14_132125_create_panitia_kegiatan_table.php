<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('panitia_kegiatan', function (Blueprint $table) {
            $table->id();

            $table->foreignId('kegiatan_id')
                ->constrained('kegiatan_kaderisasi')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->string('jabatan_panitia', 120)->nullable()->default('Panitia');

            $table->timestamps();

            $table->unique(['kegiatan_id', 'user_id'], 'panitia_keg_kegiatan_user_uniq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('panitia_kegiatan');
    }
};
