<?php

namespace App\Http\Controllers;

use App\Models\ProfilAnggota;
use App\Models\Rayon;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AnggotaController extends Controller
{
    private function canManageTarget($user, ProfilAnggota $profil): bool
    {
        if ($user->hasAnyRole(['superadmin', 'admin_komisariat'])) {
            return true;
        }

        if ($user->hasRole('admin_rayon')) {
            $rayonId = $user->profilAnggota?->rayon_id;

            return $rayonId && (int) $profil->rayon_id === (int) $rayonId;
        }

        return false;
    }

    private function buildFilteredQuery(Request $request)
    {
        $user = auth()->user();
        $query = ProfilAnggota::with(['user', 'rayon']);

        if ($user->hasRole('admin_rayon')) {
            $rayonId = $user->profilAnggota?->rayon_id;
            $query->where('rayon_id', $rayonId ?: 0);
        } elseif ($request->filled('rayon_id')) {
            $query->where('rayon_id', $request->rayon_id);
        }

        if ($request->filled('status')) {
            $query->where('status_keanggotaan', $request->status);
        }

        if ($request->filled('status_aktif')) {
            $query->where('status_aktif', $request->status_aktif);
        }

        if ($request->filled('jenjang')) {
            $query->where('jenjang_terakhir', $request->jenjang);
        }

        if ($request->filled('angkatan')) {
            $query->where('angkatan', $request->angkatan);
        }

        if ($request->filled('cari')) {
            $cari = trim((string) $request->cari);
            $query->where(function ($q) use ($cari) {
                $q->where('nim', 'like', "%{$cari}%")
                    ->orWhere('nia', 'like', "%{$cari}%")
                    ->orWhere('program_studi', 'like', "%{$cari}%")
                    ->orWhere('no_hp', 'like', "%{$cari}%")
                    ->orWhereHas('user', function ($u) use ($cari) {
                        $u->where('name', 'like', "%{$cari}%")
                            ->orWhere('email', 'like', "%{$cari}%");
                    });
            });
        }

        return $query;
    }

    /**
     * Tampilkan daftar anggota & rekap statistik sesuai hak akses (Komisariat vs Rayon).
     */
    public function index(Request $request)
    {
        $user = auth()->user();

        if (! $user->hasAnyRole(['superadmin', 'admin_komisariat', 'admin_rayon'])) {
            abort(403, 'Anda tidak memiliki akses ke daftar anggota.');
        }

        if ($user->hasRole('admin_rayon') && ! $user->profilAnggota?->rayon_id) {
            return redirect()->route('profil.edit')
                ->with('peringatan', 'Lengkapi data Rayon pada profil Anda terlebih dahulu.');
        }

        $query = $this->buildFilteredQuery($request);

        $statistik = [
            'total' => (clone $query)->count(),
            'aktif' => (clone $query)->where('status_aktif', 'Aktif')->count(),
            'punya_nia' => (clone $query)->whereNotNull('nia')->where('nia', '!=', '')->count(),
            'kader_lanjut' => (clone $query)->whereIn('jenjang_terakhir', ['PKD', 'PKL', 'PKN'])->count(),
        ];

        $daftarRayon = Rayon::orderBy('nama_rayon')->get();
        $daftarAngkatan = ProfilAnggota::select('angkatan')
            ->distinct()
            ->orderByDesc('angkatan')
            ->pluck('angkatan');

        $anggotaList = $query->orderByDesc('angkatan')
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('anggota.index', compact(
            'anggotaList',
            'daftarRayon',
            'daftarAngkatan',
            'statistik'
        ));
    }

    /**
     * Detail profil anggota/kader beserta riwayat kegiatan kaderisasi.
     */
    public function show(ProfilAnggota $profil)
    {
        $user = auth()->user();

        if (! $user->hasAnyRole(['superadmin', 'admin_komisariat', 'admin_rayon']) && (int) $profil->user_id !== (int) $user->id) {
            abort(403, 'Anda tidak berwenang melihat detail anggota ini.');
        }

        if ($user->hasRole('admin_rayon') && ! $this->canManageTarget($user, $profil)) {
            abort(403, 'Anggota ini berada di luar Rayon Anda.');
        }

        $profil->load([
            'user',
            'rayon',
            'kepesertaanKaderisasi.kegiatan.rayon',
        ]);

        $bolehKelola = $this->canManageTarget($user, $profil);

        return view('anggota.show', compact('profil', 'bolehKelola'));
    }

    /**
     * Perbarui status keanggotaan, status aktif, jenjang, atau NIA oleh pengurus berwenang.
     */
    public function updateStatus(Request $request, ProfilAnggota $profil)
    {
        $user = auth()->user();

        if (! $this->canManageTarget($user, $profil)) {
            abort(403, 'Anda tidak berwenang mengubah status keanggotaan data ini.');
        }

        $validated = $request->validate([
            'jenjang_terakhir' => ['required', Rule::in(ProfilAnggota::JENJANG_LIST)],
            'status_keanggotaan' => ['required', Rule::in(ProfilAnggota::STATUS_KEANGGOTAAN_LIST)],
            'status_aktif' => ['required', Rule::in(ProfilAnggota::STATUS_AKTIF_LIST)],
            'nia' => ['nullable', 'string', 'max:50', Rule::unique('profil_anggota', 'nia')->ignore($profil->id)],
        ]);

        $niaFinal = filled($validated['nia'] ?? null)
            ? trim((string) $validated['nia'])
            : ($profil->nia ?: (in_array($validated['jenjang_terakhir'], ['Mapaba', 'PKD', 'PKL', 'PKN'], true)
                ? sprintf('NIA-KSK-%s-%04d', date('Y'), $profil->id)
                : null));

        $profil->update([
            'jenjang_terakhir' => $validated['jenjang_terakhir'],
            'status_keanggotaan' => $validated['status_keanggotaan'],
            'status_aktif' => $validated['status_aktif'],
            'nia' => $niaFinal,
        ]);

        return back()->with('sukses', 'Status keanggotaan & jenjang kaderisasi berhasil diperbarui.');
    }

    /**
     * Unduh template CSV untuk impor massal anggota/kader.
     */
    public function downloadTemplateCsv()
    {
        $user = auth()->user();

        if (! $user->hasAnyRole(['superadmin', 'admin_komisariat', 'admin_rayon'])) {
            abort(403, 'Anda tidak memiliki akses untuk mengunduh template impor.');
        }

        $namaRayonContoh = $user->hasRole('admin_rayon')
            ? ($user->profilAnggota?->rayon?->nama_rayon ?? 'Rayon Tarbiyah')
            : (Rayon::orderBy('id')->value('nama_rayon') ?? 'Rayon Tarbiyah');

        $filename = 'template-impor-anggota-pmii.csv';

        return response()->streamDownload(function () use ($namaRayonContoh) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, [
                'nama_lengkap',
                'email',
                'nim',
                'nia',
                'nama_rayon',
                'program_studi',
                'angkatan',
                'jenis_kelamin',
                'no_hp',
                'alamat',
                'jenjang_terakhir',
                'status_keanggotaan',
                'status_aktif',
            ]);

            fputcsv($handle, [
                'Ahmad Zaini Dahlan',
                'zaini.kader@example.com',
                '2310110045',
                '',
                $namaRayonContoh,
                'Pendidikan Agama Islam',
                '2024',
                'Laki-laki',
                '081234567890',
                'Jl. Conge Ngembalrejo, Bae, Kudus',
                'Mapaba',
                'Anggota',
                'Aktif',
            ]);

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Proses impor massal data anggota/kader dari file CSV.
     */
    public function importCsv(Request $request)
    {
        $user = auth()->user();

        if (! $user->hasAnyRole(['superadmin', 'admin_komisariat', 'admin_rayon'])) {
            abort(403, 'Anda tidak memiliki akses untuk mengimpor data anggota.');
        }

        $request->validate([
            'file_csv' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ], [
            'file_csv.required' => 'Pilih file CSV yang akan diimpor.',
            'file_csv.mimes' => 'Format file harus berupa .csv.',
            'file_csv.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        $rayonAdmin = $user->hasRole('admin_rayon') ? $user->profilAnggota?->rayon_id : null;
        if ($user->hasRole('admin_rayon') && ! $rayonAdmin) {
            return back()->with('peringatan', 'Lengkapi data Rayon pada profil Anda terlebih dahulu sebelum mengimpor.');
        }

        $path = $request->file('file_csv')->getRealPath();
        $handle = fopen($path, 'r');

        if (! $handle) {
            return back()->with('peringatan', 'File CSV tidak dapat dibaca.');
        }

        $firstLine = fgets($handle);
        rewind($handle);
        $delimiter = ($firstLine !== false && substr_count($firstLine, ';') > substr_count($firstLine, ',')) ? ';' : ',';

        $headerRaw = fgetcsv($handle, 0, $delimiter);
        if (! $headerRaw) {
            fclose($handle);
            return back()->with('peringatan', 'File CSV kosong.');
        }

        $headers = array_map(function ($h) {
            $clean = preg_replace('/^\xEF\xBB\xBF/', '', (string) $h);
            return strtolower(trim($clean));
        }, $headerRaw);

        $rayonMap = Rayon::all()->mapWithKeys(fn ($r) => [strtolower(trim($r->nama_rayon)) => $r->id]);
        $defaultRayonId = $rayonAdmin ?: Rayon::orderBy('id')->value('id');

        $berhasil = 0;
        $gagal = [];
        $barisKe = 1;

        DB::beginTransaction();
        try {
            while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
                $barisKe++;

                if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                    continue;
                }

                $data = [];
                foreach ($headers as $idx => $kolom) {
                    $data[$kolom] = isset($row[$idx]) ? trim((string) $row[$idx]) : '';
                }

                $nama = $data['nama_lengkap'] ?? ($data['nama'] ?? '');
                $email = strtolower($data['email'] ?? '');

                if ($nama === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $gagal[] = "Baris {$barisKe}: Nama kosong atau format email tidak valid ({$email}).";
                    continue;
                }

                if ($rayonAdmin) {
                    $rayonId = $rayonAdmin;
                } else {
                    $namaRayonCsv = strtolower($data['nama_rayon'] ?? ($data['rayon'] ?? ''));
                    $rayonId = $rayonMap[$namaRayonCsv] ?? $defaultRayonId;
                }

                if (! $rayonId) {
                    $gagal[] = "Baris {$barisKe}: Data Rayon belum tersedia di sistem.";
                    continue;
                }

                $jkRaw = strtolower($data['jenis_kelamin'] ?? '');
                $jenisKelamin = in_array($jkRaw, ['p', 'perempuan', 'wanita'], true) ? 'Perempuan' : 'Laki-laki';

                $jenjangRaw = $data['jenjang_terakhir'] ?? 'Belum Mapaba';
                $jenjang = in_array($jenjangRaw, ProfilAnggota::JENJANG_LIST, true) ? $jenjangRaw : 'Belum Mapaba';

                $statusAnggotaRaw = $data['status_keanggotaan'] ?? ($jenjang === 'Belum Mapaba' ? 'Calon Anggota' : 'Anggota');
                $statusKeanggotaan = in_array($statusAnggotaRaw, ProfilAnggota::STATUS_KEANGGOTAAN_LIST, true)
                    ? $statusAnggotaRaw
                    : 'Calon Anggota';

                $statusAktifRaw = $data['status_aktif'] ?? 'Aktif';
                $statusAktif = in_array($statusAktifRaw, ProfilAnggota::STATUS_AKTIF_LIST, true)
                    ? $statusAktifRaw
                    : 'Aktif';

                $angkatan = is_numeric($data['angkatan'] ?? null)
                    ? (int) $data['angkatan']
                    : (int) date('Y');

                $nim = ($data['nim'] ?? '') !== '' ? $data['nim'] : null;
                $nia = ($data['nia'] ?? '') !== '' ? $data['nia'] : null;

                $akunUser = User::firstOrCreate(
                    ['email' => $email],
                    [
                        'name' => $nama,
                        'password' => Hash::make('pmiikomsuku123'),
                    ]
                );

                if ($akunUser->wasRecentlyCreated) {
                    $akunUser->assignRole('anggota');
                } else {
                    $akunUser->update(['name' => $nama]);
                }

                ProfilAnggota::updateOrCreate(
                    ['user_id' => $akunUser->id],
                    [
                        'rayon_id' => $rayonId,
                        'nim' => $nim,
                        'nia' => $nia,
                        'program_studi' => ($data['program_studi'] ?? '') !== '' ? $data['program_studi'] : '-',
                        'no_hp' => ($data['no_hp'] ?? '') !== '' ? $data['no_hp'] : '-',
                        'angkatan' => $angkatan,
                        'alamat' => ($data['alamat'] ?? '') !== '' ? $data['alamat'] : '-',
                        'jenis_kelamin' => $jenisKelamin,
                        'jenjang_terakhir' => $jenjang,
                        'status_keanggotaan' => $statusKeanggotaan,
                        'status_aktif' => $statusAktif,
                    ]
                );

                $berhasil++;
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            fclose($handle);
            return back()->with('peringatan', 'Impor dibatalkan karena terjadi kendala data: ' . $e->getMessage());
        }

        fclose($handle);

        $pesan = "Impor selesai: {$berhasil} data anggota berhasil diproses (password default akun baru: pmiikomsuku123).";
        if (! empty($gagal)) {
            $ringkasanGagal = implode(' | ', array_slice($gagal, 0, 3));
            return redirect()->route('anggota.index')
                ->with('sukses', $pesan)
                ->with('peringatan', 'Sebagian baris dilewati (' . count($gagal) . ' baris): ' . $ringkasanGagal);
        }

        return redirect()->route('anggota.index')->with('sukses', $pesan);
    }

    /**
     * Ekspor data anggota/kader sesuai filter aktif ke format CSV (kompatibel Excel).
     */
    public function exportCsv(Request $request)
    {
        $user = auth()->user();

        if (! $user->hasAnyRole(['superadmin', 'admin_komisariat', 'admin_rayon'])) {
            abort(403, 'Anda tidak memiliki akses untuk mengekspor data anggota.');
        }

        $rows = $this->buildFilteredQuery($request)
            ->orderByDesc('angkatan')
            ->get();

        $filename = 'database-anggota-pmii-komsuku-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, [
                'Nama Lengkap',
                'Email',
                'NIM',
                'NIA',
                'Rayon',
                'Program Studi',
                'Angkatan',
                'Jenis Kelamin',
                'No HP',
                'Jenjang Kaderisasi',
                'Status Keanggotaan',
                'Status Aktif',
            ]);

            foreach ($rows as $item) {
                fputcsv($handle, [
                    $item->user?->name ?? '-',
                    $item->user?->email ?? '-',
                    $item->nim ?? '-',
                    $item->nia ?? '-',
                    $item->rayon?->nama_rayon ?? 'Komisariat',
                    $item->program_studi,
                    $item->angkatan,
                    $item->jenis_kelamin,
                    $item->no_hp,
                    $item->jenjang_terakhir,
                    $item->status_keanggotaan,
                    $item->status_aktif,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Form edit profil / data diri milik pengguna yang login.
     */
    public function editProfil()
    {
        $user = auth()->user();
        $profil = ProfilAnggota::firstOrNew(['user_id' => $user->id]);
        $daftarRayon = Rayon::orderBy('nama_rayon')->get();

        return view('anggota.profil', compact('user', 'profil', 'daftarRayon'));
    }

    /**
     * Simpan atau perbarui data profil anggota.
     */
    public function updateProfil(Request $request)
    {
        $user = auth()->user();
        $profilLama = ProfilAnggota::where('user_id', $user->id)->first();
        $isPengurus = $user->hasAnyRole(['superadmin', 'admin_komisariat', 'admin_rayon']);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'rayon_id' => ['required', 'exists:rayon,id'],
            'nim' => ['nullable', 'string', 'max:50', Rule::unique('profil_anggota', 'nim')->ignore($profilLama?->id)],
            'nia' => ['nullable', 'string', 'max:50', Rule::unique('profil_anggota', 'nia')->ignore($profilLama?->id)],
            'program_studi' => ['required', 'string', 'max:150'],
            'no_hp' => ['required', 'string', 'max:20'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'angkatan' => ['required', 'integer', 'min:1990', 'max:' . (date('Y') + 1)],
            'alamat' => ['required', 'string'],
            'jenis_kelamin' => ['required', Rule::in(['Laki-laki', 'Perempuan'])],
            'jenjang_terakhir' => ['nullable', Rule::in(ProfilAnggota::JENJANG_LIST)],
            'minat_bakat' => ['nullable', 'string', 'max:500'],
            'status_keanggotaan' => ['nullable', Rule::in(ProfilAnggota::STATUS_KEANGGOTAAN_LIST)],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.unique' => 'Email sudah digunakan akun lain.',
            'rayon_id.required' => 'Rayon / Fakultas wajib dipilih.',
            'program_studi.required' => 'Program studi wajib diisi.',
            'no_hp.required' => 'Nomor HP wajib diisi.',
            'foto.image' => 'File foto harus berupa gambar.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
            'angkatan.required' => 'Angkatan wajib diisi.',
            'alamat.required' => 'Alamat wajib diisi.',
            'jenis_kelamin.required' => 'Jenis kelamin wajib dipilih.',
        ]);

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
        ]);

        $pathFoto = $profilLama?->foto;
        if ($request->hasFile('foto')) {
            if ($pathFoto && Storage::disk('public')->exists($pathFoto)) {
                Storage::disk('public')->delete($pathFoto);
            }
            $pathFoto = $request->file('foto')->store('foto-anggota', 'public');
        }

        $jenjangFinal = $isPengurus
            ? ($validated['jenjang_terakhir'] ?? ($profilLama?->jenjang_terakhir ?? 'Belum Mapaba'))
            : ($profilLama?->jenjang_terakhir ?? 'Belum Mapaba');

        $statusKeanggotaanFinal = $isPengurus
            ? ($validated['status_keanggotaan'] ?? ($profilLama?->status_keanggotaan ?? 'Calon Anggota'))
            : ($profilLama?->status_keanggotaan ?? 'Calon Anggota');

        $niaFinal = $isPengurus
            ? ($validated['nia'] ?? $profilLama?->nia)
            : $profilLama?->nia;

        ProfilAnggota::updateOrCreate(
            ['user_id' => $user->id],
            [
                'rayon_id' => $validated['rayon_id'],
                'nim' => $validated['nim'] ?? null,
                'nia' => $niaFinal,
                'program_studi' => $validated['program_studi'],
                'no_hp' => $validated['no_hp'],
                'foto' => $pathFoto,
                'angkatan' => $validated['angkatan'],
                'alamat' => $validated['alamat'],
                'jenis_kelamin' => $validated['jenis_kelamin'],
                'jenjang_terakhir' => $jenjangFinal,
                'minat_bakat' => $validated['minat_bakat'] ?? null,
                'status_keanggotaan' => $statusKeanggotaanFinal,
                'status_aktif' => $profilLama?->status_aktif ?? 'Aktif',
            ]
        );

        return redirect()->route('profil.edit')
            ->with('sukses', 'Data profil anggota berhasil disimpan.');
    }
}
