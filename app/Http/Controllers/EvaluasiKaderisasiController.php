<?php

namespace App\Http\Controllers;

use App\Models\KegiatanKaderisasi;
use App\Models\PesertaKaderisasi;
use App\Models\SesiKaderisasi;
use App\Services\AbsensiKaderisasiService;
use App\Services\KelulusanKaderisasiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EvaluasiKaderisasiController extends Controller
{
    public function panel(KegiatanKaderisasi $kegiatan): View
    {
        Gate::authorize('evaluasi', $kegiatan);

        $kegiatan->load([
            'rayon',
            'sesi' => fn ($q) => $q->withCount([
                'absensi as total_hadir' => fn ($aq) => $aq->whereIn('status_kehadiran', ['Hadir', 'Terlambat']),
            ]),
            'peserta' => fn ($q) => $q->with(['user.profilAnggota.programStudi', 'rayonTujuan', 'absensi']),
        ]);

        return view('kaderisasi.evaluasi.panel', compact('kegiatan'));
    }

    public function bukaSesi(
        Request $request,
        SesiKaderisasi $sesi,
        AbsensiKaderisasiService $absensiService
    ): RedirectResponse {
        Gate::authorize('evaluasi', $sesi->kegiatan);

        $validated = $request->validate([
            'toleransi_menit' => ['nullable', 'integer', 'min:0', 'max:180'],
        ]);

        $sesi = $absensiService->bukaSesi($sesi, (int) ($validated['toleransi_menit'] ?? 15));

        return back()->with('success', "Absensi sesi dibuka. Kode PIN Sesi: {$sesi->kode_sesi}");
    }

    public function rotasiKodeSesi(
        SesiKaderisasi $sesi,
        AbsensiKaderisasiService $absensiService
    ): RedirectResponse {
        Gate::authorize('evaluasi', $sesi->kegiatan);

        $sesi = $absensiService->rotasiKodeSesi($sesi);

        return back()->with('success', "PIN & QR sesi diperbarui. Kode baru: {$sesi->kode_sesi}");
    }

    public function tutupSesi(
        SesiKaderisasi $sesi,
        AbsensiKaderisasiService $absensiService
    ): RedirectResponse {
        Gate::authorize('evaluasi', $sesi->kegiatan);

        $absensiService->tutupSesi($sesi);

        return back()->with('success', "Absensi sesi \"{$sesi->judul_sesi}\" telah ditutup.");
    }

    public function absenManual(
        Request $request,
        SesiKaderisasi $sesi,
        PesertaKaderisasi $peserta,
        AbsensiKaderisasiService $absensiService
    ): RedirectResponse {
        Gate::authorize('evaluasi', $sesi->kegiatan);

        $validated = $request->validate([
            'status_kehadiran' => ['required', Rule::in(['Hadir', 'Terlambat', 'Izin', 'Sakit', 'Alpa'])],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $absensiService->catatManualOlehPanitia(
            $sesi,
            $peserta,
            $validated['status_kehadiran'],
            $request->user(),
            $validated['keterangan'] ?? null
        );

        return back()->with('success', 'Kehadiran peserta diperbarui dan rekap kehadiran disinkronkan.');
    }

    public function simpanEvaluasi(
        Request $request,
        PesertaKaderisasi $peserta,
        AbsensiKaderisasiService $absensiService
    ): RedirectResponse {
        Gate::authorize('evaluasi', $peserta->kegiatan);

        $validated = $request->validate([
            'status_pendaftaran' => ['nullable', Rule::in(['Menunggu', 'Terverifikasi', 'Lolos Screening', 'Aktif', 'Ditolak'])],
            'kelompok' => ['nullable', 'string', 'max:100'],
            'nilai_peserta' => ['nullable', 'array'],
            'nilai_peserta.*' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'catatan_evaluasi' => ['nullable', 'string', 'max:2000'],
            'rtl' => ['nullable', 'string', 'max:2000'],
        ]);

        $nilaiPeserta = $validated['nilai_peserta'] ?? ($peserta->nilai_peserta ?? []);
        $nilaiAkhir = $absensiService->hitungNilaiAkhir($peserta->kegiatan, $nilaiPeserta);

        $peserta->update([
            'status_pendaftaran' => $validated['status_pendaftaran'] ?? $peserta->status_pendaftaran,
            'kelompok' => $validated['kelompok'] ?? $peserta->kelompok,
            'nilai_peserta' => $nilaiPeserta,
            'nilai_akhir' => $nilaiAkhir,
            'catatan_evaluasi' => $validated['catatan_evaluasi'] ?? $peserta->catatan_evaluasi,
            'rtl' => $validated['rtl'] ?? $peserta->rtl,
        ]);

        return back()->with('success', 'Evaluasi dan nilai peserta berhasil disimpan.');
    }

    public function putuskanKelulusan(
        Request $request,
        PesertaKaderisasi $peserta,
        KelulusanKaderisasiService $kelulusanService
    ): RedirectResponse {
        Gate::authorize('kelola', $peserta->kegiatan);

        $validated = $request->validate([
            'status_kelulusan' => ['required', Rule::in(['Lulus / ACC', 'Lulus Bersyarat', 'Tidak Lulus', 'Menunggu'])],
            'catatan_evaluasi' => ['nullable', 'string', 'max:2000'],
            'rtl' => ['nullable', 'string', 'max:2000'],
        ]);

        $kelulusanService->prosesKelulusan(
            $peserta,
            $validated['status_kelulusan'],
            $request->user(),
            $validated['catatan_evaluasi'] ?? null,
            $validated['rtl'] ?? null
        );

        return back()->with('success', "Status kelulusan {$peserta->user->name} ditetapkan: {$validated['status_kelulusan']}.");
    }
}
