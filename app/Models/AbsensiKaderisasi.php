<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AbsensiKaderisasi extends Model
{
    use HasFactory;

    protected $table = 'absensi_kaderisasi';

    protected $fillable = [
        'sesi_id',
        'peserta_id',
        'status_kehadiran',
        'metode_absen',
        'waktu_checkin',
        'latitude',
        'longitude',
        'keterangan',
        'diubah_oleh',
    ];

    protected function casts(): array
    {
        return [
            'waktu_checkin' => 'datetime',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    public function sesi(): BelongsTo
    {
        return $this->belongsTo(SesiKaderisasi::class, 'sesi_id');
    }

    public function peserta(): BelongsTo
    {
        return $this->belongsTo(PesertaKaderisasi::class, 'peserta_id');
    }

    public function pengubah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diubah_oleh');
    }
}
