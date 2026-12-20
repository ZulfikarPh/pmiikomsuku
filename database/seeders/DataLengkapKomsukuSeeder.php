<?php

namespace Database\Seeders;

use App\Models\AbsensiKaderisasi;
use App\Models\KegiatanKaderisasi;
use App\Models\KepengurusanRayon;
use App\Models\PanitiaKegiatan;
use App\Models\PesertaKaderisasi;
use App\Models\ProfilAnggota;
use App\Models\ProgramStudi;
use App\Models\Publikasi;
use App\Models\Rayon;
use App\Models\SesiKaderisasi;
use App\Models\User;
use App\Services\KaderisasiCurriculumService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class DataLengkapKomsukuSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        /** @var KaderisasiCurriculumService|null $curriculumService */
        $curriculumService = app()->bound(KaderisasiCurriculumService::class)
            ? app(KaderisasiCurriculumService::class)
            : null;

        // 1. Permissions & Roles (termasuk calon_anggota)
        $permissions = [
            'kelola anggota',
            'kelola kaderisasi',
            'evaluasi kaderisasi',
            'kelola publikasi',
            'review publikasi',
            'kelola role dan permission',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        $roleSuperadmin = Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);
        $roleAdminKom = Role::firstOrCreate(['name' => 'admin_komisariat', 'guard_name' => 'web']);
        $roleAdminRayon = Role::firstOrCreate(['name' => 'admin_rayon', 'guard_name' => 'web']);
        $rolePanitia = Role::firstOrCreate(['name' => 'panitia', 'guard_name' => 'web']);
        $roleAnggota = Role::firstOrCreate(['name' => 'anggota', 'guard_name' => 'web']);
        $roleCalonAnggota = Role::firstOrCreate(['name' => 'calon_anggota', 'guard_name' => 'web']);

        $roleSuperadmin->syncPermissions($permissions);
        $roleAdminKom->syncPermissions([
            'kelola anggota',
            'kelola kaderisasi',
            'evaluasi kaderisasi',
            'kelola publikasi',
            'review publikasi',
        ]);
        $roleAdminRayon->syncPermissions([
            'kelola anggota',
            'kelola kaderisasi',
            'evaluasi kaderisasi',
            'kelola publikasi',
            'review publikasi',
        ]);
        $rolePanitia->syncPermissions(['evaluasi kaderisasi']);
        $roleAnggota->syncPermissions(['kelola publikasi']);
        $roleCalonAnggota->syncPermissions([]);

        // 2. Data 5 Rayon Komisariat Sunan Kudus
        $dataRayon = [
            'tarbiyah' => [
                'nama_rayon' => 'Rayon Tarbiyah',
                'slug' => 'tarbiyah',
                'fakultas' => 'Fakultas Tarbiyah',
                'deskripsi' => 'Basis pergerakan mahasiswa PMII di lingkungan Fakultas Tarbiyah.',
            ],
            'syariah' => [
                'nama_rayon' => 'Rayon Syariah',
                'slug' => 'syariah',
                'fakultas' => 'Fakultas Syariah',
                'deskripsi' => 'Basis pergerakan mahasiswa PMII di lingkungan Fakultas Syariah.',
            ],
            'ushuluddin' => [
                'nama_rayon' => 'Rayon Ushuluddin',
                'slug' => 'ushuluddin',
                'fakultas' => 'Fakultas Ushuluddin',
                'deskripsi' => 'Basis pergerakan mahasiswa PMII di lingkungan Fakultas Ushuluddin.',
            ],
            'dakwah' => [
                'nama_rayon' => 'Rayon Dakwah',
                'slug' => 'dakwah',
                'fakultas' => 'Fakultas Dakwah dan Komunikasi Islam',
                'deskripsi' => 'Basis pergerakan mahasiswa PMII di lingkungan Fakultas Dakwah dan Komunikasi Islam.',
            ],
            'febi' => [
                'nama_rayon' => 'Rayon Ekonomi dan Bisnis Islam',
                'slug' => 'febi',
                'fakultas' => 'Fakultas Ekonomi dan Bisnis Islam',
                'deskripsi' => 'Basis pergerakan mahasiswa PMII di lingkungan Fakultas Ekonomi dan Bisnis Islam.',
            ],
        ];

        $rayonModels = [];
        foreach ($dataRayon as $key => $item) {
            $rayonModels[$key] = Rayon::updateOrCreate(['slug' => $item['slug']], $item);
        }

        // 3. Master Program Studi per Rayon
        $masterProdi = [
            'PAI' => ['tarbiyah', 'Pendidikan Agama Islam', 'Fakultas Tarbiyah', 'S1'],
            'TBI' => ['tarbiyah', 'Tadris Bahasa Inggris', 'Fakultas Tarbiyah', 'S1'],
            'PGMI' => ['tarbiyah', 'Pendidikan Guru Madrasah Ibtidaiyah', 'Fakultas Tarbiyah', 'S1'],
            'TMM' => ['tarbiyah', 'Tadris Matematika', 'Fakultas Tarbiyah', 'S1'],
            'MPI' => ['tarbiyah', 'Manajemen Pendidikan Islam', 'Fakultas Tarbiyah', 'S1'],
            'HSI' => ['syariah', 'Hukum Keluarga Islam', 'Fakultas Syariah', 'S1'],
            'HES' => ['syariah', 'Hukum Ekonomi Syariah', 'Fakultas Syariah', 'S1'],
            'AFI' => ['ushuluddin', 'Aqidah dan Filsafat Islam', 'Fakultas Ushuluddin', 'S1'],
            'IAT' => ['ushuluddin', 'Ilmu Al-Qur\'an dan Tafsir', 'Fakultas Ushuluddin', 'S1'],
            'ILHA' => ['ushuluddin', 'Ilmu Hadis', 'Fakultas Ushuluddin', 'S1'],
            'KPI' => ['dakwah', 'Komunikasi dan Penyiaran Islam', 'Fakultas Dakwah dan Komunikasi Islam', 'S1'],
            'BKI' => ['dakwah', 'Bimbingan Konseling Islam', 'Fakultas Dakwah dan Komunikasi Islam', 'S1'],
            'MD' => ['dakwah', 'Manajemen Dakwah', 'Fakultas Dakwah dan Komunikasi Islam', 'S1'],
            'ES' => ['febi', 'Ekonomi Syariah', 'Fakultas Ekonomi dan Bisnis Islam', 'S1'],
            'PS' => ['febi', 'Perbankan Syariah', 'Fakultas Ekonomi dan Bisnis Islam', 'S1'],
            'AKS' => ['febi', 'Akuntansi Syariah', 'Fakultas Ekonomi dan Bisnis Islam', 'S1'],
        ];

        $prodiByNama = [];
        foreach ($masterProdi as $kode => [$slugRayon, $namaProdi, $fakultas, $jenjangPendidikan]) {
            $prodi = ProgramStudi::updateOrCreate(
                ['kode_prodi' => $kode],
                [
                    'rayon_id' => $rayonModels[$slugRayon]->id,
                    'nama_prodi' => $namaProdi,
                    'fakultas' => $fakultas,
                    'jenjang_pendidikan' => $jenjangPendidikan,
                    'is_aktif' => true,
                ]
            );
            $prodiByNama[$namaProdi] = $prodi;
        }

        // Helper profil_anggota termasuk field yang masuk $guarded
        $upsertProfil = function (User $user, array $attributes) use ($prodiByNama): ProfilAnggota {
            $programStudiNama = $attributes['program_studi'] ?? null;
            $programStudiId = $attributes['program_studi_id']
                ?? ($programStudiNama && isset($prodiByNama[$programStudiNama]) ? $prodiByNama[$programStudiNama]->id : null);

            unset($attributes['program_studi']);

            $profil = ProfilAnggota::withTrashed()->firstOrNew(['user_id' => $user->id]);
            if ($profil->trashed()) {
                $profil->restore();
            }

            $profil->fill(array_merge([
                'program_studi_id' => $programStudiId,
                'status_aktif' => 'Aktif',
            ], $attributes));

            foreach ([
                'nia',
                'jenjang_terakhir',
                'status_keanggotaan',
                'status_aktif',
                'diverifikasi_oleh',
                'diverifikasi_pada',
                'catatan_admin',
            ] as $guardedKey) {
                if (array_key_exists($guardedKey, $attributes)) {
                    $profil->{$guardedKey} = $attributes[$guardedKey];
                }
            }

            $profil->save();

            return $profil;
        };

        $passwordDefault = Hash::make('Sahabat2026!');

        // 4. Akun Superadmin & Admin Komisariat
        $superadmin = User::updateOrCreate(
            ['email' => 'admin@pmiikomsuku.or.id'],
            [
                'name' => 'Superadmin Komisariat Sunan Kudus',
                'password' => $passwordDefault,
                'email_verified_at' => now(),
            ]
        );
        $superadmin->syncRoles(['superadmin']);

        $adminKom = User::updateOrCreate(
            ['email' => 'komisariat@pmiikomsuku.or.id'],
            [
                'name' => 'Ahmad Fikri Maulana (Ketua Komisariat)',
                'password' => $passwordDefault,
                'email_verified_at' => now(),
            ]
        );
        $adminKom->syncRoles(['admin_komisariat']);
        $upsertProfil($adminKom, [
            'rayon_id' => $rayonModels['tarbiyah']->id,
            'nim' => '2110110001',
            'nia' => 'NIA-KSK-2023-0001',
            'program_studi' => 'Pendidikan Agama Islam',
            'no_hp' => '081211110001',
            'angkatan' => 2021,
            'alamat' => 'Desa Bae, Kec. Bae, Kab. Kudus',
            'jenis_kelamin' => 'L',
            'jenjang_terakhir' => 'PKL',
            'minat_bakat' => 'Kepemimpinan, Advokasi Kebijakan, Kajian Keislaman',
            'status_keanggotaan' => 'Anggota',
            'status_aktif' => 'Aktif',
            'diverifikasi_oleh' => $superadmin->id,
            'diverifikasi_pada' => now(),
        ]);

        // 5. Akun 5 Admin Rayon & Kepengurusan Rayon
        $adminRayonData = [
            ['tarbiyah', 'admin.tarbiyah@pmiikomsuku.or.id', 'Siti Nurul Hidayah', '2210110012', 'NIA-KSK-2024-0011', 'Tadris Bahasa Inggris', 'P', 'PKD', 'Desa Gondangmanis, Kudus', '081322110012'],
            ['syariah', 'admin.syariah@pmiikomsuku.or.id', 'Muhammad Syafi\'i', '2220110015', 'NIA-KSK-2024-0012', 'Hukum Keluarga Islam', 'L', 'PKD', 'Desa Jati Kulon, Kudus', '081322200015'],
            ['ushuluddin', 'admin.ushuluddin@pmiikomsuku.or.id', 'Laila Rahmawati', '2230110018', 'NIA-KSK-2024-0013', 'Ilmu Al-Qur\'an dan Tafsir', 'P', 'PKD', 'Desa Hadipolo, Jekulo, Kudus', '081322300018'],
            ['dakwah', 'admin.dakwah@pmiikomsuku.or.id', 'Rizki Pratama Putra', '2240110021', 'NIA-KSK-2024-0014', 'Komunikasi dan Penyiaran Islam', 'L', 'PKD', 'Desa Rendeng, Kota Kudus', '081322400021'],
            ['febi', 'admin.febi@pmiikomsuku.or.id', 'Nadia Putri Azzahra', '2250110024', 'NIA-KSK-2024-0015', 'Ekonomi Syariah', 'P', 'PKD', 'Desa Kaliwungu, Kudus', '081322500024'],
        ];

        foreach ($adminRayonData as [$slugRayon, $email, $nama, $nim, $nia, $prodi, $jk, $jenjang, $alamat, $hp]) {
            $u = User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $nama,
                    'password' => $passwordDefault,
                    'email_verified_at' => now(),
                ]
            );
            $u->syncRoles(['admin_rayon']);

            $profilRayonAdmin = $upsertProfil($u, [
                'rayon_id' => $rayonModels[$slugRayon]->id,
                'nim' => $nim,
                'nia' => $nia,
                'program_studi' => $prodi,
                'no_hp' => $hp,
                'angkatan' => 2022,
                'alamat' => $alamat,
                'jenis_kelamin' => $jk,
                'jenjang_terakhir' => $jenjang,
                'minat_bakat' => 'Manajemen Organisasi, Kaderisasi',
                'status_keanggotaan' => 'Anggota',
                'status_aktif' => 'Aktif',
                'diverifikasi_oleh' => $superadmin->id,
                'diverifikasi_pada' => now(),
            ]);

            KepengurusanRayon::updateOrCreate(
                [
                    'rayon_id' => $rayonModels[$slugRayon]->id,
                    'profil_anggota_id' => $profilRayonAdmin->id,
                    'jabatan' => 'Ketua Rayon',
                ],
                [
                    'user_id' => $u->id,
                    'periode' => '2025-2026',
                    'is_aktif' => true,
                ]
            );
        }

        // 6. Akun Panitia Kaderisasi
        $panitia1 = User::updateOrCreate(
            ['email' => 'panitia.mapaba@pmiikomsuku.or.id'],
            [
                'name' => 'Dimas Bagus Saputra (Panitia Mapaba)',
                'password' => $passwordDefault,
                'email_verified_at' => now(),
            ]
        );
        $panitia1->syncRoles(['panitia', 'anggota']);
        $upsertProfil($panitia1, [
            'rayon_id' => $rayonModels['tarbiyah']->id,
            'nim' => '2310110045',
            'nia' => 'NIA-KSK-2024-0045',
            'program_studi' => 'Pendidikan Guru Madrasah Ibtidaiyah',
            'no_hp' => '085711223344',
            'angkatan' => 2023,
            'alamat' => 'Desa Dersalam, Bae, Kudus',
            'jenis_kelamin' => 'L',
            'jenjang_terakhir' => 'PKD',
            'minat_bakat' => 'Fasilitator Pelatihan, Desain Grafis',
            'status_keanggotaan' => 'Anggota',
            'status_aktif' => 'Aktif',
            'diverifikasi_oleh' => $superadmin->id,
            'diverifikasi_pada' => now(),
        ]);

        // 7. Data 15 Calon Anggota, Anggota, dan Alumni lintas 5 Rayon
        $daftarSahabat = [
            ['sahabat1@pmiikomsuku.or.id', 'M. Zaki Al-Ghifari', 'tarbiyah', '2410110101', null, 'Pendidikan Agama Islam', 2024, 'L', null, 'Calon Anggota', 'Public Speaking, Debat'],
            ['sahabat2@pmiikomsuku.or.id', 'Aisyah Zahra Kamila', 'tarbiyah', '2410110102', 'NIA-KSK-2025-0102', 'Tadris Matematika', 2024, 'P', 'Mapaba', 'Anggota', 'Kepenulisan Esai, Riset'],
            ['sahabat3@pmiikomsuku.or.id', 'Fajar Shodiq', 'tarbiyah', '2310110103', 'NIA-KSK-2024-0103', 'Manajemen Pendidikan Islam', 2023, 'L', 'PKD', 'Anggota', 'Advokasi Kampus, Jurnalistik'],
            ['sahabat4@pmiikomsuku.or.id', 'Dewi Anggraini', 'syariah', '2420110104', null, 'Hukum Ekonomi Syariah', 2024, 'P', null, 'Calon Anggota', 'Kajian Hukum, Fotografi'],
            ['sahabat5@pmiikomsuku.or.id', 'Lukman Hakim', 'syariah', '2320110105', 'NIA-KSK-2024-0105', 'Hukum Keluarga Islam', 2023, 'L', 'Mapaba', 'Anggota', 'Diskusi Konstitusi, Olahraga'],
            ['sahabat6@pmiikomsuku.or.id', 'Nisaul Khoiriyah', 'syariah', '2220110106', 'NIA-KSK-2023-0106', 'Hukum Ekonomi Syariah', 2022, 'P', 'PKD', 'Anggota', 'KOPRI, Kesetaraan Gender'],
            ['sahabat7@pmiikomsuku.or.id', 'Irfan Maulana', 'ushuluddin', '2430110107', null, 'Aqidah dan Filsafat Islam', 2024, 'L', null, 'Calon Anggota', 'Filsafat, Teater'],
            ['sahabat8@pmiikomsuku.or.id', 'Zahrotun Nafisah', 'ushuluddin', '2330110108', 'NIA-KSK-2024-0108', 'Ilmu Hadis', 2023, 'P', 'Mapaba', 'Anggota', 'Kajian Turats, Kaligrafi'],
            ['sahabat9@pmiikomsuku.or.id', 'Bagas Prasetyo', 'dakwah', '2440110109', null, 'Bimbingan Konseling Islam', 2024, 'L', null, 'Calon Anggota', 'Videografi, Editing'],
            ['sahabat10@pmiikomsuku.or.id', 'Fitriani Rahma', 'dakwah', '2340110110', 'NIA-KSK-2024-0110', 'Komunikasi dan Penyiaran Islam', 2023, 'P', 'Mapaba', 'Anggota', 'MC, Jurnalistik Kampus'],
            ['sahabat11@pmiikomsuku.or.id', 'Hendra Wijaya', 'dakwah', '2240110111', 'NIA-KSK-2023-0111', 'Manajemen Dakwah', 2022, 'L', 'PKD', 'Anggota', 'Event Organizer, Desain'],
            ['sahabat12@pmiikomsuku.or.id', 'Salma Salsabila', 'febi', '2450110112', null, 'Perbankan Syariah', 2024, 'P', null, 'Calon Anggota', 'Kewirausahaan, Akuntansi'],
            ['sahabat13@pmiikomsuku.or.id', 'Rendi Kurniawan', 'febi', '2350110113', 'NIA-KSK-2024-0113', 'Ekonomi Syariah', 2023, 'L', 'Mapaba', 'Anggota', 'Analisis Ekonomi, Futsal'],
            ['sahabat14@pmiikomsuku.or.id', 'Umi Kulsum', 'febi', '2250110114', 'NIA-KSK-2023-0114', 'Akuntansi Syariah', 2022, 'P', 'PKD', 'Anggota', 'Kewirausahaan Sosial'],
            ['alumni1@pmiikomsuku.or.id', 'H. Abdul Aziz, M.Pd.', 'tarbiyah', '1810110099', 'NIA-KSK-2019-0099', 'Pendidikan Agama Islam', 2018, 'L', 'PKL', 'Alumni', 'Pendidikan, Sosial Kemasyarakatan'],
        ];

        $userSahabat = [];
        foreach ($daftarSahabat as $idx => [$email, $nama, $slugRayon, $nim, $nia, $prodi, $angkatan, $jk, $jenjang, $statusKeanggotaan, $minat]) {
            $u = User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $nama,
                    'password' => $passwordDefault,
                    'email_verified_at' => now(),
                ]
            );
            $u->syncRoles([$statusKeanggotaan === 'Calon Anggota' ? 'calon_anggota' : 'anggota']);

            $upsertProfil($u, [
                'rayon_id' => $rayonModels[$slugRayon]->id,
                'nim' => $nim,
                'nia' => $nia,
                'program_studi' => $prodi,
                'no_hp' => '0821' . str_pad((string) (10000000 + $idx), 8, '0', STR_PAD_LEFT),
                'angkatan' => $angkatan,
                'alamat' => 'Kabupaten Kudus, Jawa Tengah',
                'jenis_kelamin' => $jk,
                'jenjang_terakhir' => $jenjang,
                'minat_bakat' => $minat,
                'status_keanggotaan' => $statusKeanggotaan,
                'status_aktif' => 'Aktif',
                'diverifikasi_oleh' => $statusKeanggotaan === 'Calon Anggota' ? null : $superadmin->id,
                'diverifikasi_pada' => $statusKeanggotaan === 'Calon Anggota' ? null : now(),
            ]);

            $userSahabat[$email] = $u;
        }

        // Helper seed sesi langsung ke tabel sesi_kaderisasi (single source of truth)
        $seedSesiLangsung = function (KegiatanKaderisasi $agenda): void {
            $items = match ($agenda->jenjang) {
                'Mapaba' => [
                    ['Materi Pokok', 'Sejarah dan Doktrin Islam Ahlussunnah Wal Jama\'ah', 120, true],
                    ['Materi Pokok', 'Nilai Dasar Pergerakan PMII', 120, true],
                    ['Materi Pokok', 'Sejarah dan Keorganisasian PMII', 90, true],
                    ['Materi Pokok', 'Sejarah Negara-Bangsa Indonesia', 90, true],
                    ['Materi Pokok', 'Kelembagaan Kopri dan Studi Gender', 90, true],
                    ['Materi Khusus', 'Materi Khusus (' . ($agenda->kategori_materi_khusus ?: 'Pengembangan Basis') . ')', 90, true],
                    ['Forum / RTL', 'General Review & Rencana Tindak Lanjut (RTL)', 90, true],
                ],
                'PKD' => [
                    ['Materi Pokok', 'Aswaja sebagai Manhajul Fikr wal Harakah', 120, true],
                    ['Materi Pokok', 'Analisis Sosial dan Pemetaan Gerakan', 120, true],
                    ['Materi Pokok', 'Strategi Pengembangan Organisasi & Kaderisasi', 90, true],
                    ['Materi Khusus', 'Materi Khusus (' . ($agenda->kategori_materi_khusus ?: 'Advokasi & Kebijakan') . ')', 90, true],
                    ['Forum / RTL', 'Rencana Tindak Lanjut (RTL) Pasca-PKD', 90, true],
                ],
                default => [
                    ['Pengayaan', 'Sesi 1: ' . $agenda->nama_kegiatan, 90, true],
                    ['Forum / RTL', 'Diskusi & Tindak Lanjut', 60, true],
                ],
            };

            foreach ($items as $i => [$kategoriSesi, $judulSesi, $durasiMenit, $wajibHadir]) {
                $urutan = $i + 1;
                SesiKaderisasi::updateOrCreate(
                    [
                        'kegiatan_id' => $agenda->id,
                        'urutan' => $urutan,
                    ],
                    [
                        'kategori_sesi' => $kategoriSesi,
                        'judul_sesi' => $judulSesi,
                        'durasi_menit' => $durasiMenit,
                        'wajib_hadir' => $wajibHadir,
                        'status_absensi' => 'Tutup',
                        'buka_absensi' => false,
                        'kode_sesi' => strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $agenda->slug), 0, 6)) . '-S' . $urutan,
                        'qr_token' => hash('sha256', $agenda->id . ':' . $urutan . ':' . $agenda->slug),
                    ]
                );
            }
        };

        $defaultKomponenPenilaian = [
            'screening' => 20,
            'forum' => 30,
            'tugas' => 25,
            'review' => 25,
        ];

        // 8. Agenda Kegiatan Kaderisasi (Formal, Informal, Nonformal)
        $mapabaTarbiyah = KegiatanKaderisasi::updateOrCreate(
            ['nama_kegiatan' => 'MAPABA Raya Rayon Tarbiyah 2026'],
            [
                'slug' => Str::slug('MAPABA Raya Rayon Tarbiyah 2026'),
                'rayon_id' => $rayonModels['tarbiyah']->id,
                'jenis_kaderisasi' => 'Formal',
                'jenjang' => 'Mapaba',
                'kategori_materi_khusus' => 'Rumpun Ilmu Keagamaan Islam (Islamic Studies)',
                'tanggal_mulai' => now()->addDays(5)->toDateString(),
                'tanggal_selesai' => now()->addDays(7)->toDateString(),
                'lokasi' => 'Gedung MWCNU Bae, Kudus',
                'status_kegiatan' => 'Aktif',
                'min_persen_kehadiran' => 80,
                'komponen_penilaian' => $defaultKomponenPenilaian,
                'buka_pendaftaran' => true,
            ]
        );
        $seedSesiLangsung($mapabaTarbiyah);

        $mapabaSyariah = KegiatanKaderisasi::updateOrCreate(
            ['nama_kegiatan' => 'MAPABA Rayon Syariah 2026'],
            [
                'slug' => Str::slug('MAPABA Rayon Syariah 2026'),
                'rayon_id' => $rayonModels['syariah']->id,
                'jenis_kaderisasi' => 'Formal',
                'jenjang' => 'Mapaba',
                'kategori_materi_khusus' => 'Rumpun Ilmu Non-Eksakta',
                'tanggal_mulai' => now()->addDays(12)->toDateString(),
                'tanggal_selesai' => now()->addDays(14)->toDateString(),
                'lokasi' => 'Aula Pondok Pesantren Al-Mawaddah, Kudus',
                'status_kegiatan' => 'Aktif',
                'min_persen_kehadiran' => 80,
                'komponen_penilaian' => $defaultKomponenPenilaian,
                'buka_pendaftaran' => true,
            ]
        );
        $seedSesiLangsung($mapabaSyariah);

        $pkdKomisariat = KegiatanKaderisasi::updateOrCreate(
            ['nama_kegiatan' => 'Pelatihan Kader Dasar (PKD) Komisariat Sunan Kudus 2026'],
            [
                'slug' => Str::slug('Pelatihan Kader Dasar (PKD) Komisariat Sunan Kudus 2026'),
                'rayon_id' => null,
                'jenis_kaderisasi' => 'Formal',
                'jenjang' => 'PKD',
                'syarat_jenjang' => 'Mapaba',
                'kategori_materi_khusus' => 'Kajian Advokasi & Basis Perguruan Tinggi',
                'tanggal_mulai' => now()->addDays(20)->toDateString(),
                'tanggal_selesai' => now()->addDays(23)->toDateString(),
                'lokasi' => 'Balai Diklat Keagamaan / Gedung PCNU Kudus',
                'status_kegiatan' => 'Aktif',
                'min_persen_kehadiran' => 85,
                'komponen_penilaian' => $defaultKomponenPenilaian,
                'buka_pendaftaran' => true,
            ]
        );
        $seedSesiLangsung($pkdKomisariat);

        $sekolahJurnalistik = KegiatanKaderisasi::updateOrCreate(
            ['nama_kegiatan' => 'Sekolah Jurnalistik & Literasi Digital Kader'],
            [
                'slug' => Str::slug('Sekolah Jurnalistik & Literasi Digital Kader'),
                'rayon_id' => null,
                'jenis_kaderisasi' => 'Nonformal',
                'jenjang' => 'Lainnya',
                'kategori_materi_khusus' => 'Kepenulisan & Media Kader',
                'tanggal_mulai' => now()->subDays(10)->toDateString(),
                'tanggal_selesai' => now()->subDays(9)->toDateString(),
                'lokasi' => 'Basecamp Komisariat Sunan Kudus',
                'status_kegiatan' => 'Selesai',
                'min_persen_kehadiran' => 75,
                'komponen_penilaian' => $defaultKomponenPenilaian,
                'buka_pendaftaran' => false,
            ]
        );
        $seedSesiLangsung($sekolahJurnalistik);

        $ngajiFilsafat = KegiatanKaderisasi::updateOrCreate(
            ['nama_kegiatan' => 'Ngaji Filsafat & Kopdar Pergerakan'],
            [
                'slug' => Str::slug('Ngaji Filsafat & Kopdar Pergerakan'),
                'rayon_id' => $rayonModels['dakwah']->id,
                'jenis_kaderisasi' => 'Informal',
                'jenjang' => 'Lainnya',
                'kategori_materi_khusus' => 'Kajian Pemikiran',
                'tanggal_mulai' => now()->addDays(3)->toDateString(),
                'tanggal_selesai' => now()->addDays(3)->toDateString(),
                'lokasi' => 'Angkringan Literasi Kudus',
                'status_kegiatan' => 'Aktif',
                'min_persen_kehadiran' => 50,
                'komponen_penilaian' => $defaultKomponenPenilaian,
                'buka_pendaftaran' => true,
            ]
        );
        $seedSesiLangsung($ngajiFilsafat);

        foreach ([$mapabaTarbiyah, $mapabaSyariah, $pkdKomisariat] as $agendaFormal) {
            PanitiaKegiatan::updateOrCreate(
                ['kegiatan_id' => $agendaFormal->id, 'user_id' => $panitia1->id],
                ['jabatan_panitia' => 'Tim Absensi & Evaluasi']
            );
        }

        // Sinkronisasi rekap kehadiran peserta dari tabel absensi_kaderisasi
        $syncAttendance = function (PesertaKaderisasi $peserta, array $hadirIndexes, ?int $approverId = null) use ($curriculumService): void {
            $sesiList = SesiKaderisasi::where('kegiatan_id', $peserta->kegiatan_id)
                ->orderBy('urutan')
                ->get()
                ->values();

            foreach ($sesiList as $idx => $sesi) {
                $hadir = in_array($idx, $hadirIndexes, true);
                AbsensiKaderisasi::updateOrCreate(
                    ['sesi_id' => $sesi->id, 'peserta_id' => $peserta->id],
                    [
                        'status_kehadiran' => $hadir ? 'Hadir' : 'Alpa',
                        'metode_absen' => 'Mandiri',
                        'waktu_checkin' => $hadir ? now() : null,
                        'keterangan' => $hadir ? 'Hadir pada sesi' : 'Belum/tidak hadir',
                        'diubah_oleh' => $approverId,
                    ]
                );
            }

            if ($curriculumService && method_exists($curriculumService, 'syncParticipantAttendance')) {
                $curriculumService->syncParticipantAttendance($peserta);

                return;
            }

            $wajibIds = $sesiList->where('wajib_hadir', true)->pluck('id');
            $totalWajib = $wajibIds->count();
            $hadirCount = AbsensiKaderisasi::where('peserta_id', $peserta->id)
                ->whereIn('sesi_id', $wajibIds)
                ->whereIn('status_kehadiran', ['Hadir', 'Terlambat'])
                ->count();

            $persen = $totalWajib > 0 ? round(($hadirCount / $totalWajib) * 100, 2) : 0.00;

            $peserta->update([
                'jumlah_sesi_hadir' => $hadirCount,
                'total_sesi_wajib' => $totalWajib,
                'persen_kehadiran' => $persen,
            ]);
        };

        // 9. Peserta Kaderisasi + Evaluasi & RTL
        $p1 = PesertaKaderisasi::updateOrCreate(
            ['kegiatan_id' => $mapabaTarbiyah->id, 'user_id' => $userSahabat['sahabat2@pmiikomsuku.or.id']->id],
            [
                'rayon_tujuan_id' => $rayonModels['tarbiyah']->id,
                'kelompok' => 'Kelompok Al-Ghazali',
                'status_pendaftaran' => 'Aktif',
                'data_pendaftaran' => [
                    'fakultas_prodi' => 'Tadris Matematika',
                    'motivasi' => 'Memperdalam pemahaman Aswaja, NDP, dan gerakan mahasiswa.',
                ],
                'nilai_peserta' => [
                    'screening' => 90,
                    'forum' => 88,
                    'tugas' => 87,
                    'review' => 92,
                ],
                'nilai_akhir' => 89.25,
                'catatan_evaluasi' => 'Aktif dalam diskusi dan menyelesaikan seluruh penugasan materi pokok.',
                'rtl' => 'Mengikuti kajian kelompok kecil (3-4 orang) Rayon Tarbiyah & bimbingan kepenulisan.',
                'status_kelulusan' => 'Lulus / ACC',
                'nomor_piagam' => 'PMII-KSK/MAPABA/202607/0001',
                'disetujui_oleh' => $superadmin->id,
                'disetujui_pada' => now(),
            ]
        );
        $syncAttendance($p1, [0, 1, 2, 3, 4, 5, 6], $superadmin->id);

        $p2 = PesertaKaderisasi::updateOrCreate(
            ['kegiatan_id' => $mapabaTarbiyah->id, 'user_id' => $userSahabat['sahabat1@pmiikomsuku.or.id']->id],
            [
                'rayon_tujuan_id' => $rayonModels['tarbiyah']->id,
                'kelompok' => 'Kelompok Al-Ghazali',
                'status_pendaftaran' => 'Lolos Screening',
                'data_pendaftaran' => [
                    'fakultas_prodi' => 'Pendidikan Agama Islam',
                    'motivasi' => 'Belajar berorganisasi dan berkhidmat di lingkungan kampus.',
                ],
                'nilai_peserta' => [
                    'screening' => 80,
                    'forum' => 78,
                    'tugas' => 0,
                    'review' => 0,
                ],
                'catatan_evaluasi' => 'Proses forum berjalan, menunggu penyelesaian sisa sesi dan resume.',
                'rtl' => 'Pendampingan awal anggota baru Rayon Tarbiyah.',
                'status_kelulusan' => 'Menunggu',
            ]
        );
        $syncAttendance($p2, [0, 1]);

        $p3 = PesertaKaderisasi::updateOrCreate(
            ['kegiatan_id' => $mapabaSyariah->id, 'user_id' => $userSahabat['sahabat4@pmiikomsuku.or.id']->id],
            [
                'rayon_tujuan_id' => $rayonModels['syariah']->id,
                'kelompok' => 'Kelompok Asy-Syafi\'i',
                'status_pendaftaran' => 'Terverifikasi',
                'data_pendaftaran' => [
                    'fakultas_prodi' => 'Hukum Ekonomi Syariah',
                    'motivasi' => 'Mengembangkan wawasan keislaman, keindonesiaan, dan hukum.',
                ],
                'nilai_peserta' => [
                    'screening' => 0,
                    'forum' => 0,
                    'tugas' => 0,
                    'review' => 0,
                ],
                'status_kelulusan' => 'Menunggu',
            ]
        );
        $syncAttendance($p3, []);

        $p4 = PesertaKaderisasi::updateOrCreate(
            ['kegiatan_id' => $pkdKomisariat->id, 'user_id' => $userSahabat['sahabat5@pmiikomsuku.or.id']->id],
            [
                'rayon_tujuan_id' => $rayonModels['syariah']->id,
                'kelompok' => 'Kelas A',
                'status_pendaftaran' => 'Aktif',
                'data_pendaftaran' => [
                    'fakultas_prodi' => 'Hukum Keluarga Islam',
                    'riwayat_kaderisasi' => 'MAPABA Rayon Syariah',
                    'motivasi' => 'Memperdalam analisis sosial dan strategi gerakan kader.',
                ],
                'nilai_peserta' => [
                    'screening' => 85,
                    'forum' => 82,
                    'tugas' => 0,
                    'review' => 0,
                ],
                'rtl' => 'Penyusunan draf kajian analisis kebijakan & advokasi.',
                'status_kelulusan' => 'Menunggu',
            ]
        );
        $syncAttendance($p4, [0, 1, 2]);

        $p5 = PesertaKaderisasi::updateOrCreate(
            ['kegiatan_id' => $pkdKomisariat->id, 'user_id' => $userSahabat['sahabat10@pmiikomsuku.or.id']->id],
            [
                'rayon_tujuan_id' => $rayonModels['dakwah']->id,
                'kelompok' => 'Kelas A',
                'status_pendaftaran' => 'Aktif',
                'data_pendaftaran' => [
                    'fakultas_prodi' => 'Komunikasi dan Penyiaran Islam',
                    'riwayat_kaderisasi' => 'MAPABA Rayon Dakwah',
                    'motivasi' => 'Menguatkan kapasitas intelektual dan pengorganisasian.',
                ],
                'nilai_peserta' => [
                    'screening' => 94,
                    'forum' => 91,
                    'tugas' => 89,
                    'review' => 92,
                ],
                'nilai_akhir' => 91.50,
                'catatan_evaluasi' => 'Memenuhi seluruh standar kehadiran dan penugasan PKD.',
                'rtl' => 'Merumuskan modul kajian media & pengorganisasian kader.',
                'status_kelulusan' => 'Lulus / ACC',
                'nomor_piagam' => 'PMII-KSK/PKD/202607/0002',
                'disetujui_oleh' => $adminKom->id,
                'disetujui_pada' => now(),
            ]
        );
        $syncAttendance($p5, [0, 1, 2, 3, 4], $adminKom->id);

        $p6 = PesertaKaderisasi::updateOrCreate(
            ['kegiatan_id' => $sekolahJurnalistik->id, 'user_id' => $userSahabat['sahabat3@pmiikomsuku.or.id']->id],
            [
                'rayon_tujuan_id' => $rayonModels['tarbiyah']->id,
                'kelompok' => 'Kelas Redaksi',
                'status_pendaftaran' => 'Aktif',
                'data_pendaftaran' => [
                    'fakultas_prodi' => 'Manajemen Pendidikan Islam',
                    'motivasi' => 'Mengasah keterampilan reportase dan penulisan opini.',
                ],
                'nilai_peserta' => [
                    'screening' => 90,
                    'forum' => 92,
                    'tugas' => 93,
                    'review' => 91,
                ],
                'nilai_akhir' => 91.50,
                'rtl' => 'Menulis minimal 2 artikel/opini di kanal publikasi Komisariat/Rayon.',
                'status_kelulusan' => 'Lulus / ACC',
                'nomor_piagam' => 'PMII-KSK/NONFORMAL/202607/0003',
                'disetujui_oleh' => $adminKom->id,
                'disetujui_pada' => now(),
            ]
        );
        $syncAttendance($p6, [0, 1], $adminKom->id);

        // 10. Contoh Publikasi (Terbit & Menunggu Review)
        Publikasi::updateOrCreate(
            ['slug' => 'merawat-tradisi-intelektual-kader-pmii-sunan-kudus'],
            [
                'penulis_id' => $userSahabat['sahabat3@pmiikomsuku.or.id']->id,
                'rayon_id' => $rayonModels['tarbiyah']->id,
                'judul' => 'Merawat Tradisi Intelektual Kader PMII Sunan Kudus di Era Digital',
                'kategori' => 'Artikel',
                'isi_konten' => "Tradisi literasi dan diskusi kritis merupakan napas utama pergerakan mahasiswa. Di lingkungan PMII Komisariat Sunan Kudus, penguatan nalar kritis yang berpijak pada nilai-nilai Ahlussunnah wal Jamaah menjadi fondasi penting agar kader tidak sekadar menjadi konsumen informasi di ruang digital, melainkan produsen gagasan yang solutif bagi masyarakat.\n\nMelalui kaderisasi berjenjang mulai dari Mapaba hingga PKD, setiap sahabat diajak membaca realitas sosial di sekitarnya secara tajam dan empatik.",
                'status_publikasi' => 'Terbit',
                'reviewer_id' => $adminKom->id,
            ]
        );

        Publikasi::updateOrCreate(
            ['slug' => 'pelantikan-dan-raker-pengurus-komisariat-sunan-kudus'],
            [
                'penulis_id' => $adminKom->id,
                'rayon_id' => null,
                'judul' => 'Rapat Kerja Komisariat Sunan Kudus Teguhkan Transformasi Digital Kaderisasi',
                'kategori' => 'Berita',
                'isi_konten' => "Pengurus Komisariat PMII Sunan Kudus resmi meluncurkan Sistem Informasi Sahabat Sunan Kudus (pmiikomsuku.or.id) sebagai langkah strategis menata basis data anggota lintas lima rayon serta memodernisasi pencatatan proses kaderisasi formal, informal, dan nonformal.",
                'status_publikasi' => 'Terbit',
                'reviewer_id' => $superadmin->id,
            ]
        );

        Publikasi::updateOrCreate(
            ['slug' => 'refleksi-ekonomi-kerakyatan-perspektif-mahasiswa'],
            [
                'penulis_id' => $userSahabat['sahabat13@pmiikomsuku.or.id']->id,
                'rayon_id' => $rayonModels['febi']->id,
                'judul' => 'Refleksi Ekonomi Kerakyatan dan Pemberdayaan UMKM Lokal Kudus',
                'kategori' => 'Opini',
                'isi_konten' => "Sebagai kota santri dengan denyut UMKM yang kuat, Kudus menyimpan potensi ekonomi kerakyatan yang besar. Kader PMII khususnya di Rayon Ekonomi dan Bisnis Islam perlu hadir mendampingi literasi keuangan dan pemasaran digital pelaku usaha kecil.",
                'status_publikasi' => 'Menunggu Review',
                'reviewer_id' => null,
            ]
        );
    }
}
