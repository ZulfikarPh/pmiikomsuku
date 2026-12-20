<?php

namespace App\Services;

use App\Models\AbsensiKaderisasi;
use App\Models\KegiatanKaderisasi;
use App\Models\PesertaKaderisasi;
use App\Models\SesiKaderisasi;

class KaderisasiCurriculumService
{
    /**
     * Ambil daftar sesi kurikulum standar berdasarkan model KegiatanKaderisasi
     * atau kombinasi parameter (jenis, jenjang, kategori_materi_khusus).
     */
    public function getDefaultSessions(
        KegiatanKaderisasi|string $kegiatanOrJenis,
        ?string $jenjang = null,
        ?string $kategoriKhusus = null
    ): array {
        if ($kegiatanOrJenis instanceof KegiatanKaderisasi) {
            $jenis = $kegiatanOrJenis->jenis_kaderisasi;
            $jenjang = $kegiatanOrJenis->jenjang;
            $kategoriKhusus = $kegiatanOrJenis->kategori_materi_khusus;
        } else {
            $jenis = $kegiatanOrJenis;
        }

        // Kaderisasi Informal & Nonformal
        if ($jenis !== 'Formal') {
            $materi = $jenis === 'Informal'
                ? [
                    ['kategori_sesi' => 'Pengayaan', 'judul_sesi' => 'Pendalaman Ideologi, Wacana & Tradisi Intelektual', 'durasi_menit' => 120, 'wajib_hadir' => true],
                    ['kategori_sesi' => 'Pengayaan', 'judul_sesi' => 'Bedah Buku / Kajian Tematik Strategis', 'durasi_menit' => 120, 'wajib_hadir' => true],
                ]
                : [
                    ['kategori_sesi' => 'Pengayaan', 'judul_sesi' => 'Sesi Pembuka, Pengantar & Pemetaan Kebutuhan', 'durasi_menit' => 90, 'wajib_hadir' => true],
                    ['kategori_sesi' => 'Pengayaan', 'judul_sesi' => 'Praktik Keterampilan / Simulasi Lapangan', 'durasi_menit' => 150, 'wajib_hadir' => true],
                ];

            if (filled($kategoriKhusus)) {
                $materi[] = [
                    'kategori_sesi' => 'Materi Khusus',
                    'judul_sesi' => 'Materi Khusus (' . trim($kategoriKhusus) . ')',
                    'durasi_menit' => 120,
                    'wajib_hadir' => true,
                ];
            }

            $materi[] = [
                'kategori_sesi' => 'Forum / RTL',
                'judul_sesi' => 'Evaluasi & Rencana Tindak Lanjut (RTL)',
                'durasi_menit' => 90,
                'wajib_hadir' => true,
            ];

            return $materi;
        }

        // Kaderisasi Formal Berjenjang (Mapaba, PKD, PKL, PKN)
        $materi = match ($jenjang) {
            'Mapaba' => [
                ['kategori_sesi' => 'Materi Pokok', 'judul_sesi' => "Sejarah dan Doktrin Islam Ahlussunnah Wal Jama'ah", 'durasi_menit' => 120, 'wajib_hadir' => true],
                ['kategori_sesi' => 'Materi Pokok', 'judul_sesi' => 'Nilai Dasar Pergerakan PMII', 'durasi_menit' => 120, 'wajib_hadir' => true],
                ['kategori_sesi' => 'Materi Pokok', 'judul_sesi' => 'Sejarah dan Keorganisasian PMII', 'durasi_menit' => 90, 'wajib_hadir' => true],
                ['kategori_sesi' => 'Materi Pokok', 'judul_sesi' => 'Sejarah Negara-Bangsa Indonesia', 'durasi_menit' => 90, 'wajib_hadir' => true],
                ['kategori_sesi' => 'Materi Pokok', 'judul_sesi' => 'Kelembagaan Kopri dan Studi Gender', 'durasi_menit' => 90, 'wajib_hadir' => true],
            ],
            'PKD' => [
                ['kategori_sesi' => 'Materi Pokok', 'judul_sesi' => 'Materi 1: Aswaja Sebagai Haluan Organisasi PMII', 'durasi_menit' => 150, 'wajib_hadir' => true],
                ['kategori_sesi' => 'Materi Pokok', 'judul_sesi' => 'Materi 2: Nilai Dasar Pergerakan PMII', 'durasi_menit' => 150, 'wajib_hadir' => true],
                ['kategori_sesi' => 'Materi Pokok', 'judul_sesi' => 'Materi 3: Paradigma PMII', 'durasi_menit' => 120, 'wajib_hadir' => true],
                ['kategori_sesi' => 'Materi Pokok', 'judul_sesi' => 'Materi 4: Strategi Pengembangan PMII Berbasis Potensi Akademik dan Orientasi Profesi', 'durasi_menit' => 120, 'wajib_hadir' => true],
                ['kategori_sesi' => 'Materi Pokok', 'judul_sesi' => 'Materi 5: Pancasila dan Sistem Ketatanegaraan Indonesia', 'durasi_menit' => 120, 'wajib_hadir' => true],
                ['kategori_sesi' => 'Materi Pokok', 'judul_sesi' => 'Materi 6: Analisis Sosial dan Rekayasa Sosial', 'durasi_menit' => 120, 'wajib_hadir' => true],
                ['kategori_sesi' => 'Materi Pokok', 'judul_sesi' => 'Materi 7: Analisis Wacana dan Media Representatif Gender', 'durasi_menit' => 120, 'wajib_hadir' => true],
                ['kategori_sesi' => 'Materi Pokok', 'judul_sesi' => 'Materi 8: Analisis Kebijakan Kampus dan Pengelolaan Ruang Strategis Akademik', 'durasi_menit' => 120, 'wajib_hadir' => true],
                ['kategori_sesi' => 'Materi Pokok', 'judul_sesi' => 'Materi 9: Critical Thinking', 'durasi_menit' => 120, 'wajib_hadir' => true],
                ['kategori_sesi' => 'Materi Pokok', 'judul_sesi' => 'Materi 10: Nahdlatun Nisa', 'durasi_menit' => 120, 'wajib_hadir' => true],
            ],
            'PKL' => [
                ['kategori_sesi' => 'Materi Pokok', 'judul_sesi' => 'Aswaja Sebagai Manhaj Al-Fikr dan Manhaj Al-Harokah', 'durasi_menit' => 150, 'wajib_hadir' => true],
                ['kategori_sesi' => 'Materi Pokok', 'judul_sesi' => 'Strategi Taktik Gerakan dan Kepemimpinan Organisasi', 'durasi_menit' => 150, 'wajib_hadir' => true],
                ['kategori_sesi' => 'Materi Pokok', 'judul_sesi' => 'Analisis Kebijakan Publik dan Advokasi Anggaran', 'durasi_menit' => 150, 'wajib_hadir' => true],
                ['kategori_sesi' => 'Materi Pokok', 'judul_sesi' => 'Geopolitik, Geoekonomi dan Transformasi Digital', 'durasi_menit' => 120, 'wajib_hadir' => true],
                ['kategori_sesi' => 'Materi Pokok', 'judul_sesi' => 'Pengarusutamaan Gender dan Gerakan KOPRI', 'durasi_menit' => 120, 'wajib_hadir' => true],
            ],
            'PKN' => [
                ['kategori_sesi' => 'Materi Pokok', 'judul_sesi' => 'Peta Jalan Peradaban Aswaja dan Kebangsaan Global', 'durasi_menit' => 180, 'wajib_hadir' => true],
                ['kategori_sesi' => 'Materi Pokok', 'judul_sesi' => 'Kepemimpinan Strategis Nasional dan Rekayasa Kebijakan', 'durasi_menit' => 180, 'wajib_hadir' => true],
                ['kategori_sesi' => 'Materi Pokok', 'judul_sesi' => 'Ekonomi Politik Internasional dan Kedaulatan Bangsa', 'durasi_menit' => 150, 'wajib_hadir' => true],
            ],
            default => [
                ['kategori_sesi' => 'Materi Pokok', 'judul_sesi' => 'Sesi Pengantar & Orientasi Forum', 'durasi_menit' => 90, 'wajib_hadir' => true],
            ],
        };

        if (filled($kategoriKhusus)) {
            $materi[] = [
                'kategori_sesi' => 'Materi Khusus',
                'judul_sesi' => 'Materi Khusus (' . trim($kategoriKhusus) . ')',
                'durasi_menit' => $jenjang === 'Mapaba' ? 90 : 120,
                'wajib_hadir' => true,
            ];
        }

        if (in_array($jenjang, ['PKD', 'PKL', 'PKN'], true)) {
            $materi[] = [
                'kategori_sesi' => 'Pengayaan',
                'judul_sesi' => 'Focus Group Discussion (FGD)',
                'durasi_menit' => 120,
                'wajib_hadir' => true,
            ];
        }

        $materi[] = [
            'kategori_sesi' => 'Forum / RTL',
            'judul_sesi' => 'General Review & Rencana Tindak Lanjut (RTL)',
            'durasi_menit' => $jenjang === 'Mapaba' ? 90 : 120,
            'wajib_hadir' => true,
        ];

        return $materi;
    }

    /**
     * Alias agar tetap kompatibel dengan pemanggilan getSesiDefault() di controller.
     */
    public function getSesiDefault(string $jenis, string $jenjang, ?string $kategoriKhusus = null): array
    {
        return $this->getDefaultSessions($jenis, $jenjang, $kategoriKhusus);
    }

    /**
     * Katalog lengkap kombinasi Jenis|Jenjang untuk tabel checklist materi pada form create/edit.
     */
    public function semuaKatalogKurikulum(): array
    {
        $kombinasi = [
            ['Formal', 'Mapaba'],
            ['Formal', 'PKD'],
            ['Formal', 'PKL'],
            ['Formal', 'PKN'],
            ['Formal', 'Lainnya'],
            ['Informal', 'Mapaba'],
            ['Informal', 'PKD'],
            ['Informal', 'PKL'],
            ['Informal', 'PKN'],
            ['Informal', 'Lainnya'],
            ['Nonformal', 'Mapaba'],
            ['Nonformal', 'PKD'],
            ['Nonformal', 'PKL'],
            ['Nonformal', 'PKN'],
            ['Nonformal', 'Lainnya'],
        ];

        $katalog = [];
        foreach ($kombinasi as [$jenis, $jenjang]) {
            $katalog["{$jenis}|{$jenjang}"] = $this->getDefaultSessions($jenis, $jenjang);
        }

        return $katalog;
    }

    public function getDefaultKomponenPenilaian(): array
    {
        return [
            ['key' => 'screening', 'label' => 'Screening & Wawancara', 'bobot' => 20],
            ['key' => 'forum', 'label' => 'Keaktifan Forum & FGD', 'bobot' => 25],
            ['key' => 'tugas', 'label' => 'Resume / Makalah / Penugasan', 'bobot' => 25],
            ['key' => 'review', 'label' => 'General Review & Pemahaman', 'bobot' => 30],
        ];
    }

    /**
     * Alias agar tetap kompatibel dengan pemanggilan getKomponenPenilaianDefault() di controller.
     */
    public function getKomponenPenilaianDefault(): array
    {
        return $this->getDefaultKomponenPenilaian();
    }

    /**
     * Sinkronkan daftar sesi (baik dari checklist form maupun kurikulum default) ke tabel sesi_kaderisasi.
     */
    public function seedSessionsForAgenda(KegiatanKaderisasi $kegiatan, ?array $customItems = null): void
    {
        $items = ! empty($customItems)
            ? $customItems
            : $this->getDefaultSessions($kegiatan);

        $kegiatan->sesi()->delete();

        foreach ($items as $index => $item) {
            SesiKaderisasi::create([
                'kegiatan_id' => $kegiatan->id,
                'urutan' => $index + 1,
                'kategori_sesi' => $item['kategori_sesi'] ?? 'Materi Pokok',
                'judul_sesi' => $item['judul_sesi'],
                'durasi_menit' => (int) ($item['durasi_menit'] ?? 120),
                'wajib_hadir' => (bool) ($item['wajib_hadir'] ?? true),
                'status_absensi' => 'Tutup',
                'toleransi_menit' => 15,
            ]);
        }

        $kegiatan->update([
            'daftar_sesi' => array_values($items),
            'komponen_penilaian' => $kegiatan->komponen_penilaian ?: $this->getDefaultKomponenPenilaian(),
        ]);
    }

    /**
     * Hitung ulang persentase kehadiran peserta dan simpan ringkasan absensi per sesi ke kolom JSON absensi_sesi.
     */
    public function syncParticipantAttendance(PesertaKaderisasi $peserta): void
    {
        $sesiWajib = SesiKaderisasi::where('kegiatan_id', $peserta->kegiatan_id)
            ->where('wajib_hadir', true)
            ->orderBy('urutan')
            ->get();

        $records = AbsensiKaderisasi::where('peserta_id', $peserta->id)
            ->get()
            ->keyBy('sesi_id');

        $summary = [];
        $hadirCount = 0;

        foreach ($sesiWajib as $sesi) {
            $absen = $records->get($sesi->id);
            $status = $absen ? $absen->status_kehadiran : 'Belum Absen';

            if (in_array($status, ['Hadir', 'Terlambat', 'Izin', 'Sakit'], true)) {
                $hadirCount++;
            }

            $waktuAbsen = $absen?->waktu_checkin ?? $absen?->waktu_absen;

            $summary[] = [
                'sesi_id' => $sesi->id,
                'judul_sesi' => $sesi->judul_sesi,
                'kategori_sesi' => $sesi->kategori_sesi,
                'status' => $status,
                'metode' => $absen->metode_absen ?? null,
                'jarak_meter' => $absen->jarak_meter ?? null,
                'waktu_checkin' => $waktuAbsen ? \Illuminate\Support\Carbon::parse($waktuAbsen)->toDateTimeString() : null,
            ];
        }

        $total = max($sesiWajib->count(), 1);
        $persen = $sesiWajib->count() > 0 ? round(($hadirCount / $total) * 100, 2) : 0;

        $peserta->update([
            'absensi_sesi' => $summary,
            'persen_kehadiran' => $persen,
        ]);
    }
}
