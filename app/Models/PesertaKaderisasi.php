<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PesertaKaderisasi extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'peserta_kaderisasi';

    protected $fillable = [
        'kegiatan_id',
        'user_id',
        'rayon_tujuan_id',
        'kelompok',
        'status_pendaftaran',
        'bukti_bayar',
        'data_pendaftaran',
        'jumlah_sesi_hadir',
        'total_sesi_wajib',
        'persen_kehadiran',
        'nilai_peserta',
        'nilai_akhir',
        'catatan_evaluasi',
        'rtl',
        'status_kelulusan',
        'nomor_piagam',
        'disetujui_oleh',
        'disetujui_pada',
    ];

    protected function casts(): array
    {
        return [
            'data_pendaftaran' => 'array',
            'jumlah_sesi_hadir' => 'integer',
            'total_sesi_wajib' => 'integer',
            'persen_kehadiran' => 'decimal:2',
            'nilai_peserta' => 'array',
            'nilai_akhir' => 'decimal:2',
            'disetujui_pada' => 'datetime',
        ];
    }

    public function kegiatan(): BelongsTo
    {
        return $this->belongsTo(KegiatanKaderisasi::class, 'kegiatan_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function rayonTujuan(): BelongsTo
    {
        return $this->belongsTo(Rayon::class, 'rayon_tujuan_id');
    }

    public function absensi(): HasMany
    {
        return $this->hasMany(AbsensiKaderisasi::class, 'peserta_id');
    }

    public function penyetuju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }
}
