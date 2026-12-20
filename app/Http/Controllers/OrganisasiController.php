<?php

namespace App\Http\Controllers;

use App\Models\KegiatanKaderisasi;
use App\Models\KepengurusanRayon;
use App\Models\ProfilAnggota;
use App\Models\ProfilKomisariat;
use App\Models\Publikasi;
use App\Models\Rayon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class OrganisasiController extends Controller
{
    private function gantiFileStorage(?string $fileLama, Request $request, string $field, string $folder): ?string
    {
        if (! $request->hasFile($field)) {
            return $fileLama;
        }

        if ($fileLama && Storage::disk('public')->exists($fileLama)) {
            Storage::disk('public')->delete($fileLama);
        }

        return $request->file($field)->store($folder, 'public');
    }

    /**
     * Halaman Utama / Beranda.
     */
    public function beranda()
    {
        $komisariat = ProfilKomisariat::utama();
        $daftarRayon = Rayon::where('is_aktif', true)
            ->withCount(['anggota', 'kegiatanKaderisasi', 'publikasi'])
            ->orderBy('id')
            ->get();

        $publikasiTerbaru = Publikasi::with(['penulis', 'rayon'])
            ->where('status_publikasi', 'Terbit')
            ->latest()
            ->take(6)
            ->get();

        $agendaTerbaru = KegiatanKaderisasi::with('rayon')
            ->whereIn('status_kegiatan', ['Aktif', 'Berlangsung', 'Selesai'])
            ->orderByDesc('tanggal_mulai')
            ->take(4)
            ->get();

        $ringkasan = [
            'jumlah_rayon' => $daftarRayon->count(),
            'total_anggota' => ProfilAnggota::count(),
            'total_kaderisasi' => KegiatanKaderisasi::count(),
            'total_publikasi' => Publikasi::where('status_publikasi', 'Terbit')->count(),
        ];

        return view('beranda', compact(
            'komisariat',
            'daftarRayon',
            'publikasiTerbaru',
            'agendaTerbaru',
            'ringkasan'
        ));
    }

    /**
     * Halaman Profil Organisasi & Susunan Pengurus: /profil
     */
    public function profil()
    {
        $komisariat = ProfilKomisariat::utama();
        $daftarRayon = Rayon::where('is_aktif', true)
            ->withCount(['anggota', 'kegiatanKaderisasi', 'publikasi'])
            ->orderBy('nama_rayon')
            ->get();

        $pengurusRayon = collect();
        if (class_exists(KepengurusanRayon::class) && Schema::hasTable('kepengurusan_rayon')) {
            $relasi = ['rayon'];
            $modelPengurus = new KepengurusanRayon();

            if (method_exists($modelPengurus, 'profilAnggota')) {
                $relasi[] = 'profilAnggota.user';
            } elseif (method_exists($modelPengurus, 'anggota')) {
                $relasi[] = 'anggota.user';
            }

            if (method_exists($modelPengurus, 'user')) {
                $relasi[] = 'user';
            }

            $pengurusRayon = KepengurusanRayon::with($relasi)
                ->latest('id')
                ->take(24)
                ->get();
        }

        $ringkasan = [
            'jumlah_rayon' => $daftarRayon->count(),
            'total_anggota' => ProfilAnggota::count(),
            'total_kaderisasi' => KegiatanKaderisasi::count(),
            'total_publikasi' => Publikasi::where('status_publikasi', 'Terbit')->count(),
        ];

        return view('profil.index', compact(
            'komisariat',
            'daftarRayon',
            'pengurusRayon',
            'ringkasan'
        ));
    }

    /**
     * Halaman Portal Berita & Artikel Publik (Gaya TailNews): /berita
     */
    public function berita(Request $request)
    {
        $komisariat = ProfilKomisariat::utama();
        $daftarRayon = Rayon::where('is_aktif', true)->orderBy('nama_rayon')->get();

        $baseQuery = Publikasi::with(['penulis', 'rayon'])
            ->where('status_publikasi', 'Terbit');

        if ($request->filled('kategori')) {
            $baseQuery->where('kategori', $request->string('kategori')->toString());
        }

        if ($request->filled('rayon_id')) {
            $rayonFilter = $request->string('rayon_id')->toString();
            if ($rayonFilter === 'komisariat') {
                $baseQuery->whereNull('rayon_id');
            } else {
                $baseQuery->where('rayon_id', $rayonFilter);
            }
        }

        if ($request->filled('cari')) {
            $cari = trim($request->string('cari')->toString());
            $baseQuery->where(function ($q) use ($cari) {
                $q->where('judul', 'like', "%{$cari}%")
                    ->orWhere('isi_konten', 'like', "%{$cari}%")
                    ->orWhereHas('penulis', fn ($u) => $u->where('name', 'like', "%{$cari}%"));
            });
        }

        $hasFilter = $request->filled('cari') || $request->filled('kategori') || $request->filled('rayon_id');

        $beritaUtama = null;
        $beritaSorotan = collect();

        if (! $hasFilter) {
            $beritaUtama = (clone $baseQuery)->latest()->first();
            $beritaSorotan = (clone $baseQuery)
                ->when($beritaUtama, fn ($q) => $q->where('id', '!=', $beritaUtama->id))
                ->latest()
                ->take(4)
                ->get();
        }

        $daftarBerita = (clone $baseQuery)
            ->when(! $hasFilter && $beritaUtama, fn ($q) => $q->where('id', '!=', $beritaUtama->id))
            ->latest()
            ->paginate(9)
            ->withQueryString();

        $beritaTerpopuler = Publikasi::with(['penulis', 'rayon'])
            ->where('status_publikasi', 'Terbit')
            ->latest()
            ->take(5)
            ->get();

        $kategoriList = Publikasi::where('status_publikasi', 'Terbit')
            ->whereNotNull('kategori')
            ->distinct()
            ->pluck('kategori')
            ->filter()
            ->values();

        if ($kategoriList->isEmpty() && defined(Publikasi::class . '::KATEGORI_LIST')) {
            $kategoriList = collect(Publikasi::KATEGORI_LIST);
        }

        return view('publik.berita.index', compact(
            'komisariat',
            'daftarRayon',
            'beritaUtama',
            'beritaSorotan',
            'daftarBerita',
            'beritaTerpopuler',
            'kategoriList'
        ));
    }

    /**
     * Halaman Profil masing-masing Rayon: /rayon-{slug}
     */
    public function profilRayon(string $slug)
    {
        $komisariat = ProfilKomisariat::utama();
        $rayon = Rayon::where('slug', $slug)
            ->withCount(['anggota', 'kegiatanKaderisasi'])
            ->firstOrFail();

        $semuaRayon = Rayon::where('is_aktif', true)
            ->orderBy('nama_rayon')
            ->get();

        $publikasiRayon = Publikasi::with('penulis')
            ->where('rayon_id', $rayon->id)
            ->where('status_publikasi', 'Terbit')
            ->latest()
            ->take(6)
            ->get();

        $kaderisasiRayon = KegiatanKaderisasi::where('rayon_id', $rayon->id)
            ->orderByDesc('tanggal_mulai')
            ->take(6)
            ->get();

        return view('rayon.show', compact(
            'komisariat',
            'rayon',
            'semuaRayon',
            'publikasiRayon',
            'kaderisasiRayon'
        ));
    }

    /**
     * Halaman Kelola Profil Komisariat & Data Rayon (Terproteksi Login).
     */
    public function kelola()
    {
        $user = auth()->user();

        if (! $user->hasAnyRole(['superadmin', 'admin_komisariat', 'admin_rayon'])) {
            abort(403, 'Anda tidak memiliki akses ke halaman pengelolaan organisasi.');
        }

        $komisariat = ProfilKomisariat::utama();
        $isKomisariatAdmin = $user->hasAnyRole(['superadmin', 'admin_komisariat']);
        $rayonUserId = $user->profilAnggota?->rayon_id;

        $daftarRayon = Rayon::withCount(['anggota', 'kegiatanKaderisasi', 'publikasi'])
            ->when(! $isKomisariatAdmin, function ($q) use ($rayonUserId) {
                $q->where('id', $rayonUserId ?: 0);
            })
            ->orderBy('nama_rayon')
            ->get();

        return view('organisasi.kelola', compact(
            'komisariat',
            'daftarRayon',
            'isKomisariatAdmin',
            'rayonUserId'
        ));
    }

    /**
     * Perbarui Profil, Logo & Banner Komisariat.
     */
    public function updateKomisariat(Request $request)
    {
        $user = auth()->user();

        if (! $user->hasAnyRole(['superadmin', 'admin_komisariat'])) {
            abort(403, 'Hanya Superadmin atau Admin Komisariat yang dapat mengubah profil Komisariat.');
        }

        $validated = $request->validate([
            'nama_komisariat' => ['required', 'string', 'max:255'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'periode' => ['nullable', 'string', 'max:120'],
            'ketua_nama' => ['nullable', 'string', 'max:150'],
            'sekretaris_nama' => ['nullable', 'string', 'max:150'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,svg', 'max:2048'],
            'banner' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'deskripsi' => ['nullable', 'string'],
            'visi_misi' => ['nullable', 'string'],
            'sekretariat' => ['nullable', 'string', 'max:255'],
            'email_resmi' => ['nullable', 'email', 'max:255'],
            'kontak_resmi' => ['nullable', 'string', 'max:100'],
            'instagram' => ['nullable', 'string', 'max:150'],
        ]);

        $komisariat = ProfilKomisariat::query()->first() ?? new ProfilKomisariat();
        $validated['logo'] = $this->gantiFileStorage($komisariat->logo, $request, 'logo', 'organisasi/komisariat');
        $validated['banner'] = $this->gantiFileStorage($komisariat->banner, $request, 'banner', 'organisasi/komisariat/banner');

        $komisariat->fill($validated)->save();

        return back()->with('sukses', 'Profil, logo & banner Komisariat berhasil diperbarui.');
    }

    /**
     * Tambah Rayon baru.
     */
    public function storeRayon(Request $request)
    {
        $user = auth()->user();

        if (! $user->hasAnyRole(['superadmin', 'admin_komisariat'])) {
            abort(403, 'Hanya Superadmin atau Admin Komisariat yang dapat menambahkan Rayon.');
        }

        $validated = $request->validate([
            'nama_rayon' => ['required', 'string', 'max:150'],
            'fakultas' => ['required', 'string', 'max:150'],
            'periode' => ['nullable', 'string', 'max:120'],
            'ketua_nama' => ['nullable', 'string', 'max:150'],
            'sekretaris_nama' => ['nullable', 'string', 'max:150'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,svg', 'max:2048'],
            'banner' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'deskripsi' => ['nullable', 'string'],
            'visi_misi' => ['nullable', 'string'],
            'sekretariat' => ['nullable', 'string', 'max:255'],
            'kontak' => ['nullable', 'string', 'max:100'],
            'instagram' => ['nullable', 'string', 'max:150'],
        ]);

        Rayon::create([
            'nama_rayon' => $validated['nama_rayon'],
            'slug' => Rayon::generateUniqueSlug($validated['nama_rayon']),
            'fakultas' => $validated['fakultas'],
            'periode' => $validated['periode'] ?? null,
            'ketua_nama' => $validated['ketua_nama'] ?? null,
            'sekretaris_nama' => $validated['sekretaris_nama'] ?? null,
            'logo' => $this->gantiFileStorage(null, $request, 'logo', 'organisasi/rayon'),
            'banner' => $this->gantiFileStorage(null, $request, 'banner', 'organisasi/rayon/banner'),
            'deskripsi' => $validated['deskripsi'] ?? null,
            'visi_misi' => $validated['visi_misi'] ?? null,
            'sekretariat' => $validated['sekretariat'] ?? null,
            'kontak' => $validated['kontak'] ?? null,
            'instagram' => $validated['instagram'] ?? null,
            'is_aktif' => true,
        ]);

        return back()->with('sukses', 'Data Rayon baru berhasil ditambahkan.');
    }

    /**
     * Perbarui Profil, Logo & Banner Rayon.
     */
    public function updateRayon(Request $request, Rayon $rayon)
    {
        $user = auth()->user();
        $isKomisariatAdmin = $user->hasAnyRole(['superadmin', 'admin_komisariat']);
        $isOwnRayonAdmin = $user->hasRole('admin_rayon') && (int) $user->profilAnggota?->rayon_id === (int) $rayon->id;

        if (! $isKomisariatAdmin && ! $isOwnRayonAdmin) {
            abort(403, 'Anda tidak berwenang mengubah data Rayon ini.');
        }

        $validated = $request->validate([
            'nama_rayon' => ['required', 'string', 'max:150'],
            'fakultas' => ['required', 'string', 'max:150'],
            'periode' => ['nullable', 'string', 'max:120'],
            'ketua_nama' => ['nullable', 'string', 'max:150'],
            'sekretaris_nama' => ['nullable', 'string', 'max:150'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,svg', 'max:2048'],
            'banner' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'deskripsi' => ['nullable', 'string'],
            'visi_misi' => ['nullable', 'string'],
            'sekretariat' => ['nullable', 'string', 'max:255'],
            'kontak' => ['nullable', 'string', 'max:100'],
            'instagram' => ['nullable', 'string', 'max:150'],
            'is_aktif' => ['nullable', 'boolean'],
        ]);

        $validated['logo'] = $this->gantiFileStorage($rayon->logo, $request, 'logo', 'organisasi/rayon');
        $validated['banner'] = $this->gantiFileStorage($rayon->banner, $request, 'banner', 'organisasi/rayon/banner');

        if ($isKomisariatAdmin) {
            $validated['slug'] = Rayon::generateUniqueSlug($validated['nama_rayon'], $rayon->id);
            $validated['is_aktif'] = $request->boolean('is_aktif', true);
        } else {
            unset($validated['is_aktif']);
        }

        $rayon->update($validated);

        return back()->with('sukses', 'Profil, logo & banner ' . $rayon->nama_rayon . ' berhasil diperbarui.');
    }
}
