<?php

namespace App\Http\Controllers;

use App\Models\Publikasi;
use App\Models\Rayon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PublikasiController extends Controller
{
    private function generateUniqueSlug(string $judul): string
    {
        $dasar = Str::slug($judul);
        $slug = $dasar !== '' ? $dasar : 'karya-kader';

        if (! Publikasi::where('slug', $slug)->exists()) {
            return $slug;
        }

        return $slug . '-' . now()->format('YmdHis') . '-' . random_int(10, 99);
    }

    /**
     * Halaman baca artikel/berita publik.
     */
    public function baca(string $slug)
    {
        $publikasi = Publikasi::with(['penulis.profilAnggota', 'rayon', 'reviewer'])
            ->where('slug', $slug)
            ->firstOrFail();

        $user = auth()->user();
        $bolehLihatDraft = $user && (
            (int) $user->id === (int) $publikasi->penulis_id
            || $publikasi->dapatDireviewOleh($user)
        );

        if ($publikasi->status_publikasi !== 'Terbit' && ! $bolehLihatDraft) {
            abort(404);
        }

        $terkait = Publikasi::with(['penulis', 'rayon'])
            ->where('status_publikasi', 'Terbit')
            ->where('id', '!=', $publikasi->id)
            ->latest()
            ->take(3)
            ->get();

        return view('publikasi.baca', compact('publikasi', 'terkait'));
    }

    /**
     * Daftar publikasi di dashboard sesuai role & cakupan Rayon.
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        $query = Publikasi::with(['penulis', 'rayon', 'reviewer']);

        if ($user->hasRole('admin_rayon')) {
            $rayonId = $user->profilAnggota?->rayon_id;
            $query->where(function ($q) use ($rayonId, $user) {
                if ($rayonId) {
                    $q->where('rayon_id', $rayonId);
                }
                $q->orWhere('penulis_id', $user->id);
            });
        } elseif (! $user->hasAnyRole(['superadmin', 'admin_komisariat'])) {
            $query->where('penulis_id', $user->id);
        }

        if ($request->filled('status')) {
            $query->where('status_publikasi', $request->string('status')->toString());
        }

        if ($request->filled('kategori')) {
            $query->where('kategori', $request->string('kategori')->toString());
        }

        if ($request->filled('rayon_id')) {
            $rayonFilter = $request->string('rayon_id')->toString();
            if ($rayonFilter === 'komisariat') {
                $query->whereNull('rayon_id');
            } else {
                $query->where('rayon_id', $rayonFilter);
            }
        }

        if ($request->filled('cari')) {
            $cari = trim($request->string('cari')->toString());
            $query->where(function ($q) use ($cari) {
                $q->where('judul', 'like', "%{$cari}%")
                    ->orWhereHas('penulis', fn ($u) => $u->where('name', 'like', "%{$cari}%"));
            });
        }

        $statistik = [
            'total' => (clone $query)->count(),
            'terbit' => (clone $query)->where('status_publikasi', 'Terbit')->count(),
            'menunggu' => (clone $query)->where('status_publikasi', 'Menunggu Review')->count(),
            'ditolak' => (clone $query)->where('status_publikasi', 'Ditolak')->count(),
        ];

        $publikasiList = $query->latest()->paginate(12)->withQueryString();
        $daftarRayon = Rayon::orderBy('nama_rayon')->get();

        return view('publikasi.index', compact('publikasiList', 'daftarRayon', 'statistik'));
    }

    /**
     * Form kirim karya tulis / berita / artikel baru.
     */
    public function create()
    {
        $user = auth()->user();
        $daftarRayon = Rayon::orderBy('nama_rayon')->get();
        $rayonBawaan = $user->profilAnggota?->rayon_id;

        return view('publikasi.create', compact('daftarRayon', 'rayonBawaan'));
    }

    /**
     * Simpan kiriman karya tulis baru.
     */
    public function store(Request $request)
    {
        $user = auth()->user();

        $validated = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'kategori' => ['required', Rule::in(Publikasi::KATEGORI_LIST)],
            'rayon_id' => ['nullable', 'exists:rayon,id'],
            'gambar_sampul' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'isi_konten' => ['required', 'string', 'min:30'],
            'status_publikasi' => ['nullable', Rule::in(['Menunggu Review', 'Terbit'])],
        ], [
            'judul.required' => 'Judul tulisan wajib diisi.',
            'kategori.required' => 'Kategori publikasi wajib dipilih.',
            'isi_konten.required' => 'Isi tulisan / konten wajib diisi.',
            'isi_konten.min' => 'Isi tulisan minimal 30 karakter.',
            'gambar_sampul.image' => 'Gambar sampul harus berupa file gambar.',
            'gambar_sampul.max' => 'Ukuran gambar sampul maksimal 2 MB.',
        ]);

        $pathSampul = null;
        if ($request->hasFile('gambar_sampul')) {
            $pathSampul = $request->file('gambar_sampul')->store('publikasi', 'public');
        }

        $rayonId = $validated['rayon_id'] ?? $user->profilAnggota?->rayon_id;

        $bolehTerbitLangsung = $user->hasAnyRole(['superadmin', 'admin_komisariat'])
            && ($validated['status_publikasi'] ?? null) === 'Terbit';

        $statusAwal = $bolehTerbitLangsung ? 'Terbit' : 'Menunggu Review';

        Publikasi::create([
            'penulis_id' => $user->id,
            'rayon_id' => $rayonId,
            'judul' => $validated['judul'],
            'slug' => $this->generateUniqueSlug($validated['judul']),
            'kategori' => $validated['kategori'],
            'gambar_sampul' => $pathSampul,
            'isi_konten' => $validated['isi_konten'],
            'status_publikasi' => $statusAwal,
            'reviewer_id' => $statusAwal === 'Terbit' ? $user->id : null,
        ]);

        $pesan = $statusAwal === 'Terbit'
            ? 'Publikasi berhasil diterbitkan ke halaman utama.'
            : 'Karya publikasi berhasil dikirim dan masuk ke antrean review pengurus.';

        return redirect()->route('publikasi.index')->with('sukses', $pesan);
    }

    /**
     * Halaman review & moderasi naskah oleh pengurus.
     */
    public function review(Publikasi $publikasi)
    {
        $user = auth()->user();

        if (! $publikasi->dapatDireviewOleh($user)) {
            abort(403, 'Anda tidak berwenang me-review publikasi ini.');
        }

        $publikasi->load(['penulis.profilAnggota', 'rayon', 'reviewer']);

        return view('publikasi.review', compact('publikasi'));
    }

    /**
     * Simpan hasil review pengurus.
     */
    public function simpanReview(Request $request, Publikasi $publikasi)
    {
        $user = auth()->user();

        if (! $publikasi->dapatDireviewOleh($user)) {
            abort(403, 'Anda tidak berwenang me-review publikasi ini.');
        }

        $validated = $request->validate([
            'status_publikasi' => ['required', Rule::in(Publikasi::STATUS_LIST)],
            'catatan_reviewer' => ['nullable', 'string', 'max:1000'],
        ], [
            'status_publikasi.required' => 'Status publikasi wajib dipilih.',
        ]);

        if ($validated['status_publikasi'] === 'Ditolak' && blank($validated['catatan_reviewer'] ?? null)) {
            return back()
                ->withInput()
                ->withErrors(['catatan_reviewer' => 'Sertakan catatan alasan apabila naskah ditolak / perlu revisi.']);
        }

        $publikasi->update([
            'status_publikasi' => $validated['status_publikasi'],
            'catatan_reviewer' => $validated['catatan_reviewer'] ?? null,
            'reviewer_id' => $user->id,
        ]);

        return redirect()->route('publikasi.index')
            ->with('sukses', 'Hasil review publikasi berhasil disimpan.');
    }
}
