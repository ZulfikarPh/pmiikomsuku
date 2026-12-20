<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use Notifiable, HasRoles;

    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function pendaftaranKaderisasi()
    {
        return $this->hasMany(\App\Models\PesertaKaderisasi::class, 'user_id');
    }

    public function profilAnggota()
    {
        return $this->hasOne(\App\Models\ProfilAnggota::class, 'user_id');
    }

    public function permintaanPerubahanData()
    {
        return $this->hasMany(\App\Models\PermintaanPerubahanData::class, 'user_id');
    }
    
    public function penugasanPanitia()
    {
        return $this->hasMany(\App\Models\PanitiaKegiatan::class, 'user_id');
    }

    public function publikasi()
    {
        return $this->hasMany(Publikasi::class, 'penulis_id');
    }
}
