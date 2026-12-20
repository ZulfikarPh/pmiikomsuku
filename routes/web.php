<?php

use App\Http\Controllers\AdministrasiController;
use App\Http\Controllers\AnggotaController;
use App\Http\Controllers\EvaluasiKaderisasiController;
use App\Http\Controllers\KaderisasiController;
use App\Http\Controllers\KaderisasiPublikController;
use App\Http\Controllers\OrganisasiController;
use App\Http\Controllers\PengaturanRoleController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublikasiController;
use App\Models\KegiatanKaderisasi;
use App\Models\ProfilAnggota;
use App\Models\Publikasi;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| 1. Halaman Publik
|--------------------------------------------------------------------------
*/

Route::get('/', [OrganisasiController::class, 'beranda'])->name('beranda');
Route::get('/profil', [OrganisasiController::class, 'profil'])->name('profil.index');
Route::get('/berita', [OrganisasiController::class, 'berita'])->name('berita.index');
Route::get('/rayon-{slug}', [OrganisasiController::class, 'profilRayon'])->name('rayon.show');
Route::get('/publikasi/{slug}', [PublikasiController::class, 'baca'])->name('publikasi.baca');

// Pendaftaran & info publik kegiatan kaderisasi (mendukung guest & user login)
Route::prefix('agenda-kaderisasi')->name('publik.kaderisasi.')->group(function () {
    Route::get('/', [KaderisasiPublikController::class, 'index'])->name('index');
    Route::get('/{kegiatan:slug}', [KaderisasiPublikController::class, 'show'])->name('show');
    Route::post('/{kegiatan:slug}/daftar', [KaderisasiPublikController::class, 'storeDaftar'])
        ->middleware('throttle:10,1')
        ->name('daftar');
});

/*
|--------------------------------------------------------------------------
| 2. Dashboard Terpadu
|--------------------------------------------------------------------------
*/

Route::get('/dashboard', function () {
    $user = auth()->user();

    if ($user->hasRole('admin_rayon') && $user->profilAnggota) {
        $rayonId = $user->profilAnggota->rayon_id;
        $totalAnggota = ProfilAnggota::where('rayon_id', $rayonId)->count();
        $totalKaderisasi = KegiatanKaderisasi::where('rayon_id', $rayonId)->count();
        $totalPublikasi = Publikasi::where('rayon_id', $rayonId)->count();
    } else {
        $totalAnggota = ProfilAnggota::count();
        $totalKaderisasi = KegiatanKaderisasi::count();
        $totalPublikasi = Publikasi::count();
    }

    return view('dashboard', compact(
        'totalAnggota',
        'totalKaderisasi',
        'totalPublikasi'
    ));
})->middleware(['auth', 'verified'])->name('dashboard');

/*
|--------------------------------------------------------------------------
| 3. Route Terproteksi Login
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {
    // A. Kelola Profil, Logo & Banner Komisariat & Rayon
    Route::prefix('kelola-organisasi')->name('organisasi.')->group(function () {
        Route::get('/', [OrganisasiController::class, 'kelola'])->name('kelola');
        Route::put('/komisariat', [OrganisasiController::class, 'updateKomisariat'])->name('komisariat.update');
        Route::post('/rayon', [OrganisasiController::class, 'storeRayon'])->name('rayon.store');
        Route::put('/rayon/{rayon}', [OrganisasiController::class, 'updateRayon'])->name('rayon.update');
    });

    // B. Modul Administrasi & Persuratan
    Route::prefix('administrasi')->name('administrasi.')->group(function () {
        Route::get('/', [AdministrasiController::class, 'index'])->name('index');
        Route::post('/arsip', [AdministrasiController::class, 'storeArsip'])->name('arsip.store');
        Route::patch('/arsip/{arsip}/status', [AdministrasiController::class, 'toggleStatusArsip'])->name('arsip.status');
        Route::post('/pengajuan', [AdministrasiController::class, 'storePengajuan'])->name('pengajuan.store');
        Route::put('/pengajuan/{pengajuan}/proses', [AdministrasiController::class, 'prosesPengajuan'])->name('pengajuan.proses');
        Route::get('/pengajuan/{pengajuan}/cetak', [AdministrasiController::class, 'cetakSurat'])->name('pengajuan.cetak');
        Route::put('/pengajuan/{pengajuan}/acc-ketua', [AdministrasiController::class, 'accDanTandatanganiKetua'])->name('pengajuan.acc-ketua');
        Route::post('/import/excel', [AdministrasiController::class, 'importExcel'])->name('import.excel');
        Route::get('/export/excel', [AdministrasiController::class, 'exportExcel'])->name('export.excel');
    });

    // C. Profil Anggota Mandiri & Pengajuan Perubahan Data Sensitif
    Route::get('/profil-saya', [AnggotaController::class, 'editProfil'])->name('profil.edit');
    Route::put('/profil-saya', [AnggotaController::class, 'updateProfil'])->name('profil.update');
    Route::post('/profil-saya/ajukan-perubahan', [AnggotaController::class, 'ajukanPerubahanData'])->name('profil.ajukan-perubahan');

    // D. Database Kader / Anggota & Verifikasi Data Sensitif
    Route::prefix('anggota')->name('anggota.')->group(function () {
        Route::get('/', [AnggotaController::class, 'index'])->name('index');
        Route::get('/export/csv', [AnggotaController::class, 'exportCsv'])->name('export.csv');
        Route::get('/import/template', [AnggotaController::class, 'downloadTemplateCsv'])->name('import.template');
        Route::post('/import/csv', [AnggotaController::class, 'importCsv'])->name('import.store');
        Route::post('/perubahan-data/{permintaan}/proses', [AnggotaController::class, 'prosesPerubahanData'])->name('perubahan.proses');
        Route::get('/{profil}', [AnggotaController::class, 'show'])->name('show');
        Route::patch('/{profil}/status', [AnggotaController::class, 'updateStatus'])->name('status.update');
    });

    // E. Kaderisasi, Pelatihan, Absensi Sesi & Evaluasi/Kelulusan
    Route::prefix('kaderisasi')->name('kaderisasi.')->group(function () {
        Route::get('/', [KaderisasiController::class, 'index'])->name('index');
        Route::get('/buat', [KaderisasiController::class, 'create'])->name('create');
        Route::post('/', [KaderisasiController::class, 'store'])->name('store');

        // Diletakkan sebelum /{kegiatan} agar tidak tertabrak parameter slug/ID
        Route::get('/kta/unduh', [KaderisasiController::class, 'unduhKta'])->name('kta');
        Route::get('/piagam/{peserta}', [KaderisasiController::class, 'unduhPiagam'])->name('piagam');

        Route::post('/sesi/{sesi}/check-in', [KaderisasiPublikController::class, 'checkInSesi'])
            ->middleware('throttle:20,1')
            ->name('sesi.checkin');

        Route::get('/{kegiatan}/edit', [KaderisasiController::class, 'edit'])->name('edit');
        Route::put('/{kegiatan}', [KaderisasiController::class, 'update'])->name('update');
        Route::delete('/{kegiatan}', [KaderisasiController::class, 'destroy'])->name('destroy');

        Route::post('/{kegiatan}/sesi/{sesi}/toggle-absensi', [KaderisasiController::class, 'toggleSesiAbsensi'])->name('sesi.toggle');
        Route::post('/{kegiatan}/sesi/{sesi}/absen-mandiri', [KaderisasiController::class, 'absenMandiri'])->name('sesi.absen-mandiri');

        Route::post('/{kegiatan}/panitia', [KaderisasiController::class, 'simpanPanitia'])->name('panitia.store');
        Route::delete('/{kegiatan}/panitia/{penugasan}', [KaderisasiController::class, 'hapusPanitia'])->name('panitia.destroy');

        Route::post('/{kegiatan}/daftar', [KaderisasiController::class, 'daftar'])->name('daftar');
        Route::get('/{kegiatan}/peserta', [KaderisasiController::class, 'kelolaPeserta'])->name('peserta');
        Route::put('/{kegiatan}/evaluasi', [KaderisasiController::class, 'simpanEvaluasi'])->name('evaluasi');
    });

    // F. Panel Operasional Absensi Sesi, Penilaian & Kelulusan
    Route::middleware('verified')->prefix('panel/kaderisasi')->name('kaderisasi.evaluasi.')->group(function () {
        Route::get('/{kegiatan}/panel', [EvaluasiKaderisasiController::class, 'panel'])->name('panel');

        Route::post('/sesi/{sesi}/buka', [EvaluasiKaderisasiController::class, 'bukaSesi'])->name('sesi.buka');
        Route::post('/sesi/{sesi}/rotasi-kode', [EvaluasiKaderisasiController::class, 'rotasiKodeSesi'])->name('sesi.rotasi');
        Route::post('/sesi/{sesi}/tutup', [EvaluasiKaderisasiController::class, 'tutupSesi'])->name('sesi.tutup');
        Route::post('/sesi/{sesi}/peserta/{peserta}/absen', [EvaluasiKaderisasiController::class, 'absenManual'])->name('sesi.absen_manual');

        Route::put('/peserta/{peserta}/evaluasi', [EvaluasiKaderisasiController::class, 'simpanEvaluasi'])->name('peserta.simpan');
        Route::post('/peserta/{peserta}/kelulusan', [EvaluasiKaderisasiController::class, 'putuskanKelulusan'])->name('peserta.kelulusan');
    });

    // G. Kelola Publikasi, Berita & Kajian
    Route::prefix('kelola-publikasi')->name('publikasi.')->group(function () {
        Route::get('/', [PublikasiController::class, 'index'])->name('index');
        Route::get('/kirim', [PublikasiController::class, 'create'])->name('create');
        Route::post('/', [PublikasiController::class, 'store'])->name('store');
        Route::get('/{publikasi}/review', [PublikasiController::class, 'review'])->name('review');
        Route::put('/{publikasi}/review', [PublikasiController::class, 'simpanReview'])->name('simpanReview');
    });

    // H. Pengaturan Role & Permission (Khusus Superadmin)
    Route::middleware('role:superadmin')->prefix('pengaturan-role')->name('pengaturan.role.')->group(function () {
        Route::get('/', [PengaturanRoleController::class, 'index'])->name('index');
        Route::post('/role', [PengaturanRoleController::class, 'simpanRole'])->name('simpanRole');
        Route::put('/role/{role}/permission', [PengaturanRoleController::class, 'perbaruiPermissionRole'])->name('perbaruiPermissionRole');
        Route::delete('/role/{role}', [PengaturanRoleController::class, 'hapusRole'])->name('hapusRole');
        Route::post('/permission', [PengaturanRoleController::class, 'simpanPermission'])->name('simpanPermission');
        Route::put('/pengguna/{user}', [PengaturanRoleController::class, 'tetapkanRoleUser'])->name('tetapkanRoleUser');
    });

    // I. Pengaturan Akun
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
