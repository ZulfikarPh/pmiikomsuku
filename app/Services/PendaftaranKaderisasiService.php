<?php

namespace App\Services;

use App\Models\KegiatanKaderisasi;
use App\Models\PesertaKaderisasi;
use App\Models\ProfilAnggota;
use App\Models\ProgramStudi;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class PendaftaranKaderisasiService
{
    private const URUTAN_JENJANG = [
        'Mapaba' => 1,
        'PKD' => 2,
        'PKL' => 3,
        'PKN' => 4,
    ];

    /**
     * Mendaftarkan peserta (guest untuk Mapaba, atau user login untuk semua jenjang).
     */
    public function daftar(
        KegiatanKaderisasi $kegiatan,
        array $validated,
        ?User $user = null,
        ?string $pathBuktiBayar = null
    ): PesertaKaderisasi {
        return DB::transaction(function () use ($kegiatan, $validated, $user, $pathBuktiBayar): PesertaKaderisasi {
            // Kunci baris kegiatan untuk mencegah race condition kuota
            $lockedKegiatan = KegiatanKaderisasi::whereKey($kegiatan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedKegiatan->isPendaftaranTerbuka()) {
                throw ValidationException::withMessages([
                    'kegiatan' => 'Pendaftaran untuk kegiatan ini sudah ditutup atau kuota telah terpenuhi.',
                ]);
            }

            $isBaruDibuat = false;

            if (! $user) {
                if ($lockedKegiatan->jenis_kaderisasi !== 'Formal' || $lockedKegiatan->jenjang !== 'Mapaba') {
                    throw ValidationException::withMessages([
                        'auth' => 'Silakan login dengan akun anggota terlebih dahulu untuk mendaftar kegiatan ini.',
                    ]);
                }

                $prodi = ProgramStudi::findOrFail($validated['program_studi_id']);
                $rayonId = $validated['rayon_tujuan_id'] ?? $prodi->rayon_id;

                $user = User::create([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'password' => Hash::make($validated['password']),
                ]);
                $user->assignRole('calon_anggota');

                $profil = new ProfilAnggota([
                    'rayon_id' => $rayonId,
                    'program_studi_id' => $prodi->id,
                    'nim' => $validated['nim'],
                    'angkatan' => $validated['angkatan'],
                    'jenis_kelamin' => $validated['jenis_kelamin'],
                    'no_hp' => $validated['no_hp'],
                    'alamat' => $validated['alamat'],
                    'asal_sekolah_pesantren' => $validated['asal_sekolah_pesantren'] ?? null,
                ]);
                $profil->user_id = $user->id;
                $profil->status_keanggotaan = 'Calon Anggota';
                $profil->status_aktif = 'Aktif';
                $profil->save();

                $isBaruDibuat = true;
            } else {
                $this->validasiKelayakanUser($lockedKegiatan, $user);
            }

            // Cek pendaftaran ganda
            $sudahTerdaftar = PesertaKaderisasi::where('kegiatan_id', $lockedKegiatan->id)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->exists();

            if ($sudahTerdaftar) {
                throw ValidationException::withMessages([
                    'kegiatan' => 'Anda sudah terdaftar pada kegiatan kaderisasi ini.',
                ]);
            }

            $profil = $user->profilAnggota;
            $rayonTujuanId = $validated['rayon_tujuan_id']
                ?? $profil?->rayon_id
                ?? $lockedKegiatan->rayon_id;

            $totalSesiWajib = $lockedKegiatan->sesi()
                ->where('wajib_hadir', true)
                ->count();

            $peserta = PesertaKaderisasi::create([
                'kegiatan_id' => $lockedKegiatan->id,
                'user_id' => $user->id,
                'rayon_tujuan_id' => $rayonTujuanId,
                'status_pendaftaran' => 'Menunggu',
                'bukti_bayar' => $pathBuktiBayar,
                'total_sesi_wajib' => $totalSesiWajib,
                'data_pendaftaran' => [
                    'nim' => $profil?->nim,
                    'program_studi' => $profil?->programStudi?->nama_prodi,
                    'motivasi' => $validated['motivasi'] ?? null,
                    'riwayat_organisasi' => $validated['riwayat_organisasi'] ?? null,
                ],
                'status_kelulusan' => 'Menunggu',
            ]);

            if ($isBaruDibuat) {
                DB::afterCommit(fn () => event(new Registered($user)));
            }

            return $peserta;
        });
    }

    private function validasiKelayakanUser(KegiatanKaderisasi $kegiatan, User $user): void
    {
        if (! $user->hasVerifiedEmail()) {
            throw ValidationException::withMessages([
                'email' => 'Harap verifikasi alamat email akun Anda terlebih dahulu.',
            ]);
        }

        $profil = $user->profilAnggota;
        if (! $profil || $profil->status_aktif !== 'Aktif') {
            throw ValidationException::withMessages([
                'profil' => 'Profil anggota tidak ditemukan atau status keaktifan Anda sedang nonaktif/cuti.',
            ]);
        }

        // Validasi syarat jenjang untuk kaderisasi formal
        if ($kegiatan->jenis_kaderisasi === 'Formal' && $kegiatan->jenjang !== 'Mapaba') {
            $syarat = $kegiatan->syarat_jenjang ?? match ($kegiatan->jenjang) {
                'PKD' => 'Mapaba',
                'PKL' => 'PKD',
                'PKN' => 'PKL',
                default => null,
            };

            if ($syarat) {
                $levelUser = self::URUTAN_JENJANG[$profil->jenjang_terakhir] ?? 0;
                $levelSyarat = self::URUTAN_JENJANG[$syarat] ?? 0;

                if ($levelUser < $levelSyarat) {
                    throw ValidationException::withMessages([
                        'jenjang' => "Kegiatan {$kegiatan->jenjang} mensyaratkan kelulusan minimal jenjang {$syarat}.",
                    ]);
                }
            }
        }
    }
}
