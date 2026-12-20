<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Publikasi extends Model
{
    protected $table = 'publikasi';

    protected $guarded = ['id'];

    public const KATEGORI_LIST = [
        'Berita',
        'Artikel',
        'Opini',
        'Karya Kader',
    ];

    public const STATUS_LIST = [
        'Menunggu Review',
        'Terbit',
        'Ditolak',
    ];

    public function penulis()
    {
        return $this->belongsTo(User::class, 'penulis_id');
    }

    public function rayon()
    {
        return $this->belongsTo(Rayon::class, 'rayon_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function dapatDireviewOleh($user): bool
    {
        if (! $user) {
            return false;
        }

        if ($user->hasAnyRole(['superadmin', 'admin_komisariat'])) {
            return true;
        }

        return $user->hasRole('admin_rayon')
            && $this->rayon_id !== null
            && (int) $this->rayon_id === (int) $user->profilAnggota?->rayon_id;
    }
}
