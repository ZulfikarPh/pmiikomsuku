<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KepengurusanRayon extends Model
{
    use HasFactory;

    protected $table = 'kepengurusan_rayon';

    protected $fillable = [
        'rayon_id',
        'profil_anggota_id',
        'user_id',
        'jabatan',
        'periode',
        'tanggal_mulai',
        'tanggal_selesai',
        'is_aktif',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'is_aktif' => 'boolean',
        ];
    }

    public function rayon(): BelongsTo
    {
        return $this->belongsTo(Rayon::class, 'rayon_id');
    }

    public function profilAnggota(): BelongsTo
    {
        return $this->belongsTo(ProfilAnggota::class, 'profil_anggota_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
