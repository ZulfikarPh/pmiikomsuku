<?php

namespace App\Policies;

use App\Models\KegiatanKaderisasi;
use App\Models\User;

class KegiatanKaderisasiPolicy
{
    public function kelola(User $user, KegiatanKaderisasi $kegiatan): bool
    {
        if (! $user->can('kelola kaderisasi')) {
            return false;
        }

        if ($user->hasAnyRole(['superadmin', 'admin_komisariat'])) {
            return true;
        }

        if ($user->hasRole('admin_rayon')) {
            $rayonAdmin = $user->profilAnggota?->rayon_id;

            return $rayonAdmin !== null && (int) $kegiatan->rayon_id === (int) $rayonAdmin;
        }

        return false;
    }

    public function evaluasi(User $user, KegiatanKaderisasi $kegiatan): bool
    {
        if ($this->kelola($user, $kegiatan)) {
            return true;
        }

        if (! $user->can('evaluasi kaderisasi')) {
            return false;
        }

        return $kegiatan->panitiaPenugasan()
            ->where('user_id', $user->id)
            ->exists();
    }
}
