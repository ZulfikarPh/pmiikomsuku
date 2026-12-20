<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SesiKaderisasi extends Model
{
    use HasFactory;

    protected $table = 'sesi_kaderisasi';

    protected $fillable = [
        'kegiatan_id',
        'urutan',
        'judul_sesi',
        'jenis_sesi',
        'pemateri',
        'waktu_mulai',
        'waktu_selesai',
        'durasi_menit',
        'wajib_hadir',
        'buka_absensi',
        'kode_absen',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'waktu_mulai' => 'datetime',
            'waktu_selesai' => 'datetime',
            'durasi_menit' => 'integer',
            'wajib_hadir' => 'boolean',
            'buka_absensi' => 'boolean',
        ];
    }

    public function kegiatan(): BelongsTo
    {
        return $this->belongsTo(KegiatanKaderisasi::class, 'kegiatan_id');
    }

    public function absensi(): HasMany
    {
        return $this->hasMany(AbsensiKaderisasi::class, 'sesi_id');
    }
}
