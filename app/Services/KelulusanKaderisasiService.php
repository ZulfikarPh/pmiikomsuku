<?php

namespace App\Services;

use App\Models\KegiatanKaderisasi;
use App\Models\PesertaKaderisasi;
use App\Models\ProfilAnggota;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KelulusanKaderisasiService
{
    private const URUTAN_JENJANG = [
        'Mapaba' => 1,
        'PKD' => 2,
        'PKL' => 3,
        'PKN' => 4,
    ];

    /**
     * Memproses keputusan kelulusan peserta dalam satu transaksi database.
     */
    public function prosesKelulusan(
        PesertaKaderisasi $peserta,
        string $statusKelulusan,
        User $approver,
        ?string $catatanEvaluasi = null,
        ?string $rtl = null
    ): PesertaKaderisasi {
        return DB::transaction(function () use ($peserta, $statusKelulusan, $approver, $catatanEvaluasi, $rtl): PesertaKaderisasi {
            $lockedPeserta = PesertaKaderisasi::with(['kegiatan', 'user.profilAnggota'])
                ->whereKey($peserta->id)
                ->lockForUpdate()
                ->firstOrFail();

            $kegiatan = $lockedPeserta->kegiatan;
            $user = $lockedPeserta->user;

            $isLulus = in_array($statusKelulusan, ['Lulus / ACC', 'Lulus Bersyarat'], true);

            if ($isLulus && (float) $lockedPeserta->persen_kehadiran < (float) $kegiatan->min_persen_kehadiran) {
                throw ValidationException::withMessages([
                    'persen_kehadiran' => "Kehadiran peserta ({$lockedPeserta->persen_kehadiran}%) belum memenuhi syarat minimal ({$kegiatan->min_persen_kehadiran}%).",
                ]);
            }

            $nomorPiagam = $lockedPeserta->nomor_piagam;
            if ($isLulus && blank($nomorPiagam)) {
                $nomorPiagam = $this->generateNomorPiagam($kegiatan, $lockedPeserta);
            }

            $lockedPeserta->update([
                'status_kelulusan' => $statusKelulusan,
                'catatan_evaluasi' => $catatanEvaluasi ?? $lockedPeserta->catatan_evaluasi,
                'rtl' => $rtl ?? $lockedPeserta->rtl,
                'nomor_piagam' => $nomorPiagam,
                'disetujui_oleh' => $approver->id,
                'disetujui_pada' => now(),
            ]);

            if ($isLulus && $kegiatan->jenis_kaderisasi === 'Formal') {
                $this->promosikanKader($user, $kegiatan, $lockedPeserta, $approver);
            }

            return $lockedPeserta->fresh(['kegiatan', 'user.profilAnggota']);
        });
    }

    private function promosikanKader(
        User $user,
        KegiatanKaderisasi $kegiatan,
        PesertaKaderisasi $peserta,
        User $approver
    ): void {
        // 1. Jika masih calon_anggota, naikkan role menjadi anggota
        if ($user->hasRole('calon_anggota')) {
            $user->removeRole('calon_anggota');
            $user->assignRole('anggota');
        } elseif ($user->roles->isEmpty()) {
            $user->assignRole('anggota');
        }

        // 2. Sinkronkan profil_anggota
        $profil = ProfilAnggota::where('user_id', $user->id)
            ->lockForUpdate()
            ->first();

        if (! $profil) {
            return;
        }

        $jenjangBaru = $kegiatan->jenjang;
        $levelLama = self::URUTAN_JENJANG[$profil->jenjang_terakhir] ?? 0;
        $levelBaru = self::URUTAN_JENJANG[$jenjangBaru] ?? 0;

        if ($levelBaru > $levelLama) {
            $profil->jenjang_terakhir = $jenjangBaru;
        }

        if ($profil->status_keanggotaan === 'Calon Anggota') {
            $profil->status_keanggotaan = 'Anggota';
        }

        if ($peserta->rayon_tujuan_id && blank($profil->rayon_id)) {
            $profil->rayon_id = $peserta->rayon_tujuan_id;
        }

        if (blank($profil->nia)) {
            $profil->nia = $this->generateNia();
        }

        if (blank($profil->diverifikasi_pada)) {
            $profil->diverifikasi_oleh = $approver->id;
            $profil->diverifikasi_pada = now();
        }

        $profil->save();
    }

    private function generateNomorPiagam(KegiatanKaderisasi $kegiatan, PesertaKaderisasi $peserta): string
    {
        $kodeJenis = $kegiatan->jenis_kaderisasi === 'Formal'
            ? strtoupper($kegiatan->jenjang)
            : strtoupper($kegiatan->jenis_kaderisasi);

        $periode = now()->format('Ym');
        $urutan = PesertaKaderisasi::where('kegiatan_id', $kegiatan->id)
            ->whereNotNull('nomor_piagam')
            ->count() + 1;

        return sprintf('PMII-KSK/%s/%s/%04d', $kodeJenis, $periode, $urutan);
    }

    private function generateNia(): string
    {
        $tahun = now()->format('Y');
        $prefix = "NIA-KSK-{$tahun}-";

        $lastNia = ProfilAnggota::withTrashed()
            ->where('nia', 'like', "{$prefix}%")
            ->lockForUpdate()
            ->orderByDesc('nia')
            ->value('nia');

        $nextNumber = $lastNia
            ? ((int) substr($lastNia, strlen($prefix))) + 1
            : 1;

        return $prefix . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }
}
