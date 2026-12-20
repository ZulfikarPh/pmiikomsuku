<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PermintaanPerubahanData extends Model
{
    use HasFactory;

    protected $table = 'permintaan_perubahan_data';

    protected $fillable = [
        'profil_anggota_id',
        'user_id',
        'kolom',
        'nilai_lama',
        'nilai_baru',
        'alasan',
        'status',
        'diproses_oleh',
        'diproses_pada',
        'catatan_admin',
    ];

    protected function casts(): array
    {
        return [
            'diproses_pada' => 'datetime',
        ];
    }

    public function profilAnggota(): BelongsTo
    {
        return $this->belongsTo(ProfilAnggota::class, 'profil_anggota_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function pemroses(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diproses_oleh');
    }
}
