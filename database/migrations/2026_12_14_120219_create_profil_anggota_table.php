<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tabel Master Program Studi (terhubung ke Rayon / Fakultas)
        Schema::create('program_studi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rayon_id')
                ->constrained('rayon')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->string('kode_prodi', 30)->nullable()->unique();
            $table->string('nama_prodi', 150);
            $table->string('fakultas', 150)->nullable();
            $table->string('jenjang_pendidikan', 20)->default('S1'); // D3, S1, S2, S3
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();

            $table->index(['rayon_id', 'is_aktif']);
        });

        // 2. Tabel Profil Anggota (1 akun = 1 profil, soft deletes, aman saat user dihapus)
        Schema::create('profil_anggota', function (Blueprint $table) {
            $table->id();

            // Satu akun user hanya boleh punya satu profil anggota
            $table->foreignId('user_id')
                ->unique()
                ->constrained('users')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            // Relasi organisasi & akademik
            $table->foreignId('rayon_id')
                ->nullable()
                ->constrained('rayon')
                ->cascadeOnUpdate()
                ->nullOnDelete();

            $table->foreignId('program_studi_id')
                ->nullable()
                ->constrained('program_studi')
                ->cascadeOnUpdate()
                ->nullOnDelete();

            // Identitas & keanggotaan
            $table->string('nim', 50)->nullable()->unique();
            $table->string('nia', 50)->nullable()->unique();
            $table->string('kode_anggota', 64)->nullable()->unique();
            $table->string('qr_token', 100)->nullable()->unique();
            $table->year('angkatan')->nullable();
            $table->enum('jenis_kelamin', ['L', 'P'])->nullable();

            // Tempat & tanggal lahir
            $table->string('tempat_lahir', 120)->nullable();
            $table->date('tanggal_lahir')->nullable();

            // Kontak, alamat asal & alamat domisili
            $table->string('no_hp', 25)->nullable();
            $table->text('alamat')->nullable();
            $table->text('alamat_domisili')->nullable();
            $table->string('kontak_darurat_nama', 150)->nullable();
            $table->string('kontak_darurat_hp', 25)->nullable();

            // Latar belakang & minat
            $table->string('asal_sekolah_pesantren', 180)->nullable();
            $table->text('minat_bakat')->nullable();
            $table->string('foto', 255)->nullable();

            // Status keanggotaan, status aktif & jenjang kaderisasi
            // 'Alumni' dipusatkan pada status_keanggotaan; status_aktif fokus ke status operasional
            $table->string('status_keanggotaan', 40)->default('Calon Anggota'); // Calon Anggota, Anggota, Alumni
            $table->enum('status_aktif', ['Aktif', 'Nonaktif', 'Cuti'])->default('Aktif');
            $table->string('jenjang_terakhir', 30)->nullable(); // Diisi otomatis dari kelulusan kaderisasi

            // Verifikasi admin & catatan internal
            $table->foreignId('diverifikasi_oleh')
                ->nullable()
                ->constrained('users')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->timestamp('diverifikasi_pada')->nullable();
            $table->text('catatan_admin')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['rayon_id', 'status_keanggotaan', 'status_aktif']);
            $table->index('jenjang_terakhir');
        });

        // 3. Tabel Permintaan Perubahan Data Sensitif (butuh persetujuan admin)
        Schema::create('permintaan_perubahan_data', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profil_anggota_id')
                ->constrained('profil_anggota')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->string('kolom', 80); // misal: nama, nim, program_studi_id, angkatan, jenis_kelamin, rayon_id
            $table->text('nilai_lama')->nullable();
            $table->text('nilai_baru');
            $table->text('alasan')->nullable();

            $table->enum('status', ['Menunggu', 'Disetujui', 'Ditolak'])->default('Menunggu');
            $table->foreignId('diproses_oleh')
                ->nullable()
                ->constrained('users')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->timestamp('diproses_pada')->nullable();
            $table->text('catatan_admin')->nullable();

            $table->timestamps();

            $table->index(['profil_anggota_id', 'status']);
        });

        // 4. Tabel Kepengurusan Rayon (menghubungkan pengurus/ketua/sekretaris ke profil anggota & user)
        Schema::create('kepengurusan_rayon', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rayon_id')
                ->constrained('rayon')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreignId('profil_anggota_id')
                ->constrained('profil_anggota')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->cascadeOnUpdate()
                ->nullOnDelete();

            $table->string('jabatan', 100); // misal: Ketua Rayon, Sekretaris Rayon, Bendahara, dll.
            $table->string('periode', 50)->nullable(); // misal: 2025-2026
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();

            $table->index(['rayon_id', 'jabatan', 'is_aktif']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kepengurusan_rayon');
        Schema::dropIfExists('permintaan_perubahan_data');
        Schema::dropIfExists('profil_anggota');
        Schema::dropIfExists('program_studi');
    }
};
