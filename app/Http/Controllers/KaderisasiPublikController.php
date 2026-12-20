<?php

namespace App\Http\Controllers;

use App\Http\Requests\DaftarKaderisasiRequest;
use App\Models\KegiatanKaderisasi;
use App\Models\ProgramStudi;
use App\Models\Rayon;
use App\Models\SesiKaderisasi;
use App\Services\AbsensiKaderisasiService;
use App\Services\PendaftaranKaderisasiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class KaderisasiPublikController extends Controller
{
    public function index(): View
    {
        $agendaTerbuka = KegiatanKaderisasi::with('rayon')
            ->withCount(['peserta' => fn ($q) => $q->where('status_pendaftaran', '!=', 'Ditolak')])
            ->where('status_kegiatan', 'Aktif')
            ->where('buka_pendaftaran', true)
            ->orderBy('tanggal_mulai')
            ->get();

        return view('publik.kaderisasi.index', compact('agendaTerbuka'));
    }

    public function show(KegiatanKaderisasi $kegiatan): View
    {
        abort_if($kegiatan->status_kegiatan === 'Draft', 404);

        $kegiatan->load(['rayon', 'sesi']);

        $programStudi = ProgramStudi::with('rayon')
            ->where('is_aktif', true)
            ->orderBy('nama_prodi')
            ->get();

        $rayons = Rayon::orderBy('nama_rayon')->get();

        $pesertaSaya = Auth::check()
            ? $kegiatan->peserta()->with('absensi')->where('user_id', Auth::id())->first()
            : null;

        return view('publik.kaderisasi.show', compact('kegiatan', 'programStudi', 'rayons', 'pesertaSaya'));
    }

    public function storeDaftar(
        DaftarKaderisasiRequest $request,
        KegiatanKaderisasi $kegiatan,
        PendaftaranKaderisasiService $pendaftaranService
    ): RedirectResponse {
        $pathBukti = $request->hasFile('bukti_bayar')
            ? $request->file('bukti_bayar')->store('kaderisasi/bukti-bayar', 'public')
            : null;

        $wasGuest = ! $request->user();

        $peserta = $pendaftaranService->daftar(
            $kegiatan,
            $request->validated(),
            $request->user(),
            $pathBukti
        );

        if ($wasGuest) {
            Auth::login($peserta->user);

            return redirect()
                ->route('verification.notice')
                ->with('status', 'Pendaftaran berhasil! Silakan cek email Anda untuk verifikasi akun calon anggota.');
        }

        return redirect()
            ->route('publik.kaderisasi.show', $kegiatan->slug)
            ->with('success', 'Pendaftaran kegiatan kaderisasi berhasil dikirim dan menunggu verifikasi panitia.');
    }

    public function checkInSesi(
        Request $request,
        SesiKaderisasi $sesi,
        AbsensiKaderisasiService $absensiService
    ): RedirectResponse {
        $validated = $request->validate([
            'kode_sesi' => ['nullable', 'string', 'max:20'],
            'qr_token' => ['nullable', 'string', 'max:64'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $absensi = $absensiService->checkInMandiri(
            $sesi,
            $request->user(),
            $validated['kode_sesi'] ?? null,
            $validated['qr_token'] ?? null,
            isset($validated['latitude']) ? (float) $validated['latitude'] : null,
            isset($validated['longitude']) ? (float) $validated['longitude'] : null
        );

        return back()->with('success', "Absensi sesi \"{$sesi->judul_sesi}\" tercatat: {$absensi->status_kehadiran}.");
    }
}
