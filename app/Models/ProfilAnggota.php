<?php

namespace App\Models;

use App\Models\KepengurusanRayon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class ProfilAnggota extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'profil_anggota';

    /**
     * Kolom sensitif/sistem dijaga agar tidak bisa diubah sembarangan lewat
     * update massal dari input pengguna.
     */
    protected $guarded = [
        'id',
        'user_id',
        'nia',
        'jenjang_terakhir',
        'status_keanggotaan',
        'status_aktif',
        'diverifikasi_oleh',
        'diverifikasi_pada',
        'catatan_admin',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected function casts(): array
    {
        return [
            'angkatan' => 'integer',
            'tanggal_lahir' => 'date',
            'diverifikasi_pada' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (ProfilAnggota $profil): void {
            if (blank($profil->kode_anggota)) {
                $profil->kode_anggota = 'AGT-' . strtoupper(Str::random(10));
            }

            if (blank($profil->qr_token)) {
                $profil->qr_token = Str::uuid()->toString();
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function rayon(): BelongsTo
    {
        return $this->belongsTo(Rayon::class, 'rayon_id');
    }

    public function programStudi(): BelongsTo
    {
        return $this->belongsTo(ProgramStudi::class, 'program_studi_id');
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    public function permintaanPerubahan(): HasMany
    {
        return $this->hasMany(PermintaanPerubahanData::class, 'profil_anggota_id');
    }

    public function kepengurusanRayon(): HasMany
    {
        return $this->hasMany(KepengurusanRayon::class, 'profil_anggota_id');
    }
}
