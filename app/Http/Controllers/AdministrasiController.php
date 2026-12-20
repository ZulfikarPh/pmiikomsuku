<?php

namespace App\Http\Controllers;

use App\Models\ArsipSurat;
use App\Models\PengajuanSurat;
use App\Models\ProfilAnggota;
use App\Models\ProfilKomisariat;
use App\Models\Rayon;
use DOMDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AdministrasiController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $isKomisariatAdmin = $user->hasAnyRole(['superadmin', 'admin_komisariat']);
        $isRayonAdmin = $user->hasRole('admin_rayon');
        $isPengurus = $isKomisariatAdmin || $isRayonAdmin;
        $rayonUserId = $user->profilAnggota?->rayon_id;

        $komisariat = ProfilKomisariat::utama();
        $daftarRayon = Rayon::orderBy('nama_rayon')->get();

        // Query Arsip Surat (Hanya pengurus yang dapat melihat buku arsip)
        $arsipSurat = collect();
        if ($isPengurus) {
            $arsipSurat = ArsipSurat::with(['rayon', 'pembuat'])
                ->when(! $isKomisariatAdmin, function ($q) use ($rayonUserId) {
                    $q->where('rayon_id', $rayonUserId ?: 0);
                })
                ->when($request->filled('jenis_surat'), fn ($q) => $q->where('jenis_surat', $request->jenis_surat))
                ->when($request->filled('klasifikasi'), fn ($q) => $q->where('klasifikasi', $request->klasifikasi))
                ->when($request->filled('status_arsip'), fn ($q) => $q->where('status_arsip', $request->status_arsip))
                ->when($isKomisariatAdmin && $request->filled('rayon_id'), function ($q) use ($request) {
                    if ($request->rayon_id === 'komisariat') {
                        $q->whereNull('rayon_id');
                    } else {
                        $q->where('rayon_id', $request->rayon_id);
                    }
                })
                ->when($request->filled('cari'), function ($q) use ($request) {
                    $kata = trim($request->cari);
                    $q->where(function ($sub) use ($kata) {
                        $sub->where('nomor_surat', 'like', "%{$kata}%")
                            ->orWhere('perihal', 'like', "%{$kata}%")
                            ->orWhere('asal_atau_tujuan', 'like', "%{$kata}%");
                    });
                })
                ->orderByDesc('tanggal_surat')
                ->orderByDesc('id')
                ->paginate(12, ['*'], 'arsip_page')
                ->withQueryString();
        }

        // Query Pengajuan Surat
        $pengajuanSurat = PengajuanSurat::with(['pemohon.profilAnggota', 'rayon', 'pemroses', 'penandatanganKetua'])
            ->when(! $isPengurus, fn ($q) => $q->where('pemohon_id', $user->id))
            ->when($isRayonAdmin && ! $isKomisariatAdmin, function ($q) use ($rayonUserId, $user) {
                $q->where(function ($sub) use ($rayonUserId, $user) {
                    $sub->where('rayon_id', $rayonUserId ?: 0)
                        ->orWhere('pemohon_id', $user->id);
                });
            })
            ->when($request->filled('status_pengajuan'), fn ($q) => $q->where('status_pengajuan', $request->status_pengajuan))
            ->latest()
            ->paginate(10, ['*'], 'pengajuan_page')
            ->withQueryString();

        // Nomor surat saran otomatis
        $rayonSaran = (! $isKomisariatAdmin && $rayonUserId) ? Rayon::find($rayonUserId) : null;
        $saranNomorKeluar = ArsipSurat::generateNomorSuratKeluar($rayonSaran);

        $statistik = [
            'surat_masuk' => $isPengurus
                ? ArsipSurat::when(! $isKomisariatAdmin, fn ($q) => $q->where('rayon_id', $rayonUserId ?: 0))
                    ->where('jenis_surat', 'Surat Masuk')->count()
                : 0,
            'surat_keluar' => $isPengurus
                ? ArsipSurat::when(! $isKomisariatAdmin, fn ($q) => $q->where('rayon_id', $rayonUserId ?: 0))
                    ->where('jenis_surat', 'Surat Keluar')->count()
                : 0,
            'pengajuan_menunggu' => PengajuanSurat::when(! $isPengurus, fn ($q) => $q->where('pemohon_id', $user->id))
                ->when($isRayonAdmin && ! $isKomisariatAdmin, fn ($q) => $q->where('rayon_id', $rayonUserId ?: 0))
                ->whereIn('status_pengajuan', ['Diajukan', 'Diproses'])
                ->count(),
            'pengajuan_disetujui' => PengajuanSurat::when(! $isPengurus, fn ($q) => $q->where('pemohon_id', $user->id))
                ->when($isRayonAdmin && ! $isKomisariatAdmin, fn ($q) => $q->where('rayon_id', $rayonUserId ?: 0))
                ->where('status_pengajuan', 'Disetujui')
                ->count(),
        ];

        return view('administrasi.index', compact(
            'arsipSurat',
            'pengajuanSurat',
            'daftarRayon',
            'komisariat',
            'isKomisariatAdmin',
            'isRayonAdmin',
            'isPengurus',
            'rayonUserId',
            'saranNomorKeluar',
            'statistik'
        ));
    }

    /**
     * Simpan Arsip Surat Masuk / Surat Keluar baru.
     */
    public function storeArsip(Request $request)
    {
        $user = auth()->user();
        $isKomisariatAdmin = $user->hasAnyRole(['superadmin', 'admin_komisariat']);
        $isRayonAdmin = $user->hasRole('admin_rayon');

        if (! $isKomisariatAdmin && ! $isRayonAdmin) {
            abort(403, 'Hanya pengurus yang dapat mencatat arsip surat.');
        }

        $validated = $request->validate([
            'jenis_surat' => ['required', 'in:Surat Masuk,Surat Keluar'],
            'nomor_surat' => ['nullable', 'string', 'max:150', 'unique:arsip_surat,nomor_surat'],
            'kode_klasifikasi_pmii' => ['nullable', 'string', 'max:20'],
            'klasifikasi' => ['required', 'string', 'max:100'],
            'tanggal_surat' => ['required', 'date'],
            'tanggal_agenda' => ['nullable', 'date'],
            'asal_atau_tujuan' => ['required', 'string', 'max:255'],
            'perihal' => ['required', 'string', 'max:255'],
            'ringkasan_isi' => ['nullable', 'string'],
            'rayon_id' => ['nullable', 'exists:rayon,id'],
            'file_lampiran' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:5120'],
        ]);

        $rayonId = $isKomisariatAdmin
            ? ($validated['rayon_id'] ?? null)
            : $user->profilAnggota?->rayon_id;

        if (! $isKomisariatAdmin && ! $rayonId) {
            return back()->with('peringatan', 'Lengkapi pilihan Rayon pada profil anggota Anda sebelum mencatat arsip surat.');
        }

        $nomorSurat = trim((string) ($validated['nomor_surat'] ?? ''));
        if ($nomorSurat === '') {
            $rayonObj = $rayonId ? Rayon::find($rayonId) : null;
            $kodePmii = $validated['kode_klasifikasi_pmii'] ?: 'A-I';
            $nomorSurat = ArsipSurat::generateNomorSuratKeluar($rayonObj, $kodePmii, $validated['tanggal_surat']);
        }

        $pathFile = null;
        if ($request->hasFile('file_lampiran')) {
            $pathFile = $request->file('file_lampiran')->store('administrasi/arsip', 'public');
        }

        ArsipSurat::create([
            'rayon_id' => $rayonId,
            'dibuat_oleh' => $user->id,
            'jenis_surat' => $validated['jenis_surat'],
            'nomor_surat' => $nomorSurat,
            'klasifikasi' => $validated['klasifikasi'],
            'tanggal_surat' => $validated['tanggal_surat'],
            'tanggal_agenda' => $validated['tanggal_agenda'] ?? $validated['tanggal_surat'],
            'asal_atau_tujuan' => $validated['asal_atau_tujuan'],
            'perihal' => $validated['perihal'],
            'ringkasan_isi' => $validated['ringkasan_isi'] ?? null,
            'file_lampiran' => $pathFile,
            'status_arsip' => 'Aktif',
        ]);

        return back()->with('sukses', 'Arsip ' . $validated['jenis_surat'] . ' (' . $nomorSurat . ') berhasil disimpan.');
    }

    /**
     * Ubah status arsip (Aktif / Diarsipkan).
     */
    public function toggleStatusArsip(ArsipSurat $arsip)
    {
        $user = auth()->user();
        $isKomisariatAdmin = $user->hasAnyRole(['superadmin', 'admin_komisariat']);
        $isOwnRayonAdmin = $user->hasRole('admin_rayon') && (int) $user->profilAnggota?->rayon_id === (int) $arsip->rayon_id;

        if (! $isKomisariatAdmin && ! $isOwnRayonAdmin) {
            abort(403, 'Anda tidak berwenang mengubah arsip ini.');
        }

        $arsip->update([
            'status_arsip' => $arsip->status_arsip === 'Aktif' ? 'Diarsipkan' : 'Aktif',
        ]);

        return back()->with('sukses', 'Status arsip surat berhasil diperbarui menjadi ' . $arsip->status_arsip . '.');
    }

    /**
     * Pengajuan surat baru oleh anggota / pengurus.
     */
    public function storePengajuan(Request $request)
    {
        $user = auth()->user();
        $profil = ProfilAnggota::where('user_id', $user->id)->first();

        $validated = $request->validate([
            'jenis_pengajuan' => ['required', 'string', 'max:100'],
            'rayon_id' => ['nullable', 'exists:rayon,id'],
            'tujuan_surat' => ['required', 'string', 'max:255'],
            'perihal' => ['required', 'string', 'max:255'],
            'rincian_keperluan' => ['required', 'string'],
            'tanggal_dibutuhkan' => ['nullable', 'date'],
        ]);

        $rayonId = $validated['rayon_id'] ?? $profil?->rayon_id;

        PengajuanSurat::create([
            'pemohon_id' => $user->id,
            'rayon_id' => $rayonId,
            'jenis_pengajuan' => $validated['jenis_pengajuan'],
            'tujuan_surat' => $validated['tujuan_surat'],
            'perihal' => $validated['perihal'],
            'rincian_keperluan' => $validated['rincian_keperluan'],
            'tanggal_dibutuhkan' => $validated['tanggal_dibutuhkan'] ?? null,
            'status_pengajuan' => 'Diajukan',
        ]);

        return back()->with('sukses', 'Pengajuan surat Anda berhasil dikirim ke sekretariat.');
    }

    /**
     * Proses persetujuan / penolakan pengajuan surat & otomatisasi pencatatan Surat Keluar.
     */
    public function prosesPengajuan(Request $request, PengajuanSurat $pengajuan)
    {
        $user = auth()->user();
        $isKomisariatAdmin = $user->hasAnyRole(['superadmin', 'admin_komisariat']);
        $isOwnRayonAdmin = $user->hasRole('admin_rayon') && (int) $user->profilAnggota?->rayon_id === (int) $pengajuan->rayon_id;

        if (! $isKomisariatAdmin && ! $isOwnRayonAdmin) {
            abort(403, 'Anda tidak memiliki wewenang memproses pengajuan surat ini.');
        }

        $validated = $request->validate([
            'status_pengajuan' => ['required', 'in:Diproses,Disetujui,Ditolak'],
            'nomor_surat_terbit' => ['nullable', 'string', 'max:150'],
            'isi_surat_resmi' => ['nullable', 'string'],
            'file_hasil_surat' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:5120'],
            'catatan_admin' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($request, $pengajuan, $validated, $user) {
            $pathHasil = $pengajuan->file_hasil_surat;
            if ($request->hasFile('file_hasil_surat')) {
                if ($pathHasil && Storage::disk('public')->exists($pathHasil)) {
                    Storage::disk('public')->delete($pathHasil);
                }
                $pathHasil = $request->file('file_hasil_surat')->store('administrasi/terbit', 'public');
            }

            $nomorTerbit = trim((string) ($validated['nomor_surat_terbit'] ?? $pengajuan->nomor_surat_terbit ?? ''));
            $isiResmi = trim((string) ($validated['isi_surat_resmi'] ?? $pengajuan->isi_surat_resmi ?? ''));
            $tanggalTerbit = $pengajuan->tanggal_terbit;

            if ($validated['status_pengajuan'] === 'Disetujui') {
                $tanggalTerbit = $tanggalTerbit ?? now()->toDateString();

                if ($nomorTerbit === '') {
                    $nomorTerbit = ArsipSurat::generateNomorSuratKeluar($pengajuan->rayon, 'A-I', $tanggalTerbit);
                }

                if ($isiResmi === '') {
                    $profilPemohon = ProfilAnggota::with('rayon')->where('user_id', $pengajuan->pemohon_id)->first();
                    $isiResmi = PengajuanSurat::buatTemplateIsiSurat(
                        $pengajuan->jenis_pengajuan,
                        $pengajuan->pemohon,
                        $profilPemohon,
                        $pengajuan->perihal,
                        $pengajuan->tujuan_surat,
                        $pengajuan->rincian_keperluan
                    );
                }

                ArsipSurat::firstOrCreate(
                    ['nomor_surat' => $nomorTerbit],
                    [
                        'rayon_id' => $pengajuan->rayon_id,
                        'dibuat_oleh' => $user->id,
                        'jenis_surat' => 'Surat Keluar',
                        'klasifikasi' => $pengajuan->jenis_pengajuan ?: 'Umum',
                        'tanggal_surat' => $tanggalTerbit,
                        'tanggal_agenda' => $tanggalTerbit,
                        'asal_atau_tujuan' => $pengajuan->tujuan_surat ?: '-',
                        'perihal' => ($pengajuan->perihal ?: 'Surat Keluar') . ' (a.n. ' . ($pengajuan->pemohon?->name ?? 'Kader') . ')',
                        'ringkasan_isi' => $pengajuan->rincian_keperluan,
                        'file_lampiran' => $pathHasil,
                        'status_arsip' => 'Aktif',
                    ]
                );
            }

            $pengajuan->update([
                'diproses_oleh' => $user->id,
                'status_pengajuan' => $validated['status_pengajuan'],
                'nomor_surat_terbit' => $nomorTerbit !== '' ? $nomorTerbit : null,
                'tanggal_terbit' => $tanggalTerbit,
                'isi_surat_resmi' => $isiResmi !== '' ? $isiResmi : null,
                'file_hasil_surat' => $pathHasil,
                'catatan_admin' => $validated['catatan_admin'] ?? null,
            ]);
        });

        return back()->with('sukses', 'Status pengajuan surat berhasil diperbarui.');
    }

    /**
     * Tombol khusus Ketua: ACC & Tandatangani surat resmi + terbitkan nomor & arsip keluar.
     */
    public function accDanTandatanganiKetua(Request $request, PengajuanSurat $pengajuan)
    {
        $user = auth()->user();
        $isKomisariatAdmin = $user->hasAnyRole(['superadmin', 'admin_komisariat']);
        $isOwnRayonAdmin = $user->hasRole('admin_rayon') && (int) $user->profilAnggota?->rayon_id === (int) $pengajuan->rayon_id;

        if (! $isKomisariatAdmin && ! $isOwnRayonAdmin) {
            abort(403, 'Anda tidak berwenang melakukan ACC & tanda tangan Ketua untuk surat ini.');
        }

        $validated = $request->validate([
            'nama_penandatangan_ketua' => ['nullable', 'string', 'max:255'],
            'nomor_surat_terbit' => ['nullable', 'string', 'max:150'],
            'isi_surat_resmi' => ['nullable', 'string'],
            'tanda_tangan_ketua' => ['nullable', 'string'],
            'catatan_admin' => ['nullable', 'string'],
        ]);

        $komisariat = ProfilKomisariat::utama();
        $namaKetuaDefault = $pengajuan->rayon?->ketua_nama
            ?: ($komisariat?->ketua_nama ?: $user->name);

        $namaKetua = trim((string) ($validated['nama_penandatangan_ketua'] ?? $namaKetuaDefault));
        if ($namaKetua === '') {
            $namaKetua = $user->name;
        }

        $ttdData = trim((string) ($validated['tanda_tangan_ketua'] ?? $pengajuan->tanda_tangan_ketua ?? ''));
        if ($ttdData !== '' && ! str_starts_with($ttdData, 'data:image/png;base64,')) {
            $ttdData = $pengajuan->tanda_tangan_ketua ?? '';
        }

        DB::transaction(function () use ($pengajuan, $validated, $user, $namaKetua, $ttdData) {
            $tanggalTerbit = $pengajuan->tanggal_terbit ?? now()->toDateString();
            $nomorTerbit = trim((string) ($validated['nomor_surat_terbit'] ?? $pengajuan->nomor_surat_terbit ?? ''));

            if ($nomorTerbit === '') {
                $nomorTerbit = ArsipSurat::generateNomorSuratKeluar($pengajuan->rayon, 'A-I', $tanggalTerbit);
            }

            $isiResmi = trim((string) ($validated['isi_surat_resmi'] ?? $pengajuan->isi_surat_resmi ?? ''));
            if ($isiResmi === '') {
                $profilPemohon = ProfilAnggota::with('rayon')->where('user_id', $pengajuan->pemohon_id)->first();
                $isiResmi = PengajuanSurat::buatTemplateIsiSurat(
                    $pengajuan->jenis_pengajuan,
                    $pengajuan->pemohon,
                    $profilPemohon,
                    $pengajuan->perihal,
                    $pengajuan->tujuan_surat,
                    $pengajuan->rincian_keperluan
                );
            }

            ArsipSurat::firstOrCreate(
                ['nomor_surat' => $nomorTerbit],
                [
                    'rayon_id' => $pengajuan->rayon_id,
                    'dibuat_oleh' => $user->id,
                    'jenis_surat' => 'Surat Keluar',
                    'klasifikasi' => $pengajuan->jenis_pengajuan ?: 'Umum',
                    'tanggal_surat' => $tanggalTerbit,
                    'tanggal_agenda' => $tanggalTerbit,
                    'asal_atau_tujuan' => $pengajuan->tujuan_surat ?: '-',
                    'perihal' => ($pengajuan->perihal ?: 'Surat Keluar') . ' (a.n. ' . ($pengajuan->pemohon?->name ?? 'Kader') . ')',
                    'ringkasan_isi' => $pengajuan->rincian_keperluan,
                    'file_lampiran' => $pengajuan->file_hasil_surat,
                    'status_arsip' => 'Aktif',
                ]
            );

            $pengajuan->update([
                'diproses_oleh' => $user->id,
                'ditandatangani_oleh' => $user->id,
                'status_pengajuan' => 'Disetujui',
                'nomor_surat_terbit' => $nomorTerbit,
                'tanggal_terbit' => $tanggalTerbit,
                'tanggal_acc_ketua' => now(),
                'nama_penandatangan_ketua' => $namaKetua,
                'tanda_tangan_ketua' => $ttdData !== '' ? $ttdData : null,
                'isi_surat_resmi' => $isiResmi,
                'catatan_admin' => $validated['catatan_admin'] ?? $pengajuan->catatan_admin,
            ]);
        });

        return back()->with('sukses', "Surat berhasil di-ACC & ditandatangani oleh {$namaKetua}.");
    }

    /**
     * Halaman Cetak / Pratinjau Surat Resmi Siap Print / Save as PDF.
     */
    public function cetakSurat(PengajuanSurat $pengajuan)
    {
        $user = auth()->user();
        $isKomisariatAdmin = $user->hasAnyRole(['superadmin', 'admin_komisariat']);
        $isOwnRayonAdmin = $user->hasRole('admin_rayon') && (int) $user->profilAnggota?->rayon_id === (int) $pengajuan->rayon_id;
        $isPemohon = (int) $pengajuan->pemohon_id === (int) $user->id;

        if (! $isKomisariatAdmin && ! $isOwnRayonAdmin && ! $isPemohon) {
            abort(403, 'Anda tidak berhak melihat surat ini.');
        }

        if ($pengajuan->status_pengajuan !== 'Disetujui') {
            return back()->with('peringatan', 'Surat resmi hanya dapat dicetak setelah statusnya Disetujui.');
        }

        $komisariat = ProfilKomisariat::utama();
        $pengajuan->load(['pemohon.profilAnggota.rayon', 'rayon', 'penandatanganKetua']);

        return view('administrasi.cetak_surat', compact('pengajuan', 'komisariat'));
    }

    /**
     * Impor Arsip Surat dari file .xls (hasil ekspor sistem) atau .csv / .txt.
     */
    public function importExcel(Request $request)
    {
        $user = auth()->user();
        $isKomisariatAdmin = $user->hasAnyRole(['superadmin', 'admin_komisariat']);
        $isRayonAdmin = $user->hasRole('admin_rayon');

        if (! $isKomisariatAdmin && ! $isRayonAdmin) {
            abort(403, 'Hanya pengurus yang dapat mengimpor arsip surat.');
        }

        $request->validate([
            'file_impor' => ['required', 'file', 'mimes:csv,txt,xls', 'max:5120'],
        ]);

        $rayonDefaultId = $isKomisariatAdmin ? null : $user->profilAnggota?->rayon_id;
        $konten = file_get_contents($request->file('file_impor')->getRealPath());
        $diimpor = 0;

        if (stripos($konten, '<table') !== false) {
            libxml_use_internal_errors(true);
            $dom = new DOMDocument();
            $dom->loadHTML('<?xml encoding="UTF-8">' . $konten);

            foreach ($dom->getElementsByTagName('tr') as $idx => $tr) {
                if ($idx === 0) {
                    continue;
                }
                $sel = [];
                foreach ($tr->getElementsByTagName('td') as $td) {
                    $sel[] = trim($td->textContent);
                }
                if (count($sel) < 9) {
                    continue;
                }

                $jenis = in_array($sel[1], ['Surat Masuk', 'Surat Keluar'], true) ? $sel[1] : 'Surat Keluar';
                $tanggal = ! empty($sel[5]) ? $sel[5] : now()->toDateString();
                $nomor = $sel[2] !== '' ? $sel[2] : ArsipSurat::generateNomorSuratKeluar(null, 'A-I', $tanggal);

                ArsipSurat::firstOrCreate(
                    ['nomor_surat' => $nomor],
                    [
                        'rayon_id' => $rayonDefaultId,
                        'dibuat_oleh' => $user->id,
                        'jenis_surat' => $jenis,
                        'klasifikasi' => $sel[3] ?: 'Umum',
                        'tanggal_surat' => $tanggal,
                        'tanggal_agenda' => ! empty($sel[6]) ? $sel[6] : $tanggal,
                        'asal_atau_tujuan' => $sel[7] ?: '-',
                        'perihal' => $sel[8] ?: 'Arsip Impor',
                        'ringkasan_isi' => $sel[9] ?? null,
                        'status_arsip' => in_array($sel[10] ?? '', ['Aktif', 'Diarsipkan'], true) ? $sel[10] : 'Aktif',
                    ]
                );
                $diimpor++;
            }

            return back()->with('sukses', "Berhasil memproses {$diimpor} baris arsip surat dari file Excel.");
        }

        $lines = preg_split('/\r\n|\r|\n/', trim($konten));
        foreach ($lines as $idx => $line) {
            if ($idx === 0 || trim($line) === '') {
                continue;
            }
            $delimiter = substr_count($line, ';') > substr_count($line, ',') ? ';' : ',';
            $kolom = str_getcsv($line, $delimiter);
            if (count($kolom) < 5) {
                continue;
            }

            $jenis = in_array(trim($kolom[0] ?? ''), ['Surat Masuk', 'Surat Keluar'], true) ? trim($kolom[0]) : 'Surat Keluar';
            $tanggal = ! empty($kolom[3]) ? trim($kolom[3]) : now()->toDateString();
            $nomor = trim($kolom[1] ?? '') ?: ArsipSurat::generateNomorSuratKeluar(null, 'A-I', $tanggal);

            ArsipSurat::firstOrCreate(
                ['nomor_surat' => $nomor],
                [
                    'rayon_id' => $rayonDefaultId,
                    'dibuat_oleh' => $user->id,
                    'jenis_surat' => $jenis,
                    'klasifikasi' => trim($kolom[2] ?? 'Umum') ?: 'Umum',
                    'tanggal_surat' => $tanggal,
                    'tanggal_agenda' => $tanggal,
                    'asal_atau_tujuan' => trim($kolom[4] ?? '-') ?: '-',
                    'perihal' => trim($kolom[5] ?? 'Arsip Impor') ?: 'Arsip Impor',
                    'ringkasan_isi' => trim($kolom[6] ?? '') ?: null,
                    'status_arsip' => 'Aktif',
                ]
            );
            $diimpor++;
        }

        return back()->with('sukses', "Berhasil memproses {$diimpor} baris arsip surat dari file CSV.");
    }

    /**
     * Ekspor Excel (.xls) untuk Buku Arsip Surat maupun Rekap Pengajuan Surat.
     */
    public function exportExcel(Request $request)
    {
        $user = auth()->user();
        $isKomisariatAdmin = $user->hasAnyRole(['superadmin', 'admin_komisariat']);
        $isRayonAdmin = $user->hasRole('admin_rayon');

        if (! $isKomisariatAdmin && ! $isRayonAdmin) {
            abort(403, 'Ekspor Excel administrasi hanya dapat diakses oleh pengurus.');
        }

        $rayonUserId = $user->profilAnggota?->rayon_id;
        $tipe = $request->get('tipe', 'arsip');
        $tanggalCetak = now()->format('Y-m-d_His');

        if ($tipe === 'pengajuan') {
            $rows = PengajuanSurat::with(['pemohon', 'rayon', 'pemroses'])
                ->when(! $isKomisariatAdmin, fn ($q) => $q->where('rayon_id', $rayonUserId ?: 0))
                ->when($request->filled('status_pengajuan'), fn ($q) => $q->where('status_pengajuan', $request->status_pengajuan))
                ->latest()
                ->get();

            $filename = "rekap_pengajuan_surat_{$tanggalCetak}.xls";
            $html = view('administrasi.export_excel_pengajuan', compact('rows'))->render();
        } else {
            $rows = ArsipSurat::with(['rayon', 'pembuat'])
                ->when(! $isKomisariatAdmin, fn ($q) => $q->where('rayon_id', $rayonUserId ?: 0))
                ->when($request->filled('jenis_surat'), fn ($q) => $q->where('jenis_surat', $request->jenis_surat))
                ->when($request->filled('klasifikasi'), fn ($q) => $q->where('klasifikasi', $request->klasifikasi))
                ->when($request->filled('status_arsip'), fn ($q) => $q->where('status_arsip', $request->status_arsip))
                ->orderByDesc('tanggal_surat')
                ->get();

            $filename = "buku_arsip_surat_{$tanggalCetak}.xls";
            $html = view('administrasi.export_excel_arsip', compact('rows'))->render();
        }

        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }
}
