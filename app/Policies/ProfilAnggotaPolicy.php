<?php

namespace App\Policies;

use App\Models\ProfilAnggota;
use App\Models\User;

class ProfilAnggotaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['superadmin', 'admin_komisariat', 'admin_rayon']);
    }

    public function view(User $user, ProfilAnggota $profil): bool
    {
        if ((int) $profil->user_id === (int) $user->id) {
            return true;
        }

        if ($user->hasAnyRole(['superadmin', 'admin_komisariat'])) {
            return true;
        }

        if ($user->hasRole('admin_rayon')) {
            $rayonAdmin = $user->profilAnggota?->rayon_id;

            return $rayonAdmin !== null && (int) $profil->rayon_id === (int) $rayonAdmin;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['superadmin', 'admin_komisariat', 'admin_rayon'])
            && $user->can('kelola anggota');
    }

    public function update(User $user, ProfilAnggota $profil): bool
    {
        // Pemilik profil boleh memperbarui data mandiri miliknya
        if ((int) $profil->user_id === (int) $user->id) {
            return true;
        }

        if (! $user->can('kelola anggota')) {
            return false;
        }

        if ($user->hasAnyRole(['superadmin', 'admin_komisariat'])) {
            return true;
        }

        if ($user->hasRole('admin_rayon')) {
            $rayonAdmin = $user->profilAnggota?->rayon_id;

            return $rayonAdmin !== null && (int) $profil->rayon_id === (int) $rayonAdmin;
        }

        return false;
    }

    public function verify(User $user, ProfilAnggota $profil): bool
    {
        if (! $user->can('kelola anggota')) {
            return false;
        }

        if ($user->hasAnyRole(['superadmin', 'admin_komisariat'])) {
            return true;
        }

        if ($user->hasRole('admin_rayon')) {
            $rayonAdmin = $user->profilAnggota?->rayon_id;

            return $rayonAdmin !== null && (int) $profil->rayon_id === (int) $rayonAdmin;
        }

        return false;
    }

    public function delete(User $user, ProfilAnggota $profil): bool
    {
        // Cegah menghapus profil sendiri lewat aksi massal/admin
        if ((int) $profil->user_id === (int) $user->id) {
            return false;
        }

        if (! $user->can('kelola anggota')) {
            return false;
        }

        if ($user->hasAnyRole(['superadmin', 'admin_komisariat'])) {
            return true;
        }

        if ($user->hasRole('admin_rayon')) {
            $rayonAdmin = $user->profilAnggota?->rayon_id;

            return $rayonAdmin !== null && (int) $profil->rayon_id === (int) $rayonAdmin;
        }

        return false;
    }
}
