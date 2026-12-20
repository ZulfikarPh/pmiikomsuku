<?php

namespace App\Http\Requests;

use App\Models\KegiatanKaderisasi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DaftarKaderisasiRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var KegiatanKaderisasi|null $kegiatan */
        $kegiatan = $this->route('kegiatan');

        if (! $kegiatan || ! $kegiatan->isPendaftaranTerbuka()) {
            return false;
        }

        // Jenjang lanjutan wajib login
        if ($kegiatan->jenis_kaderisasi === 'Formal' && $kegiatan->jenjang !== 'Mapaba') {
            return (bool) $this->user();
        }

        return true;
    }

    public function rules(): array
    {
        /** @var KegiatanKaderisasi $kegiatan */
        $kegiatan = $this->route('kegiatan');
        $isGuestMapaba = ! $this->user() && $kegiatan->jenjang === 'Mapaba';

        $rules = [
            'rayon_tujuan_id' => ['nullable', 'exists:rayon,id'],
            'motivasi' => ['required', 'string', 'min:10', 'max:1000'],
            'riwayat_organisasi' => ['nullable', 'string', 'max:1000'],
            'bukti_bayar' => [
                $kegiatan->biaya > 0 ? 'required' : 'nullable',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'max:2048',
            ],
        ];

        if ($isGuestMapaba) {
            $rules = array_merge($rules, [
                'name' => ['required', 'string', 'max:150'],
                'email' => ['required', 'email:rfc,dns', 'max:150', Rule::unique('users', 'email')],
                'password' => ['required', 'string', 'min:8', 'confirmed'],
                'nim' => ['required', 'string', 'max:50', Rule::unique('profil_anggota', 'nim')],
                'program_studi_id' => ['required', 'exists:program_studi,id'],
                'angkatan' => ['required', 'integer', 'min:2015', 'max:' . (now()->year + 1)],
                'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
                'no_hp' => ['required', 'string', 'max:25', 'regex:/^[0-9+\-\s()]{8,25}$/'],
                'alamat' => ['required', 'string', 'max:1000'],
                'asal_sekolah_pesantren' => ['nullable', 'string', 'max:180'],
            ]);
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'Email sudah terdaftar. Silakan login terlebih dahulu sebelum mendaftar.',
            'nim.unique' => 'NIM sudah terdaftar di sistem. Silakan login atau hubungi admin rayon.',
        ];
    }
}
