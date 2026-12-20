<?php

namespace App\Http\Controllers;

use App\Models\AbsensiKaderisasi;
use App\Models\KegiatanKaderisasi;
use App\Models\PanitiaKegiatan;
use App\Models\PesertaKaderisasi;
use App\Models\ProfilAnggota;
use App\Models\Rayon;
use App\Models\SesiKaderisasi;
use App\Models\User;
use App\Services\KaderisasiCurriculumService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class KaderisasiController extends Controller
{
    private const STATUS_KEGIATAN_VALID = ['Draft', 'Aktif', 'Selesai', 'Dibatalkan'];
    private const STATUS_KEHADIRAN_VALID = ['Hadir', 'Terlambat', 'Izin', 'Sakit', 'Alpa'];
    private const STATUS_KELULUSAN_VALID = ['Menunggu', 'Lulus / ACC', 'Lulus Bersyarat', 'Tidak Lulus'];

    private array $urutanJenjang = [
        'Belum Mapaba' => 0,
        'Mapaba' => 1,
        'PKD' => 2,
        'PKL' => 3,
        'PKN' => 4,
    ];

    public function __construct(private KaderisasiCurriculumService $curriculumService)
    {
    }

    /**
     * Cek apakah user boleh mengelola jadwal kegiatan (edit/hapus/atur panitia).
     */
    private function canManageSchedule($user, KegiatanKaderisasi $kegiatan): bool
    {
        if (! $user) {
            return false;
        }

        if ($user->hasAnyRole(['superadmin', 'admin_komisariat'])) {
            return true;
        }

        if ($user->hasRole('admin_rayon')) {
            $rayonId = $user->profilAnggota?->rayon_id;

            return $rayonId && (int) $kegiatan->rayon_id === (int) $rayonId;
        }

        return false;
    }

    /**
     * Cek apakah user boleh menginput absensi sesi & nilai pada kegiatan ini.
     * Panitia hanya boleh jika ditugaskan pada kegiatan tersebut.
     */
    private function canEvaluateKegiatan($user, KegiatanKaderisasi $kegiatan): bool
    {
        if (! $user) {
            return false;
        }

        if ($this->canManageSchedule($user, $kegiatan)) {
            return true;
        }

        if ($user->hasRole('panitia')) {
            return PanitiaKegiatan::where('kegiatan_id', $kegiatan->id)
                ->where('user_id', $user->id)
                ->exists();
        }

        return false;
    }

    /**
     * Cek apakah user berwenang melakukan ACC kelulusan sesuai jenjang kegiatan.
     * - Mapaba: Admin Rayon penyelenggara, Admin Komisariat, atau Superadmin
     * - PKD / PKL / PKN / Lainnya: Admin Komisariat atau Superadmin
     */
    private function canApproveJenjang($user, KegiatanKaderisasi $kegiatan): bool
    {
        if (! $user) {
            return false;
        }

        if ($user->hasAnyRole(['superadmin', 'admin_komisariat'])) {
            return true;
        }

        if ($user->hasRole('admin_rayon') && $kegiatan->jenjang === 'Mapaba') {
            $rayonId = $user->profilAnggota?->rayon_id;

            return $rayonId && (int) $kegiatan->rayon_id === (int) $rayonId;
        }

        return false;
    }

    private function parseBarisKeArray(?string $teks, array $fallback): array
    {
        $items = collect(preg_split('/\r\n|\r|\n/', (string) ($teks ?? '')))
            ->map(fn ($item) => trim($item))
            ->filter()
            ->unique()
            ->values()
            ->all();

        return ! empty($items) ? $items : $fallback;
    }

    /**
     * Rakit daftar sesi dari checklist materi + materi tambahan (ketik),
     * atau fallback ke kurikulum standar PO apabila kosong.
     */
    private function rakitDaftarSesi(Request $request, array $validated, ?string $sesiTeks = null): array
    {
        $hasil = [];

        foreach ((array) $request->input('materi_dipilih', []) as $item) {
            if (empty($item['aktif']) || empty($item['judul_sesi'])) {
                continue;
            }

            $hasil[] = [
                'kategori_sesi' => trim((string) ($item['kategori_sesi'] ?? 'Materi Pokok')) ?: 'Materi Pokok',
                'judul_sesi' => trim((string) $item['judul_sesi']),
                'durasi_menit' => max(15, min(600, (int) ($item['durasi_menit'] ?? 120))),
                'wajib_hadir' => true,
            ];
        }

        foreach ((array) $request->input('materi_tambahan', []) as $judulTambahan) {
            $judul = trim((string) $judulTambahan);
            if ($judul === '') {
                continue;
            }

            $hasil[] = [
                'kategori_sesi' => 'Materi Khusus',
                'judul_sesi' => $judul,
                'durasi_menit' => 120,
                'wajib_hadir' => true,
            ];
        }

        if (! empty($hasil)) {
            return $hasil;
        }

        $barisManual = $this->parseBarisKeArray($sesiTeks, []);
        if (! empty($barisManual)) {
            return collect($barisManual)->map(fn ($judul) => [
                'kategori_sesi' => 'Materi Pokok',
                'judul_sesi' => $judul,
                'durasi_menit' => 120,
                'wajib_hadir' => true,
            ])->all();
        }

        return $this->curriculumService->getDefaultSessions(
            $validated['jenis_kaderisasi'],
            $validated['jenjang'],
            $validated['kategori_materi_khusus'] ?? null
        );
    }

    /**
     * Hitung jarak (dalam meter) antara dua titik koordinat GPS menggunakan rumus Haversine.
     */
    private function hitungJarakMeter(float $lat1, float $lon1, float $lat2, float $lon2): int
    {
        $earthRadius = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return (int) round($earthRadius * $c);
    }

    /**
     * Hitung nilai akhir berbobot berdasarkan komponen_penilaian kegiatan.
     */
    private function hitungNilaiAkhir(array $komponenPenilaian, array $nilaiInput): ?float
    {
        if (empty($komponenPenilaian)) {
            return null;
        }

        $totalBobot = 0.0;
        $totalTerbobot = 0.0;

        foreach ($komponenPenilaian as $key => $bobot) {
            if (! is_numeric($bobot) || (float) $bobot <= 0) {
                continue;
            }
            $bobotFloat = (float) $bobot;
            $slugKey = Str::slug((string) $key, '_');
            $rawNilai = $nilaiInput[$key] ?? ($nilaiInput[$slugKey] ?? null);

            if ($rawNilai === null || $rawNilai === '') {
                continue;
            }

            $nilaiClamped = max(0.0, min(100.0, (float) $rawNilai));
            $totalBobot += $bobotFloat;
            $totalTerbobot += ($nilaiClamped * $bobotFloat);
        }

        if ($totalBobot <= 0) {
            return null;
        }

        return round($totalTerbobot / $totalBobot, 2);
    }

    /**
     * Daftar jadwal kegiatan kaderisasi & riwayat pendaftaran pengguna.
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        $query = KegiatanKaderisasi::with(['rayon', 'panitiaPenugasan.user', 'sesi'])
            ->withCount('peserta');

        if ($request->filled('jenis')) {
            $query->where('jenis_kaderisasi', $request->jenis);
        }

        if ($request->filled('jenjang')) {
            $query->where('jenjang', $request->jenjang);
        }

        if ($request->filled('rayon_id')) {
            if ($request->rayon_id === 'komisariat') {
                $query->whereNull('rayon_id');
            } else {
                $query->where('rayon_id', $request->rayon_id);
            }
        }

        $kegiatanList = $query->latest('tanggal_mulai')->paginate(10)->withQueryString();
        $daftarRayon = Rayon::orderBy('nama_rayon')->get();

        $pendaftaranSaya = PesertaKaderisasi::with(['kegiatan.rayon', 'absensi'])
            ->where('user_id', $user->id)
            ->latest()
            ->get()
            ->keyBy('kegiatan_id');

        $profilAnggota = ProfilAnggota::where('user_id', $user->id)->first();
        $penugasanPanitiaIds = PanitiaKegiatan::where('user_id', $user->id)
            ->pluck('kegiatan_id')
            ->all();

        return view('kaderisasi.index', compact(
            'kegiatanList',
            'daftarRayon',
            'pendaftaranSaya',
            'profilAnggota',
            'penugasanPanitiaIds'
        ));
    }

    /**
     * Form tambah kegiatan kaderisasi baru.
     */
    public function create()
    {
        $user = auth()->user();
        if (! $user->hasAnyRole(['superadmin', 'admin_komisariat', 'admin_rayon'])) {
            abort(403, 'Hanya pengurus yang dapat membuat jadwal kaderisasi.');
        }

        $daftarRayon = Rayon::orderBy('nama_rayon')->get();
        $rayonUser = $user->hasRole('admin_rayon') ? $user->profilAnggota?->rayon_id : null;
        $katalogMateri = $this->curriculumService->semuaKatalogKurikulum();

        return view('kaderisasi.create', compact('daftarRayon', 'rayonUser', 'katalogMateri'));
    }

    /**
     * Simpan kegiatan kaderisasi baru beserta sesi PO / rundown, lokasi GPS, dan komponen penilaian.
     */
    public function store(Request $request)
    {
        $user = auth()->user();
        if (! $user->hasAnyRole(['superadmin', 'admin_komisariat', 'admin_rayon'])) {
            abort(403, 'Hanya pengurus yang dapat membuat jadwal kaderisasi.');
        }

        $validated = $request->validate([
            'nama_kegiatan' => ['required', 'string', 'max:255'],
            'jenis_kaderisasi' => ['required', Rule::in(['Formal', 'Informal', 'Nonformal'])],
            'jenjang' => ['required', Rule::in(['Mapaba', 'PKD', 'PKL', 'PKN', 'Lainnya'])],
            'kategori_materi_khusus' => ['nullable', 'string', 'max:150'],
            'rayon_id' => ['nullable', 'exists:rayon,id'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'lokasi' => ['required', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'radius_meter' => ['nullable', 'integer', 'min:20', 'max:5000'],
            'status_kegiatan' => ['nullable', Rule::in(self::STATUS_KEGIATAN_VALID)],
            'min_persen_kehadiran' => ['nullable', 'integer', 'min:0', 'max:100'],
            'materi_dipilih' => ['nullable', 'array'],
            'materi_tambahan' => ['nullable', 'array'],
            'materi_tambahan.*' => ['nullable', 'string', 'max:255'],
            'sesi_teks' => ['nullable', 'string'],
            'komponen_teks' => ['nullable', 'string'],
            'buka_pendaftaran' => ['nullable', 'boolean'],
        ], [
            'nama_kegiatan.required' => 'Nama kegiatan wajib diisi.',
            'jenis_kaderisasi.required' => 'Jenis kaderisasi wajib dipilih.',
            'jenjang.required' => 'Jenjang kaderisasi wajib dipilih.',
            'tanggal_mulai.required' => 'Tanggal mulai wajib diisi.',
            'tanggal_selesai.required' => 'Tanggal selesai wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
            'lokasi.required' => 'Lokasi kegiatan wajib diisi.',
        ]);

        $rayonId = $validated['rayon_id'] ?? null;
        if ($user->hasRole('admin_rayon')) {
            $rayonId = $user->profilAnggota?->rayon_id;
            if (! $rayonId) {
                return redirect()->route('profil.edit')
                    ->with('peringatan', 'Lengkapi data Rayon pada profil Anda sebelum membuat kegiatan.');
            }
        }

        $bukaPendaftaran = $request->boolean('buka_pendaftaran', true);
        $statusKegiatan = $validated['status_kegiatan'] ?? ($bukaPendaftaran ? 'Aktif' : 'Draft');

        $sesiList = $this->rakitDaftarSesi($request, $validated, $request->sesi_teks);
        $komponenPenilaian = $this->parseBarisKeArray(
            $request->komponen_teks,
            $this->curriculumService->getDefaultKomponenPenilaian()
        );

        DB::transaction(function () use (
            $rayonId,
            $validated,
            $statusKegiatan,
            $komponenPenilaian,
            $bukaPendaftaran,
            $sesiList
        ) {
            $kegiatan = KegiatanKaderisasi::create([
                'rayon_id' => $rayonId,
                'nama_kegiatan' => $validated['nama_kegiatan'],
                'jenis_kaderisasi' => $validated['jenis_kaderisasi'],
                'jenjang' => $validated['jenjang'],
                'kategori_materi_khusus' => $validated['kategori_materi_khusus'] ?? null,
                'tanggal_mulai' => $validated['tanggal_mulai'],
                'tanggal_selesai' => $validated['tanggal_selesai'],
                'lokasi' => $validated['lokasi'],
                'latitude' => $validated['latitude'] ?? null,
                'longitude' => $validated['longitude'] ?? null,
                'radius_meter' => $validated['radius_meter'] ?? 150,
                'status_kegiatan' => $statusKegiatan,
                'min_persen_kehadiran' => $validated['min_persen_kehadiran'] ?? 80,
                'komponen_penilaian' => $komponenPenilaian,
                'buka_pendaftaran' => $bukaPendaftaran,
            ]);

            $this->curriculumService->seedSessionsForAgenda($kegiatan, $sesiList);
        });

        return redirect()->route('kaderisasi.index')
            ->with('sukses', 'Jadwal kegiatan kaderisasi dan paket materi berhasil disiapkan.');
    }

    /**
     * Form edit jadwal kaderisasi, sesi rundown, komponen penilaian & penugasan panitia.
     */
    public function edit(KegiatanKaderisasi $kegiatan)
    {
        $user = auth()->user();
        if (! $this->canManageSchedule($user, $kegiatan)) {
            abort(403, 'Anda tidak berwenang mengedit jadwal kegiatan ini.');
        }

        $kegiatan->load(['sesi', 'panitiaPenugasan.user.profilAnggota.rayon']);
        $daftarRayon = Rayon::orderBy('nama_rayon')->get();
        $rayonUser = $user->hasRole('admin_rayon') ? $user->profilAnggota?->rayon_id : null;
        $katalogMateri = $this->curriculumService->semuaKatalogKurikulum();

        $calonPanitia = User::with('profilAnggota.rayon')
            ->orderBy('name')
            ->get();

        return view('kaderisasi.edit', compact(
            'kegiatan',
            'daftarRayon',
            'rayonUser',
            'calonPanitia',
            'katalogMateri'
        ));
    }

    /**
     * Perbarui jadwal kegiatan, sesi rundown, komponen penilaian, dan sinkronkan absensi/nilai peserta.
     */
    public function update(Request $request, KegiatanKaderisasi $kegiatan)
    {
        $user = auth()->user();
        if (! $this->canManageSchedule($user, $kegiatan)) {
            abort(403, 'Anda tidak berwenang memperbarui jadwal kegiatan ini.');
        }

        $validated = $request->validate([
            'nama_kegiatan' => ['required', 'string', 'max:255'],
            'jenis_kaderisasi' => ['required', Rule::in(['Formal', 'Informal', 'Nonformal'])],
            'jenjang' => ['required', Rule::in(['Mapaba', 'PKD', 'PKL', 'PKN', 'Lainnya'])],
            'kategori_materi_khusus' => ['nullable', 'string', 'max:150'],
            'rayon_id' => ['nullable', 'exists:rayon,id'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'lokasi' => ['required', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'radius_meter' => ['nullable', 'integer', 'min:20', 'max:5000'],
            'status_kegiatan' => ['nullable', Rule::in(self::STATUS_KEGIATAN_VALID)],
            'min_persen_kehadiran' => ['nullable', 'integer', 'min:0', 'max:100'],
            'materi_dipilih' => ['nullable', 'array'],
            'materi_tambahan' => ['nullable', 'array'],
            'materi_tambahan.*' => ['nullable', 'string', 'max:255'],
            'sesi_teks' => ['nullable', 'string'],
            'komponen_teks' => ['nullable', 'string'],
            'buka_pendaftaran' => ['nullable', 'boolean'],
        ], [
            'nama_kegiatan.required' => 'Nama kegiatan wajib diisi.',
            'jenis_kaderisasi.required' => 'Jenis kaderisasi wajib dipilih.',
            'jenjang.required' => 'Jenjang kaderisasi wajib dipilih.',
            'tanggal_mulai.required' => 'Tanggal mulai wajib diisi.',
            'tanggal_selesai.required' => 'Tanggal selesai wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
            'lokasi.required' => 'Lokasi kegiatan wajib diisi.',
        ]);

        $rayonId = $user->hasRole('admin_rayon')
            ? ($user->profilAnggota?->rayon_id ?? $kegiatan->rayon_id)
            : ($validated['rayon_id'] ?? null);

        $bukaPendaftaran = $request->boolean('buka_pendaftaran', false);
        $statusKegiatan = $validated['status_kegiatan'] ?? $kegiatan->status_kegiatan;
        if (! in_array($statusKegiatan, self::STATUS_KEGIATAN_VALID, true)) {
            $statusKegiatan = 'Aktif';
        }

        $sesiDipilih = [];
        foreach ((array) $request->input('materi_dipilih', []) as $item) {
            if (! empty($item['aktif']) && ! empty($item['judul_sesi'])) {
                $sesiDipilih[] = [
                    'kategori_sesi' => trim((string) ($item['kategori_sesi'] ?? 'Materi Pokok')) ?: 'Materi Pokok',
                    'judul_sesi' => trim((string) $item['judul_sesi']),
                    'durasi_menit' => max(15, min(600, (int) ($item['durasi_menit'] ?? 120))),
                    'wajib_hadir' => true,
                ];
            }
        }
        foreach ((array) $request->input('materi_tambahan', []) as $judulTambahan) {
            $judul = trim((string) $judulTambahan);
            if ($judul !== '') {
                $sesiDipilih[] = [
                    'kategori_sesi' => 'Materi Khusus',
                    'judul_sesi' => $judul,
                    'durasi_menit' => 120,
                    'wajib_hadir' => true,
                ];
            }
        }
        $barisManual = $this->parseBarisKeArray($request->sesi_teks, []);
        if (! empty($barisManual)) {
            foreach ($barisManual as $judul) {
                $sesiDipilih[] = [
                    'kategori_sesi' => 'Materi Pokok',
                    'judul_sesi' => $judul,
                    'durasi_menit' => 120,
                    'wajib_hadir' => true,
                ];
            }
        }

        $komponenPenilaian = $this->parseBarisKeArray(
            $request->komponen_teks,
            $kegiatan->komponen_penilaian ?? $this->curriculumService->getDefaultKomponenPenilaian()
        );

        DB::transaction(function () use (
            $kegiatan,
            $rayonId,
            $validated,
            $statusKegiatan,
            $komponenPenilaian,
            $bukaPendaftaran,
            $sesiDipilih
        ) {
            $kegiatan->update([
                'rayon_id' => $rayonId,
                'nama_kegiatan' => $validated['nama_kegiatan'],
                'jenis_kaderisasi' => $validated['jenis_kaderisasi'],
                'jenjang' => $validated['jenjang'],
                'kategori_materi_khusus' => $validated['kategori_materi_khusus'] ?? null,
                'tanggal_mulai' => $validated['tanggal_mulai'],
                'tanggal_selesai' => $validated['tanggal_selesai'],
                'lokasi' => $validated['lokasi'],
                'latitude' => $validated['latitude'] ?? $kegiatan->latitude,
                'longitude' => $validated['longitude'] ?? $kegiatan->longitude,
                'radius_meter' => $validated['radius_meter'] ?? ($kegiatan->radius_meter ?? 150),
                'status_kegiatan' => $statusKegiatan,
                'min_persen_kehadiran' => $validated['min_persen_kehadiran'] ?? $kegiatan->min_persen_kehadiran,
                'komponen_penilaian' => $komponenPenilaian,
                'buka_pendaftaran' => $bukaPendaftaran,
            ]);

            if (! empty($sesiDipilih)) {
                $this->curriculumService->seedSessionsForAgenda($kegiatan, $sesiDipilih);
            }

            $kegiatan->load('peserta');
            foreach ($kegiatan->peserta as $peserta) {
                $this->curriculumService->syncParticipantAttendance($peserta);
            }
        });

        return redirect()->route('kaderisasi.edit', $kegiatan->id)
            ->with('sukses', 'Jadwal kegiatan, sesi rundown, dan komponen penilaian berhasil diperbarui.');
    }

    /**
     * Hapus jadwal kegiatan kaderisasi.
     */
    public function destroy(KegiatanKaderisasi $kegiatan)
    {
        $user = auth()->user();
        if (! $this->canManageSchedule($user, $kegiatan)) {
            abort(403, 'Anda tidak berwenang menghapus jadwal kegiatan ini.');
        }

        $kegiatan->delete();

        return redirect()->route('kaderisasi.index')
            ->with('sukses', 'Jadwal kegiatan kaderisasi berhasil dihapus.');
    }

    /**
     * Tugaskan panitia pada kegiatan kaderisasi.
     */
    public function simpanPanitia(Request $request, KegiatanKaderisasi $kegiatan)
    {
        $user = auth()->user();
        if (! $this->canManageSchedule($user, $kegiatan)) {
            abort(403, 'Anda tidak berwenang menugaskan panitia pada kegiatan ini.');
        }

        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'jabatan_panitia' => ['nullable', 'string', 'max:120'],
        ], [
            'user_id.required' => 'Pilih akun anggota/kader yang akan ditugaskan sebagai panitia.',
        ]);

        $panitiaUser = User::findOrFail($validated['user_id']);
        if (! $panitiaUser->hasAnyRole(['panitia', 'superadmin', 'admin_komisariat', 'admin_rayon'])) {
            $panitiaUser->assignRole('panitia');
        }

        PanitiaKegiatan::updateOrCreate(
            [
                'kegiatan_id' => $kegiatan->id,
                'user_id' => $panitiaUser->id,
            ],
            [
                'jabatan_panitia' => $validated['jabatan_panitia'] ?: 'Panitia Pelaksana',
            ]
        );

        return back()->with('sukses', "Panitia '{$panitiaUser->name}' berhasil ditugaskan ke kegiatan ini.");
    }

    /**
     * Cabut penugasan panitia dari kegiatan.
     */
    public function hapusPanitia(KegiatanKaderisasi $kegiatan, PanitiaKegiatan $penugasan)
    {
        $user = auth()->user();
        if (! $this->canManageSchedule($user, $kegiatan)) {
            abort(403, 'Anda tidak berwenang mencabut penugasan panitia pada kegiatan ini.');
        }

        if ((int) $penugasan->kegiatan_id === (int) $kegiatan->id) {
            $penugasan->delete();
        }

        return back()->with('sukses', 'Penugasan panitia berhasil dihapus dari kegiatan.');
    }

    /**
     * Buka atau tutup sesi absensi beserta PIN 6-digit, QR token, waktu buka, dan toleransi menit.
     */
    public function toggleSesiAbsensi(Request $request, KegiatanKaderisasi $kegiatan, SesiKaderisasi $sesi)
    {
        $user = auth()->user();
        if (! $this->canEvaluateKegiatan($user, $kegiatan) || (int) $sesi->kegiatan_id !== (int) $kegiatan->id) {
            abort(403, 'Anda tidak berwenang mengatur absensi sesi ini.');
        }

        $validated = $request->validate([
            'kode_sesi' => ['nullable', 'string', 'max:20'],
            'toleransi_menit' => ['nullable', 'integer', 'min:0', 'max:120'],
        ]);

        $sedangBuka = $sesi->status_absensi === 'Buka';
        $nextStatus = $sedangBuka ? 'Tutup' : 'Buka';
        $pinOtomatis = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);

        $kodeBaru = $sesi->kode_sesi;
        if (! $sedangBuka) {
            $kodeBaru = filled($validated['kode_sesi'] ?? null)
                ? strtoupper(trim($validated['kode_sesi']))
                : ($sesi->kode_sesi ?: $pinOtomatis);
        }

        $sesi->update([
            'status_absensi' => $nextStatus,
            'buka_absensi' => ! $sedangBuka,
            'kode_sesi' => $kodeBaru,
            'qr_token' => $sesi->qr_token ?: Str::random(32),
            'dibuka_pada' => $sedangBuka ? $sesi->dibuka_pada : now(),
            'toleransi_menit' => $validated['toleransi_menit'] ?? ($sesi->toleransi_menit ?? 15),
        ]);

        // Gunakan nilai ENUM yang valid di tabel kegiatan_kaderisasi ('Draft', 'Aktif', 'Selesai', 'Dibatalkan')
        if ($nextStatus === 'Buka' && $kegiatan->status_kegiatan === 'Draft') {
            $kegiatan->update(['status_kegiatan' => 'Aktif']);
        }

        return back()->with('sukses', "Absensi sesi \"{$sesi->judul_sesi}\" diubah menjadi {$nextStatus} (PIN: {$sesi->kode_sesi}).");
    }

    /**
     * Pendaftaran peserta / calon anggota dengan validasi kelayakan jenjang.
     */
    public function daftar(Request $request, KegiatanKaderisasi $kegiatan)
    {
        $user = auth()->user();

        if (! $kegiatan->isPendaftaranTerbuka()) {
            return back()->with('peringatan', 'Pendaftaran untuk kegiatan ini sudah ditutup atau kuota penuh.');
        }

        $sudahTerdaftar = PesertaKaderisasi::where('kegiatan_id', $kegiatan->id)
            ->where('user_id', $user->id)
            ->exists();

        if ($sudahTerdaftar) {
            return back()->with('peringatan', 'Anda sudah terdaftar pada kegiatan ini.');
        }

        $profil = ProfilAnggota::where('user_id', $user->id)->first();
        $jenjangSaatIni = $profil?->jenjang_terakhir ?? 'Belum Mapaba';
        $skorSaatIni = $this->urutanJenjang[$jenjangSaatIni] ?? 0;

        if ($kegiatan->jenis_kaderisasi === 'Formal') {
            if ($kegiatan->jenjang === 'PKD' && $skorSaatIni < 1) {
                return back()->with('peringatan', 'Pendaftaran PKD memerlukan kelulusan jenjang Mapaba terlebih dahulu. Perbarui profil Anda atau ikuti Mapaba.');
            }

            if (in_array($kegiatan->jenjang, ['PKL', 'PKN'], true) && $skorSaatIni < 2) {
                return back()->with('peringatan', 'Pendaftaran / pendataan kaderisasi lanjutan memerlukan kelulusan jenjang PKD terlebih dahulu.');
            }

            if ($kegiatan->jenjang === 'Mapaba' && $skorSaatIni >= 1) {
                return back()->with('peringatan', "Jenjang kaderisasi Anda sudah tercatat '{$jenjangSaatIni}', sehingga tidak perlu mendaftar Mapaba kembali.");
            }
        }

        $peserta = PesertaKaderisasi::create([
            'kegiatan_id' => $kegiatan->id,
            'user_id' => $user->id,
            'rayon_tujuan_id' => $request->input('rayon_tujuan_id') ?: $profil?->rayon_id,
            'status_pendaftaran' => 'Menunggu',
            'data_pendaftaran' => array_filter([
                'motivasi' => $request->input('motivasi'),
                'riwayat_kaderisasi' => $request->input('riwayat_kaderisasi'),
            ]),
            'absensi_sesi' => [],
            'nilai_peserta' => [],
            'status_kelulusan' => 'Menunggu',
        ]);

        $this->curriculumService->syncParticipantAttendance($peserta);

        return back()->with('sukses', 'Pendaftaran kegiatan kaderisasi berhasil dikirim.');
    }

    /**
     * Absensi mandiri peserta menggunakan QR Token / PIN 6-digit + validasi Geofencing GPS + batas toleransi.
     */
    public function absenMandiri(Request $request, KegiatanKaderisasi $kegiatan, SesiKaderisasi $sesi)
    {
        $user = auth()->user();

        if ((int) $sesi->kegiatan_id !== (int) $kegiatan->id) {
            abort(404);
        }

        if ($sesi->status_absensi !== 'Buka' && ! $sesi->buka_absensi) {
            return back()->with('peringatan', 'Absensi untuk sesi ini belum dibuka atau sudah ditutup.');
        }

        $peserta = PesertaKaderisasi::where('kegiatan_id', $kegiatan->id)
            ->where('user_id', $user->id)
            ->first();

        if (! $peserta) {
            return back()->with('peringatan', 'Anda belum terdaftar sebagai peserta pada kegiatan ini.');
        }

        $qrTokenInput = trim((string) $request->input('qr_token'));
        $pinInput = strtoupper(trim((string) $request->input('kode_sesi')));

        $lolosToken = $qrTokenInput !== '' && filled($sesi->qr_token) && hash_equals((string) $sesi->qr_token, $qrTokenInput);
        $lolosPin = $pinInput !== '' && filled($sesi->kode_sesi) && hash_equals(strtoupper(trim((string) $sesi->kode_sesi)), $pinInput);

        if (! $lolosToken && ! $lolosPin) {
            return back()->with('peringatan', 'QR Code sesi tidak valid atau PIN sesi salah.');
        }

        $jarakMeter = null;
        $latPeserta = $request->input('latitude');
        $lngPeserta = $request->input('longitude');

        if (! is_null($kegiatan->latitude) && ! is_null($kegiatan->longitude)) {
            if (! is_numeric($latPeserta) || ! is_numeric($lngPeserta)) {
                return back()->with('peringatan', 'Izin lokasi (GPS) wajib diaktifkan untuk absensi pada kegiatan ini.');
            }

            $jarakMeter = $this->hitungJarakMeter(
                (float) $kegiatan->latitude,
                (float) $kegiatan->longitude,
                (float) $latPeserta,
                (float) $lngPeserta
            );

            $batasRadius = (int) ($kegiatan->radius_meter ?: 150);
            if ($jarakMeter > $batasRadius) {
                return back()->with('peringatan', "Lokasi Anda berjarak {$jarakMeter} meter dari titik kegiatan (batas radius {$batasRadius} meter).");
            }
        }

        $now = now();
        $statusKehadiran = 'Hadir';
        $acuanWaktu = $sesi->dibuka_pada ?? $sesi->waktu_mulai;
        if ($acuanWaktu && (int) ($sesi->toleransi_menit ?? 15) > 0) {
            if ($now->gt($acuanWaktu->copy()->addMinutes((int) $sesi->toleransi_menit))) {
                $statusKehadiran = 'Terlambat';
            }
        }

        $metode = $lolosToken ? 'Scan QR + GPS' : 'PIN + GPS';
        $keterangan = ! is_null($jarakMeter)
            ? "Absensi mandiri ({$metode}, jarak {$jarakMeter}m)"
            : "Absensi mandiri ({$metode})";

        AbsensiKaderisasi::updateOrCreate(
            [
                'sesi_id' => $sesi->id,
                'peserta_id' => $peserta->id,
            ],
            [
                'status_kehadiran' => $statusKehadiran,
                'metode_absen' => $metode,
                'waktu_checkin' => $now,
                'latitude_peserta' => is_numeric($latPeserta) ? (float) $latPeserta : null,
                'longitude_peserta' => is_numeric($lngPeserta) ? (float) $lngPeserta : null,
                'jarak_meter' => $jarakMeter,
                'keterangan' => $keterangan,
                'diubah_oleh' => $user->id,
            ]
        );

        $this->curriculumService->syncParticipantAttendance($peserta);

        $infoJarak = ! is_null($jarakMeter) ? " • Jarak {$jarakMeter}m" : '';

        return back()->with('sukses', "Absensi mandiri tercatat ({$statusKehadiran}{$infoJarak}).");
    }

    /**
     * Halaman pengelolaan peserta: absensi sesi, rekap nilai otomatis, evaluasi & RTL, dan ACC kelulusan.
     */
    public function kelolaPeserta(Request $request, KegiatanKaderisasi $kegiatan)
    {
        $user = auth()->user();
        if (! $this->canEvaluateKegiatan($user, $kegiatan)) {
            abort(403, 'Anda tidak ditugaskan atau tidak berwenang mengelola peserta kegiatan ini.');
        }

        $kegiatan->load(['rayon', 'sesi', 'panitiaPenugasan.user', 'peserta.user.profilAnggota.rayon', 'peserta.absensi']);
        $bolehAcc = $this->canApproveJenjang($user, $kegiatan);
        $bolehKelolaJadwal = $this->canManageSchedule($user, $kegiatan);

        $selectedPeserta = null;
        if ($request->filled('evaluasi_id')) {
            $selectedPeserta = $kegiatan->peserta->firstWhere('id', (int) $request->integer('evaluasi_id'));
        }

        return view('kaderisasi.peserta', compact('kegiatan', 'bolehAcc', 'bolehKelolaJadwal', 'selectedPeserta'));
    }

    /**
     * Simpan absensi per sesi (termasuk koreksi manual ber-jejak), nilai dinamis, evaluasi & RTL, serta ACC kelulusan.
     */
    public function simpanEvaluasi(Request $request, KegiatanKaderisasi $kegiatan)
    {
        $user = auth()->user();
        if (! $this->canEvaluateKegiatan($user, $kegiatan)) {
            abort(403, 'Anda tidak ditugaskan atau tidak berwenang menyimpan evaluasi kegiatan ini.');
        }

        $kegiatan->load(['sesi', 'peserta.user.profilAnggota']);
        $bolehAcc = $this->canApproveJenjang($user, $kegiatan);
        $sesiList = $kegiatan->sesi;
        $komponenList = is_array($kegiatan->komponen_penilaian) ? $kegiatan->komponen_penilaian : [];
        $dataInput = (array) $request->input('peserta', []);

        DB::transaction(function () use ($kegiatan, $sesiList, $komponenList, $dataInput, $bolehAcc, $user) {
            foreach ($kegiatan->peserta as $peserta) {
                $inputPeserta = (array) ($dataInput[$peserta->id] ?? []);

                // 1. Sinkronisasi absensi per sesi (mendukung status manual per sesi & checkbox absen_sesi)
                $statusPerSesi = (array) ($inputPeserta['absensi'] ?? []);
                $checkboxSesi = (array) ($inputPeserta['absen_sesi'] ?? []);

                foreach ($sesiList as $sesi) {
                    $statusDipilih = $statusPerSesi[$sesi->id] ?? null;

                    if ($statusDipilih && in_array($statusDipilih, self::STATUS_KEHADIRAN_VALID, true)) {
                        AbsensiKaderisasi::updateOrCreate(
                            [
                                'sesi_id' => $sesi->id,
                                'peserta_id' => $peserta->id,
                            ],
                            [
                                'status_kehadiran' => $statusDipilih,
                                'metode_absen' => 'Manual Panitia',
                                'waktu_checkin' => now(),
                                'keterangan' => "Diperbarui oleh {$user->name}",
                                'diubah_oleh' => $user->id,
                            ]
                        );
                    } elseif (array_key_exists('absen_sesi', $inputPeserta)) {
                        $hadirChecked = ! empty($checkboxSesi[$sesi->id]);
                        AbsensiKaderisasi::updateOrCreate(
                            [
                                'sesi_id' => $sesi->id,
                                'peserta_id' => $peserta->id,
                            ],
                            [
                                'status_kehadiran' => $hadirChecked ? 'Hadir' : 'Alpa',
                                'metode_absen' => 'Manual Panitia',
                                'waktu_checkin' => $hadirChecked ? now() : null,
                                'keterangan' => "Diperbarui oleh {$user->name}",
                                'diubah_oleh' => $user->id,
                            ]
                        );
                    }
                }

                // 2. Nilai komponen, evaluasi & RTL
                $nilaiInput = (array) ($inputPeserta['nilai'] ?? []);
                $nilaiBersih = [];
                foreach ($nilaiInput as $k => $v) {
                    if ($v !== null && $v !== '' && is_numeric($v)) {
                        $nilaiBersih[(string) $k] = max(0.0, min(100.0, (float) $v));
                    }
                }

                $nilaiAkhir = $this->hitungNilaiAkhir($komponenList, $nilaiBersih);
                $updateData = [
                    'nilai_peserta' => ! empty($nilaiBersih) ? $nilaiBersih : ($peserta->nilai_peserta ?? []),
                    'nilai_akhir' => $nilaiAkhir ?? $peserta->nilai_akhir,
                    'catatan_evaluasi' => $inputPeserta['catatan_evaluasi'] ?? $peserta->catatan_evaluasi,
                    'rtl' => $inputPeserta['rtl'] ?? $peserta->rtl,
                ];

                // 3. Pengesahan kelulusan jika memiliki wewenang jenjang
                if ($bolehAcc && ! empty($inputPeserta['status_kelulusan']) && in_array($inputPeserta['status_kelulusan'], self::STATUS_KELULUSAN_VALID, true)) {
                    $statusLulusBaru = $inputPeserta['status_kelulusan'];
                    $updateData['status_kelulusan'] = $statusLulusBaru;
                    $updateData['status_pendaftaran'] = in_array($statusLulusBaru, ['Lulus / ACC', 'Lulus Bersyarat'], true)
                        ? 'Aktif'
                        : $peserta->status_pendaftaran;

                    if (in_array($statusLulusBaru, ['Lulus / ACC', 'Lulus Bersyarat'], true)) {
                        if (! $peserta->nomor_piagam) {
                            $updateData['nomor_piagam'] = 'PMII-SK/' . now()->format('Y') . '/' . strtoupper(Str::random(6));
                        }
                        $updateData['di_acc_oleh'] = $user->id;
                        $updateData['di_acc_pada'] = now();

                        if ($kegiatan->jenis_kaderisasi === 'Formal' && in_array($kegiatan->jenjang, ['Mapaba', 'PKD', 'PKL', 'PKN'], true)) {
                            $profilPeserta = ProfilAnggota::where('user_id', $peserta->user_id)->first();
                            if ($profilPeserta) {
                                $skorLama = $this->urutanJenjang[$profilPeserta->jenjang_terakhir ?? 'Belum Mapaba'] ?? 0;
                                $skorBaru = $this->urutanJenjang[$kegiatan->jenjang] ?? 0;
                                if ($skorBaru >= $skorLama) {
                                    $profilPeserta->update([
                                        'jenjang_terakhir' => $kegiatan->jenjang,
                                        'status_keanggotaan' => 'Aktif',
                                    ]);
                                }
                            }
                            if ($kegiatan->jenjang === 'Mapaba' && $peserta->user && ! $peserta->user->hasRole('anggota')) {
                                $peserta->user->assignRole('anggota');
                            }
                        }
                    }
                }

                $peserta->update($updateData);
                $this->curriculumService->syncParticipantAttendance($peserta);
            }
        });

        return back()->with('sukses', 'Absensi sesi, nilai evaluasi, RTL, dan status kelulusan berhasil disimpan.');
    }

    /**
     * Unduh Piagam Kaderisasi dalam format PDF.
     */
    public function unduhPiagam(PesertaKaderisasi $peserta)
    {
        $user = auth()->user();
        $peserta->load(['kegiatan.rayon', 'user.profilAnggota.rayon']);

        $bolehUnduh = (int) $peserta->user_id === (int) $user->id
            || $this->canEvaluateKegiatan($user, $peserta->kegiatan);

        if (! $bolehUnduh) {
            abort(403, 'Anda tidak berwenang mengunduh piagam peserta ini.');
        }

        if (! in_array($peserta->status_kelulusan, ['Lulus / ACC', 'Lulus Bersyarat'], true)) {
            return back()->with('peringatan', 'Piagam hanya tersedia untuk peserta yang telah dinyatakan lulus.');
        }

        if (! $peserta->nomor_piagam) {
            $peserta->update([
                'nomor_piagam' => 'PMII-SK/' . now()->format('Y') . '/' . strtoupper(Str::random(6)),
            ]);
        }

        $pdf = Pdf::loadView('kaderisasi.piagam', compact('peserta'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('piagam-' . Str::slug($peserta->kegiatan->nama_kegiatan) . '-' . $peserta->id . '.pdf');
    }

    /**
     * Unduh Kartu Tanda Anggota (KTA) Kader dalam format PDF.
     */
    public function unduhKta()
    {
        $user = auth()->user();
        $profil = ProfilAnggota::with('rayon')->where('user_id', $user->id)->first();

        if (! $profil || ! in_array($profil->jenjang_terakhir, ['Mapaba', 'PKD', 'PKL', 'PKN'], true)) {
            return back()->with('peringatan', 'KTA tersedia setelah Anda lulus jenjang kaderisasi minimal Mapaba.');
        }

        $pdf = Pdf::loadView('kaderisasi.kta', [
            'user' => $user,
            'profil' => $profil,
        ])->setPaper('a4', 'portrait');

        return $pdf->download('kta-pmii-' . Str::slug($user->name) . '.pdf');
    }
}
