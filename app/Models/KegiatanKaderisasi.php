<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class KegiatanKaderisasi extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'kegiatan_kaderisasi';

    protected $fillable = [
        'rayon_id',
        'nama_kegiatan',
        'slug',
        'deskripsi',
        'poster',
        'jenis_kaderisasi',
        'jenjang',
        'syarat_jenjang',
        'kategori_materi_khusus',
        'tanggal_mulai',
        'tanggal_selesai',
        'lokasi',
        'kontak_panitia',
        'status_kegiatan',
        'buka_pendaftaran',
        'pendaftaran_dibuka_pada',
        'pendaftaran_ditutup_pada',
        'kuota',
        'biaya',
        'min_persen_kehadiran',
        'komponen_penilaian',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'buka_pendaftaran' => 'boolean',
            'pendaftaran_dibuka_pada' => 'datetime',
            'pendaftaran_ditutup_pada' => 'datetime',
            'kuota' => 'integer',
            'biaya' => 'integer',
            'min_persen_kehadiran' => 'integer',
            'komponen_penilaian' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (KegiatanKaderisasi $kegiatan): void {
            if (blank($kegiatan->slug)) {
                $baseSlug = Str::slug($kegiatan->nama_kegiatan) ?: 'kegiatan-kaderisasi';
                $slug = $baseSlug;
                $counter = 2;

                while (static::withTrashed()->where('slug', $slug)->exists()) {
                    $slug = $baseSlug . '-' . $counter++;
                }

                $kegiatan->slug = $slug;
            }
        });
    }

    public function rayon(): BelongsTo
    {
        return $this->belongsTo(Rayon::class, 'rayon_id');
    }

    public function sesi(): HasMany
    {
        return $this->hasMany(SesiKaderisasi::class, 'kegiatan_id')->orderBy('urutan');
    }

    public function panitiaPenugasan(): HasMany
    {
        return $this->hasMany(PanitiaKegiatan::class, 'kegiatan_id');
    }

    public function panitia(): HasMany
    {
        return $this->panitiaPenugasan();
    }


    public function peserta(): HasMany
    {
        return $this->hasMany(PesertaKaderisasi::class, 'kegiatan_id');
    }

    public function isPendaftaranTerbuka(): bool
    {
        if ($this->status_kegiatan !== 'Aktif' || ! $this->buka_pendaftaran) {
            return false;
        }

        $now = now();
        if ($this->pendaftaran_dibuka_pada && $now->lt($this->pendaftaran_dibuka_pada)) {
            return false;
        }

        if ($this->pendaftaran_ditutup_pada && $now->gt($this->pendaftaran_ditutup_pada)) {
            return false;
        }

        if (! is_null($this->kuota)) {
            $terdaftar = $this->peserta()
                ->where('status_pendaftaran', '!=', 'Ditolak')
                ->count();

            if ($terdaftar >= $this->kuota) {
                return false;
            }
        }

        return true;
    }
}
