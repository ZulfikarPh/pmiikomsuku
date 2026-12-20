<?php

namespace App\Policies;

use App\Models\PermintaanPerubahanData;
use App\Models\User;

class PermintaanPerubahanDataPolicy
{
    public function view(User $user, PermintaanPerubahanData $permintaan): bool
    {
        if ((int) $permintaan->user_id === (int) $user->id) {
            return true;
        }

        $rayonTarget = $permintaan->profilAnggota?->rayon_id;

        if ($user->hasAnyRole(['superadmin', 'admin_komisariat'])) {
            return true;
        }

        if ($user->hasRole('admin_rayon')) {
            $rayonAdmin = $user->profilAnggota?->rayon_id;

            return $rayonAdmin !== null && (int) $rayonTarget === (int) $rayonAdmin;
        }

        return false;
    }

    public function approve(User $user, PermintaanPerubahanData $permintaan): bool
    {
        if ($permintaan->status !== 'Menunggu' || ! $user->can('kelola anggota')) {
            return false;
        }

        $rayonTarget = $permintaan->profilAnggota?->rayon_id;

        if ($user->hasAnyRole(['superadmin', 'admin_komisariat'])) {
            return true;
        }

        if ($user->hasRole('admin_rayon')) {
            $rayonAdmin = $user->profilAnggota?->rayon_id;

            return $rayonAdmin !== null && (int) $rayonTarget === (int) $rayonAdmin;
        }

        return false;
    }
}
