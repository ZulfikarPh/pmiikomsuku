<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfilSendiriRequest extends FormRequest
{
    public function authorize(): bool
    {
        $profil = $this->route('profil_anggota') ?? $this->route('profilAnggota') ?? $this->route('profil');

        if (! $this->user()) {
            return false;
        }

        if ($profil) {
            return (int) $profil->user_id === (int) $this->user()->id;
        }

        return true;
    }

    public function rules(): array
    {
        return [
            'tempat_lahir' => ['nullable', 'string', 'max:120'],
            'tanggal_lahir' => ['nullable', 'date', 'before_or_equal:today'],
            'no_hp' => ['nullable', 'string', 'max:25', 'regex:/^[0-9+\-\s()]{8,25}$/'],
            'alamat' => ['nullable', 'string', 'max:1000'],
            'alamat_domisili' => ['nullable', 'string', 'max:1000'],
            'kontak_darurat_nama' => ['nullable', 'string', 'max:150'],
            'kontak_darurat_hp' => ['nullable', 'string', 'max:25', 'regex:/^[0-9+\-\s()]{8,25}$/'],
            'asal_sekolah_pesantren' => ['nullable', 'string', 'max:180'],
            'minat_bakat' => ['nullable', 'string', 'max:1000'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    protected function prepareForValidation(): void
    {
        // Buang field sensitif/sistem jika dikirim lewat form update mandiri
        $this->request->remove([
            'user_id',
            'nim',
            'nia',
            'kode_anggota',
            'qr_token',
            'program_studi_id',
            'rayon_id',
            'angkatan',
            'jenis_kelamin',
            'status_keanggotaan',
            'status_aktif',
            'jenjang_terakhir',
            'diverifikasi_oleh',
            'diverifikasi_pada',
            'catatan_admin',
        ]);
    }
}
