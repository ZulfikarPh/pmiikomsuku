<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Rayon extends Model
{
    protected $table = 'rayon';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_aktif' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Rayon $rayon) {
            if (blank($rayon->slug)) {
                $rayon->slug = static::generateUniqueSlug($rayon->nama_rayon);
            }
        });
    }

    public static function generateUniqueSlug(string $namaRayon, ?int $ignoreId = null): string
    {
        $dasar = Str::slug($namaRayon);
        $slug = $dasar !== '' ? $dasar : 'rayon';
        $kandidat = $slug;
        $counter = 2;

        while (
            static::where('slug', $kandidat)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $kandidat = $slug . '-' . $counter++;
        }

        return $kandidat;
    }

    public function anggota()
    {
        return $this->hasMany(ProfilAnggota::class, 'rayon_id');
    }

    public function kegiatanKaderisasi()
    {
        return $this->hasMany(KegiatanKaderisasi::class, 'rayon_id');
    }

    public function programStudi()
    {
        return $this->hasMany(\App\Models\ProgramStudi::class, 'rayon_id');
    }

    public function kepengurusan()
    {
        return $this->hasMany(\App\Models\KepengurusanRayon::class, 'rayon_id');
    }

    public function publikasi()
    {
        return $this->hasMany(Publikasi::class, 'rayon_id');
    }
}
