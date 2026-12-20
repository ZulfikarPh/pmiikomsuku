<?php

namespace App\Services;

use App\Models\AbsensiKaderisasi;
use App\Models\KegiatanKaderisasi;
use App\Models\PesertaKaderisasi;
use App\Models\SesiKaderisasi;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AbsensiKaderisasiService
{
    /**
     * Membuka absensi sesi & membuat kode PIN + QR token baru.
     */
    public function bukaSesi(SesiKaderisasi $sesi, int $toleransiMenit = 15): SesiKaderisasi
    {
        $sesi->update([
            'status_absensi' => 'Buka',
            'buka_absensi' => true,
            'dibuka_pada' => now(),
            'toleransi_menit' => $toleransiMenit,
            'kode_sesi' => $this->generateKodeSesi(),
            'qr_token' => Str::random(40),
        ]);

        return $sesi->fresh();
    }

    /**
     * Memutar ulang PIN/QR saat sesi berlangsung (anti titip absen).
     */
    public function rotasiKodeSesi(SesiKaderisasi $sesi): SesiKaderisasi
    {
        $sesi->update([
            'kode_sesi' => $this->generateKodeSesi(),
            'qr_token' => Str::random(40),
        ]);

        return $sesi->fresh();
    }

    /**
     * Menutup absensi sesi.
     */
    public function tutupSesi(SesiKaderisasi $sesi): SesiKaderisasi
    {
        $sesi->update([
            'status_absensi' => 'Tutup',
            'buka_absensi' => false,
        ]);

        return $sesi->fresh();
    }

    /**
     * Check-in mandiri peserta lewat PIN atau scan QR (tanpa wajib GPS).
     */
    public function checkInMandiri(
        SesiKaderisasi $sesi,
        User $user,
        ?string $kodeInput = null,
        ?string $qrToken = null,
        ?float $latitude = null,
        ?float $longitude = null
    ): AbsensiKaderisasi {
        return DB::transaction(function () use ($sesi, $user, $kodeInput, $qrToken, $latitude, $longitude): AbsensiKaderisasi {
            $lockedSesi = SesiKaderisasi::with('kegiatan')
                ->whereKey($sesi->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedSesi->status_absensi !== 'Buka' && ! $lockedSesi->buka_absensi) {
                throw ValidationException::withMessages([
                    'sesi' => 'Absensi untuk sesi ini sedang ditutup oleh panitia.',
                ]);
            }

            $validPin = filled($kodeInput)
                && filled($lockedSesi->kode_sesi)
                && hash_equals(strtoupper($lockedSesi->kode_sesi), strtoupper(trim($kodeInput)));

            $validQr = filled($qrToken)
                && filled($lockedSesi->qr_token)
                && hash_equals($lockedSesi->qr_token, trim($qrToken));

            if (! $validPin && ! $validQr) {
                throw ValidationException::withMessages([
                    'kode_sesi' => 'Kode sesi (PIN) atau QR Code tidak valid / sudah diperbarui panitia.',
                ]);
            }

            $peserta = PesertaKaderisasi::where('kegiatan_id', $lockedSesi->kegiatan_id)
                ->where('user_id', $user->id)
                ->whereIn('status_pendaftaran', ['Terverifikasi', 'Lolos Screening', 'Aktif'])
                ->lockForUpdate()
                ->first();

            if (! $peserta) {
                throw ValidationException::withMessages([
                    'peserta' => 'Anda belum terdaftar sebagai peserta aktif pada kegiatan ini.',
                ]);
            }

            $statusKehadiran = 'Hadir';
            if ($lockedSesi->dibuka_pada && $lockedSesi->toleransi_menit > 0) {
                $batasTepatWaktu = $lockedSesi->dibuka_pada->copy()->addMinutes($lockedSesi->toleransi_menit);
                if (now()->gt($batasTepatWaktu)) {
                    $statusKehadiran = 'Terlambat';
                }
            }

            $absensi = AbsensiKaderisasi::updateOrCreate(
                [
                    'sesi_id' => $lockedSesi->id,
                    'peserta_id' => $peserta->id,
                ],
                [
                    'status_kehadiran' => $statusKehadiran,
                    'metode_absen' => $validQr ? 'QR Code' : 'PIN Sesi',
                    'latitude_peserta' => $latitude,
                    'longitude_peserta' => $longitude,
                    'waktu_checkin' => now(),
                    'keterangan' => $statusKehadiran === 'Terlambat'
                        ? 'Check-in melewati batas toleransi ' . $lockedSesi->toleransi_menit . ' menit'
                        : 'Check-in mandiri berhasil',
                ]
            );

            $this->sinkronkanRekapPeserta($peserta);

            return $absensi;
        });
    }

    /**
     * Input / koreksi cepat kehadiran oleh panitia atau admin.
     */
    public function catatManualOlehPanitia(
        SesiKaderisasi $sesi,
        PesertaKaderisasi $peserta,
        string $statusKehadiran,
        User $petugas,
        ?string $keterangan = null
    ): AbsensiKaderisasi {
        return DB::transaction(function () use ($sesi, $peserta, $statusKehadiran, $petugas, $keterangan): AbsensiKaderisasi {
            if ((int) $sesi->kegiatan_id !== (int) $peserta->kegiatan_id) {
                throw ValidationException::withMessages([
                    'sesi' => 'Sesi tidak sesuai dengan kegiatan peserta.',
                ]);
            }

            $absensi = AbsensiKaderisasi::updateOrCreate(
                [
                    'sesi_id' => $sesi->id,
                    'peserta_id' => $peserta->id,
                ],
                [
                    'status_kehadiran' => $statusKehadiran,
                    'metode_absen' => 'Input Panitia',
                    'waktu_checkin' => in_array($statusKehadiran, ['Hadir', 'Terlambat'], true) ? now() : null,
                    'keterangan' => $keterangan,
                    'diubah_oleh' => $petugas->id,
                ]
            );

            $this->sinkronkanRekapPeserta($peserta);

            return $absensi;
        });
    }

    /**
     * Menyinkronkan rekap kehadiran di tabel peserta_kaderisasi.
     */
    public function sinkronkanRekapPeserta(PesertaKaderisasi $peserta): PesertaKaderisasi
    {
        $sesiWajibIds = SesiKaderisasi::where('kegiatan_id', $peserta->kegiatan_id)
            ->where('wajib_hadir', true)
            ->pluck('id');

        $totalWajib = $sesiWajibIds->count();

        $jumlahHadir = AbsensiKaderisasi::where('peserta_id', $peserta->id)
            ->whereIn('sesi_id', $sesiWajibIds)
            ->whereIn('status_kehadiran', ['Hadir', 'Terlambat'])
            ->count();

        $persen = $totalWajib > 0
            ? round(($jumlahHadir / $totalWajib) * 100, 2)
            : 0.00;

        $peserta->update([
            'jumlah_sesi_hadir' => $jumlahHadir,
            'total_sesi_wajib' => $totalWajib,
            'persen_kehadiran' => $persen,
        ]);

        return $peserta->fresh();
    }

    /**
     * Menghitung nilai_akhir dari komponen_penilaian kegiatan.
     */
    public function hitungNilaiAkhir(KegiatanKaderisasi $kegiatan, array $nilaiPeserta): float
    {
        $bobot = $kegiatan->komponen_penilaian ?: [
            'screening' => 20,
            'forum' => 30,
            'tugas' => 25,
            'review' => 25,
        ];

        $totalBobot = array_sum($bobot);
        if ($totalBobot <= 0) {
            return 0.00;
        }

        $skorTertimbang = 0.0;
        foreach ($bobot as $komponen => $persenBobot) {
            $nilai = (float) ($nilaiPeserta[$komponen] ?? 0);
            $skorTertimbang += ($nilai * (float) $persenBobot);
        }

        return round($skorTertimbang / $totalBobot, 2);
    }

    private function generateKodeSesi(): string
    {
        return strtoupper(Str::random(3)) . '-' . random_int(100, 999);
    }
}
