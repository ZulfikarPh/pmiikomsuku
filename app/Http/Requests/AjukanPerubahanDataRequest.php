<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AjukanPerubahanDataRequest extends FormRequest
{
    public function authorize(): bool
    {
        $profil = $this->route('profil_anggota') ?? $this->route('profilAnggota') ?? $this->route('profil');

        if (! $this->user() || ! $profil) {
            return false;
        }

        return (int) $profil->user_id === (int) $this->user()->id;
    }

    public function rules(): array
    {
        return [
            'kolom' => [
                'required',
                'string',
                Rule::in([
                    'nama',
                    'nim',
                    'program_studi_id',
                    'rayon_id',
                    'angkatan',
                    'jenis_kelamin',
                ]),
            ],
            'nilai_baru' => ['required', 'string', 'max:255'],
            'alasan' => ['required', 'string', 'max:500'],
        ];
    }
}
