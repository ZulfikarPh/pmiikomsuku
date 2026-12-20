@php
    use App\Models\KegiatanKaderisasi;
    use App\Models\ProfilAnggota;
    use App\Models\ProfilKomisariat;
    use App\Models\Publikasi;
    use App\Models\Rayon;
    use Illuminate\Support\Facades\Route;
    use Illuminate\Support\Facades\Storage;
    use Illuminate\Support\Str;

    $komisariat = $komisariat ?? ProfilKomisariat::utama();
    $daftarRayon = $daftarRayon ?? Rayon::where('is_aktif', true)->orderBy('id')->get();
    $artikelTerbaru = $artikelTerbaru ?? Publikasi::with(['penulis', 'rayon'])
        ->where('status_publikasi', 'Terbit')
        ->latest()
        ->take(6)
        ->get();

    $agendaTerdekat = $agendaTerdekat ?? (class_exists(KegiatanKaderisasi::class)
        ? KegiatanKaderisasi::orderByDesc('tanggal_mulai')->take(3)->get()
        : collect());

    $jumlahRayon = (int) ($jumlahRayon ?? $daftarRayon->count());
    $jumlahKader = (int) ($jumlahKader ?? ProfilAnggota::count());
    $jumlahAgenda = (int) ($jumlahAgenda ?? KegiatanKaderisasi::count());
    $jumlahKarya = (int) ($jumlahKarya ?? Publikasi::where('status_publikasi', 'Terbit')->count());

    $logoKomisariatPath = $komisariat?->logo;
    $hasLogoKomisariat = filled($logoKomisariatPath) && Storage::disk('public')->exists($logoKomisariatPath);
    $logoKomisariatUrl = $hasLogoKomisariat ? Storage::disk('public')->url($logoKomisariatPath) : null;

    $namaKomisariat = $komisariat?->nama_komisariat ?? 'PMII Komisariat Sunan Kudus';

    $daftarUrl = Route::has('register') ? route('register') : (Route::has('login') ? route('login') : '#kontak');
    $masukUrl = Route::has('login') ? route('login') : '#kontak';

    $profilHref = Route::has('profil.index') ? route('profil.index') : '#profil';
    $beritaHref = Route::has('berita.index') ? route('berita.index') : (Route::has('publikasi.index') ? route('publikasi.index') : '#berita');
    $kegiatanHref = Route::has('kegiatan.index') ? route('kegiatan.index') : '#kegiatan';
    $kaderisasiHref = Route::has('kaderisasi.formal') ? route('kaderisasi.formal') : (Route::has('kaderisasi.index') ? route('kaderisasi.index') : '#kaderisasi');
    $alumniHref = Route::has('alumni.index') ? route('alumni.index') : '#alumni';
    $galeriHref = Route::has('galeri.index') ? route('galeri.index') : '#galeri';

    $bacaBeritaUrl = function ($post) use ($beritaHref) {
        if (Route::has('berita.baca')) {
            return route('berita.baca', $post->slug);
        }
        if (Route::has('publikasi.baca')) {
            return route('publikasi.baca', $post->slug);
        }
        return $beritaHref;
    };

    // Kumpulkan foto dokumentasi khusus untuk kartu Galeri di Hero
    $galeriSlides = collect();

    foreach ($artikelTerbaru as $post) {
        $fotoPost = filled($post->gambar_sampul) && Storage::disk('public')->exists($post->gambar_sampul)
            ? Storage::disk('public')->url($post->gambar_sampul)
            : null;

        if ($fotoPost) {
            $galeriSlides->push([
                'label' => 'Galeri • ' . ($post->kategori ?? 'Dokumentasi'),
                'judul' => $post->judul,
                'keterangan' => ($post->rayon?->nama_rayon ?? $namaKomisariat) . ($post->created_at ? ' • ' . $post->created_at->translatedFormat('d M Y') : ''),
                'gambar' => $fotoPost,
            ]);
        }

        if ($galeriSlides->count() >= 4) {
            break;
        }
    }

    if ($galeriSlides->count() < 4) {
        foreach ($agendaTerdekat as $agenda) {
            $fotoAgenda = filled($agenda->gambar_sampul ?? $agenda->poster ?? $agenda->banner ?? null)
                ? ($agenda->gambar_sampul ?? $agenda->poster ?? $agenda->banner)
                : null;

            if ($fotoAgenda && Storage::disk('public')->exists($fotoAgenda)) {
                $galeriSlides->push([
                    'label' => 'Galeri • Agenda',
                    'judul' => $agenda->nama_kegiatan ?? 'Dokumentasi Kegiatan',
                    'keterangan' => ($agenda->rayon?->nama_rayon ?? $namaKomisariat) . ($agenda->tanggal_mulai ? ' • ' . $agenda->tanggal_mulai->translatedFormat('d M Y') : ''),
                    'gambar' => Storage::disk('public')->url($fotoAgenda),
                ]);
            }

            if ($galeriSlides->count() >= 4) {
                break;
            }
        }
    }

    if ($galeriSlides->isEmpty()) {
        $galeriSlides->push([
            'label' => 'Galeri Dokumentasi',
            'judul' => 'Arsip Foto Kaderisasi & Kegiatan',
            'keterangan' => $namaKomisariat . ' • Dokumentasi Kegiatan Pergerakan',
            'gambar' => null,
        ]);
    }
@endphp

<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beranda — Pergerakan Mahasiswa Islam Indonesia ({{ $namaKomisariat }})</title>

    @if ($logoKomisariatUrl)
        <link rel="icon" href="{{ $logoKomisariatUrl }}">
        <link rel="shortcut icon" href="{{ $logoKomisariatUrl }}">
        <link rel="apple-touch-icon" href="{{ $logoKomisariatUrl }}">
    @endif

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Anti-flicker tema gelap/terang -->
    <script>
        (function () {
            var stored = localStorage.getItem('theme');
            var prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            if (stored === 'dark' || (!stored && prefersDark)) {
                document.documentElement.classList.add('dark');
            }
        })();

        function toggleTheme() {
            var isDark = document.documentElement.classList.toggle('dark');
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
        }
    </script>

    <style>
        body { font-family: 'Inter', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', sans-serif; }
        [x-cloak] { display: none !important; }

        [data-reveal] {
            opacity: 0;
            transform: translateY(26px) scale(0.985);
            transition:
                opacity 0.7s cubic-bezier(0.16, 1, 0.3, 1),
                transform 0.7s cubic-bezier(0.16, 1, 0.3, 1);
            transition-delay: var(--reveal-delay, 0ms);
            will-change: opacity, transform;
        }

        [data-reveal="left"] {
            transform: translateX(-26px);
        }

        [data-reveal="right"] {
            transform: translateX(26px);
        }

        [data-reveal].is-revealed {
            opacity: 1;
            transform: translate3d(0, 0, 0) scale(1);
        }

        @keyframes floatSlow {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-6px); }
        }

        .animate-float-slow {
            animation: floatSlow 4.5s ease-in-out infinite;
        }

        @media (prefers-reduced-motion: reduce) {
            [data-reveal] {
                opacity: 1 !important;
                transform: none !important;
                transition: none !important;
            }
            .animate-float-slow {
                animation: none !important;
            }
        }
    </style>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#f8fafc] text-slate-900 antialiased selection:bg-amber-200 selection:text-blue-950 dark:bg-[#040818] dark:text-slate-200 transition-colors">

    <!-- Navbar Terpisah -->
    <x-navbar-publik
        :nama-komisariat="$namaKomisariat"
        :logo-komisariat-url="$logoKomisariatUrl"
        :masuk-url="$masukUrl"
        :daftar-url="$daftarUrl"
    />

    <!-- 1. Hero Beranda Pergerakan & Galeri -->
    <section class="relative isolate overflow-hidden border-b border-slate-200/80 bg-gradient-to-b from-white via-[#f8fafc] to-[#f1f5f9] dark:border-white/10 dark:from-[#060c24] dark:via-[#050816] dark:to-[#040818]">
        <div class="pointer-events-none absolute inset-0 -z-10 overflow-hidden" aria-hidden="true">
            <div class="absolute -top-24 -left-24 h-80 w-80 rounded-full bg-blue-600/10 blur-3xl dark:bg-blue-500/15"></div>
            <div class="absolute top-12 right-1/4 h-72 w-72 rounded-full bg-amber-400/10 blur-3xl dark:bg-amber-400/10"></div>
        </div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 lg:py-20">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
                <!-- Kiri: Fokus Gerakan & Kaderisasi -->
                <div class="lg:col-span-6 space-y-5" data-reveal="left">
                    <div class="inline-flex items-center gap-2 rounded-full bg-blue-50/90 border border-blue-200/70 px-3.5 py-1 text-xs font-semibold text-blue-900 dark:bg-blue-500/15 dark:border-blue-400/20 dark:text-amber-300">
                        <span class="h-1.5 w-1.5 rounded-full bg-amber-400"></span>
                        <span>Dzikir &bull; Fikir &bull; Amal Shaleh</span>
                    </div>

                    <h1 class="text-3xl sm:text-5xl lg:text-[3.1rem] font-extrabold tracking-tight leading-[1.12] text-slate-900 dark:text-white">
                        Rumah Kaderisasi untuk
                        <span class="mt-1 block text-2xl sm:text-4xl lg:text-[2.35rem] font-extrabold text-blue-700 dark:text-blue-400">
                            Mahasiswa Islam Indonesia
                        </span>
                    </h1>

                    <p class="text-sm sm:text-base lg:text-[17px] text-slate-600 dark:text-slate-400 leading-relaxed max-w-xl">
                        Menghubungkan pengurus, rayon, kader, dan jejaring alumni: kaderisasi formal berjenjang, kalender kegiatan, warta pergerakan, jejaring IKA, serta galeri dokumentasi dalam satu portal.
                    </p>

                    <div class="flex flex-wrap items-center gap-3 pt-2">
                        <a href="{{ $daftarUrl }}" class="inline-flex items-center gap-2 bg-blue-700 text-white text-sm sm:text-base font-semibold px-5 py-2.5 rounded-xl hover:bg-blue-800 transition shadow-2xs">
                            <span>Daftar MAPABA</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                        <a href="{{ $kaderisasiHref }}" class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm sm:text-base font-semibold text-slate-700 hover:bg-slate-50 dark:border-white/15 dark:bg-white/5 dark:text-slate-200 dark:hover:bg-white/10 transition">
                            <span>Kaderisasi Formal</span>
                        </a>
                    </div>
                </div>

                <!-- Kanan: Kartu Biru Khusus Galeri -->
                <div class="lg:col-span-6" data-reveal="right" style="--reveal-delay: 120ms;">
                    @php $totalGaleri = $galeriSlides->count(); @endphp
                    <div id="hero-parallax-card"
                         x-data="{
                             active: 0,
                             total: {{ $totalGaleri }},
                             timer: null,
                             next() { this.active = (this.active + 1) % this.total; },
                             prev() { this.active = (this.active - 1 + this.total) % this.total; },
                             start() {
                                 this.stop();
                                 if (this.total > 1) {
                                     this.timer = setInterval(() => this.next(), 4800);
                                 }
                             },
                             stop() {
                                 if (this.timer) { clearInterval(this.timer); this.timer = null; }
                             }
                         }"
                         x-init="start()"
                         @mouseenter="stop()"
                         @mouseleave="start()"
                         class="relative rounded-3xl overflow-hidden bg-gradient-to-br from-blue-800 via-blue-900 to-indigo-950 text-white shadow-lg border border-blue-700/40 dark:border-white/10 transition-transform duration-150 ease-out">

                        <div class="relative aspect-[16/10] w-full overflow-hidden">
                            @foreach ($galeriSlides as $index => $item)
                                <div x-show="active === {{ $index }}"
                                     x-transition:enter="transition ease-out duration-500"
                                     x-transition:enter-start="opacity-0 scale-105"
                                     x-transition:enter-end="opacity-100 scale-100"
                                     x-transition:leave="transition ease-in duration-300"
                                     x-transition:leave-start="opacity-100"
                                     x-transition:leave-end="opacity-0"
                                     class="absolute inset-0 flex flex-col justify-between p-5 sm:p-7">

                                    @if ($item['gambar'])
                                        <img src="{{ $item['gambar'] }}"
                                             alt="{{ $item['judul'] }}"
                                             class="absolute inset-0 -z-10 h-full w-full object-cover">
                                        <div class="absolute inset-0 -z-10 bg-gradient-to-t from-blue-950/95 via-blue-950/50 to-blue-950/25"></div>
                                    @else
                                        <div class="flex-1 flex flex-col items-center justify-center text-center space-y-3">
                                            @if ($logoKomisariatUrl)
                                                <div class="h-20 w-20 rounded-full bg-white p-2 shadow ring-4 ring-white/15 flex items-center justify-center animate-float-slow">
                                                    <img src="{{ $logoKomisariatUrl }}" alt="Logo {{ $namaKomisariat }}" class="h-full w-full object-contain">
                                                </div>
                                            @else
                                                <div class="h-20 w-20 rounded-full bg-white/15 border border-white/25 text-amber-300 font-extrabold text-lg flex items-center justify-center shadow animate-float-slow">
                                                    GALERI
                                                </div>
                                            @endif
                                            <p class="text-[11px] uppercase tracking-widest text-amber-300/90 font-semibold">Dokumentasi Kegiatan</p>
                                        </div>
                                    @endif

                                    <div class="flex items-center justify-between gap-2">
                                        <span class="inline-flex items-center rounded-full bg-white/15 backdrop-blur-xs border border-white/15 px-3 py-1 text-[11px] font-semibold text-amber-300">
                                            {{ $item['label'] }}
                                        </span>

                                        @if ($totalGaleri > 1)
                                            <div class="flex items-center gap-1.5">
                                                <button type="button"
                                                        @click="prev()"
                                                        aria-label="Foto galeri sebelumnya"
                                                        class="h-8 w-8 rounded-full bg-slate-950/50 hover:bg-slate-950/75 border border-white/15 text-white flex items-center justify-center text-sm transition cursor-pointer">
                                                    &lsaquo;
                                                </button>
                                                <button type="button"
                                                        @click="next()"
                                                        aria-label="Foto galeri berikutnya"
                                                        class="h-8 w-8 rounded-full bg-slate-950/50 hover:bg-slate-950/75 border border-white/15 text-white flex items-center justify-center text-sm transition cursor-pointer">
                                                    &rsaquo;
                                                </button>
                                            </div>
                                        @endif
                                    </div>

                                    <div class="mt-auto rounded-2xl bg-slate-950/60 backdrop-blur-sm border border-white/15 p-4 flex items-end justify-between gap-4">
                                        <div class="min-w-0 space-y-1">
                                            <p class="text-[11px] text-blue-200 truncate">
                                                {{ $item['keterangan'] }}
                                            </p>
                                            <h2 class="text-base sm:text-lg font-bold text-white leading-snug line-clamp-2">
                                                {{ $item['judul'] }}
                                            </h2>
                                        </div>
                                        <a href="{{ $galeriHref }}"
                                           class="shrink-0 rounded-lg border border-white/25 bg-white/10 px-3.5 py-2 text-xs font-semibold text-white hover:bg-white/20 transition">
                                            Lihat Galeri &rarr;
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        @if ($totalGaleri > 1)
                            <div class="px-5 py-3 bg-blue-950/85 border-t border-white/10 flex items-center justify-center gap-2">
                                @for ($s = 0; $s < $totalGaleri; $s++)
                                    <button type="button"
                                            @click="active = {{ $s }}"
                                            aria-label="Pindah ke foto {{ $s + 1 }}"
                                            :class="active === {{ $s }} ? 'w-6 bg-amber-300' : 'w-2 bg-white/35 hover:bg-white/60'"
                                            class="h-2 rounded-full transition-all duration-300 cursor-pointer"></button>
                                @endfor
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 2. Ringkasan Ekosistem & Angka Pergerakan -->
    <section class="py-12 lg:py-14 border-b border-slate-200/80 bg-white dark:border-white/10 dark:bg-white/[0.02]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6" data-reveal>
                <div class="rounded-2xl bg-[#f8fafc] dark:bg-white/5 border border-slate-200/80 dark:border-white/10 p-5">
                    <div class="text-2xl sm:text-3xl font-extrabold text-blue-700 dark:text-blue-400" data-count="{{ $jumlahRayon }}">0</div>
                    <div class="text-xs sm:text-sm font-medium text-slate-600 dark:text-slate-400 mt-1">Rayon Aktif Bergerak</div>
                </div>
                <div class="rounded-2xl bg-[#f8fafc] dark:bg-white/5 border border-slate-200/80 dark:border-white/10 p-5">
                    <div class="text-2xl sm:text-3xl font-extrabold text-blue-700 dark:text-blue-400" data-count="{{ $jumlahKader }}">0</div>
                    <div class="text-xs sm:text-sm font-medium text-slate-600 dark:text-slate-400 mt-1">Kader &amp; Anggota Terdata</div>
                </div>
                <div class="rounded-2xl bg-[#f8fafc] dark:bg-white/5 border border-slate-200/80 dark:border-white/10 p-5">
                    <div class="text-2xl sm:text-3xl font-extrabold text-amber-600 dark:text-amber-300" data-count="{{ $jumlahAgenda }}">0</div>
                    <div class="text-xs sm:text-sm font-medium text-slate-600 dark:text-slate-400 mt-1">Agenda &amp; Kaderisasi</div>
                </div>
                <div class="rounded-2xl bg-[#f8fafc] dark:bg-white/5 border border-slate-200/80 dark:border-white/10 p-5">
                    <div class="text-2xl sm:text-3xl font-extrabold text-emerald-700 dark:text-emerald-400" data-count="{{ $jumlahKarya }}">0</div>
                    <div class="text-xs sm:text-sm font-medium text-slate-600 dark:text-slate-400 mt-1">Berita &amp; Kajian Terbit</div>
                </div>
            </div>
        </div>
    </section>

    <!-- 3. Pintu Masuk Modul Utama -->
    <section id="kaderisasi" class="py-16 lg:py-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4" data-reveal>
                <div class="space-y-1.5 max-w-2xl">
                    <span class="text-xs font-bold uppercase tracking-widest text-blue-700 dark:text-blue-400">Ekosistem Portal</span>
                    <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-900 dark:text-white tracking-tight">
                        Gerak Kaderisasi, Agenda &amp; Jejaring
                    </h2>
                    <p class="text-sm sm:text-base text-slate-600 dark:text-slate-400">
                        Setiap kanal terpisah agar mudah diakses: kaderisasi formal berjenjang, kalender kegiatan, jejaring alumni (IKA), dan galeri.
                    </p>
                </div>
                <a href="{{ $profilHref }}" class="text-sm font-semibold text-blue-700 dark:text-amber-300 hover:underline shrink-0">
                    Profil &amp; Pengurus &rarr;
                </a>
            </div>

            @php
                $kanalUtama = [
                    [
                        'kode' => 'KF',
                        'judul' => 'Kaderisasi Formal',
                        'deskripsi' => 'Jenjang pembinaan resmi MAPABA, PKD, dan PKL beserta alur pendaftaran dan syarat peserta.',
                        'url' => $kaderisasiHref,
                        'cta' => 'Buka Kaderisasi',
                    ],
                    [
                        'kode' => 'KG',
                        'judul' => 'Kalender Kegiatan',
                        'deskripsi' => 'Pantau jadwal pelatihan, kajian, dan kegiatan pergerakan lengkap dengan rincian waktunya.',
                        'url' => $kegiatanHref,
                        'cta' => 'Lihat Kalender',
                    ],
                    [
                        'kode' => 'IKA',
                        'judul' => 'Jejaring Alumni (IKA)',
                        'deskripsi' => 'Direktori alumni lintas angkatan dan profesi untuk kolaborasi, jejaring, dan mentoring kader.',
                        'url' => $alumniHref,
                        'cta' => 'Jelajahi Alumni',
                    ],
                    [
                        'kode' => 'GL',
                        'judul' => 'Galeri Dokumentasi',
                        'deskripsi' => 'Arsip visual momen kaderisasi, aksi, diskusi, dan kegiatan pergerakan.',
                        'url' => $galeriHref,
                        'cta' => 'Buka Galeri',
                    ],
                ];
            @endphp

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                @foreach ($kanalUtama as $idx => $kanal)
                    <div data-reveal style="--reveal-delay: {{ $idx * 90 }}ms;" class="rounded-2xl bg-white dark:bg-white/[0.03] border border-slate-200/90 dark:border-white/10 p-6 flex flex-col justify-between gap-5 hover:border-blue-500/70 hover:-translate-y-1 transition-all duration-300">
                        <div class="space-y-3">
                            <div class="h-10 w-10 rounded-xl bg-blue-50 dark:bg-blue-500/15 text-blue-700 dark:text-amber-300 border border-blue-200/70 dark:border-blue-400/20 font-extrabold text-xs flex items-center justify-center">
                                {{ $kanal['kode'] }}
                            </div>
                            <h3 class="text-lg font-bold text-slate-900 dark:text-white">{{ $kanal['judul'] }}</h3>
                            <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-400 leading-relaxed">{{ $kanal['deskripsi'] }}</p>
                        </div>
                        <a href="{{ $kanal['url'] }}" class="text-xs font-semibold text-blue-700 dark:text-amber-300 hover:underline inline-flex items-center gap-1">
                            <span>{{ $kanal['cta'] }}</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- 4. Cuplikan Berita & Agenda Terdekat -->
    <section id="berita" class="border-y border-slate-200/80 bg-white py-16 lg:py-20 dark:border-white/10 dark:bg-white/[0.02]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-14">
            <div class="space-y-8">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4" data-reveal>
                    <div class="space-y-1.5">
                        <span class="text-xs font-bold uppercase tracking-widest text-blue-700 dark:text-blue-400">Warta Pergerakan</span>
                        <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-900 dark:text-white tracking-tight">
                            Berita &amp; Artikel Terbaru
                        </h2>
                    </div>
                    <a href="{{ $beritaHref }}" class="text-sm font-semibold text-blue-700 dark:text-amber-300 hover:underline shrink-0">
                        Semua Berita &rarr;
                    </a>
                </div>

                @if ($artikelTerbaru->isNotEmpty())
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        @foreach ($artikelTerbaru->take(3) as $idx => $post)
                            @php
                                $sampulPost = filled($post->gambar_sampul) && Storage::disk('public')->exists($post->gambar_sampul)
                                    ? Storage::disk('public')->url($post->gambar_sampul)
                                    : null;
                                $linkPost = $bacaBeritaUrl($post);
                            @endphp
                            <article data-reveal style="--reveal-delay: {{ $idx * 90 }}ms;" class="rounded-2xl bg-[#f8fafc] dark:bg-white/5 border border-slate-200/90 dark:border-white/10 overflow-hidden hover:border-blue-500/50 hover:-translate-y-1 transition-all duration-300 flex flex-col justify-between">
                                <div>
                                    @if ($sampulPost)
                                        <a href="{{ $linkPost }}" class="block aspect-video bg-slate-100 dark:bg-white/10 overflow-hidden">
                                            <img src="{{ $sampulPost }}" alt="{{ $post->judul }}" class="w-full h-full object-cover hover:scale-105 transition duration-300">
                                        </a>
                                    @else
                                        <div class="aspect-video bg-gradient-to-br from-blue-800 via-blue-700 to-indigo-950 flex items-center justify-center p-6 text-center">
                                            <span class="text-xs font-semibold uppercase tracking-widest text-amber-300">
                                                {{ $post->kategori ?? 'Warta Pergerakan' }}
                                            </span>
                                        </div>
                                    @endif

                                    <div class="p-5 space-y-2.5">
                                        <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                                            <span class="font-semibold text-blue-700 dark:text-blue-400">{{ $post->kategori ?? 'Berita' }}</span>
                                            <span>&bull;</span>
                                            <span>{{ $post->created_at?->translatedFormat('d M Y') }}</span>
                                        </div>
                                        <h3 class="text-lg font-bold text-slate-900 dark:text-white leading-snug line-clamp-2">
                                            <a href="{{ $linkPost }}" class="hover:text-blue-700 dark:hover:text-blue-300 transition">
                                                {{ $post->judul }}
                                            </a>
                                        </h3>
                                        <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-400 line-clamp-3 leading-relaxed">
                                            {{ $post->ringkasan ?? Str::limit(strip_tags((string) ($post->konten ?? $post->isi ?? $post->isi_konten ?? '')), 140) }}
                                        </p>
                                    </div>
                                </div>

                                <div class="px-5 py-3.5 border-t border-slate-200/70 dark:border-white/10 flex items-center justify-between text-xs">
                                    <span class="font-medium text-slate-700 dark:text-slate-300">{{ $post->penulis?->name ?? 'Redaksi' }}</span>
                                    <a href="{{ $linkPost }}" class="font-semibold text-blue-700 dark:text-amber-300 hover:underline">
                                        Baca &rarr;
                                    </a>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @else
                    <div class="rounded-2xl bg-[#f8fafc] dark:bg-white/5 border border-slate-200/90 dark:border-white/10 p-8 text-center text-sm text-slate-500 dark:text-slate-400">
                        Belum ada berita atau artikel terbit saat ini.
                    </div>
                @endif
            </div>

            <!-- Agenda Terdekat -->
            <div id="kegiatan" class="space-y-5 pt-4 border-t border-slate-200/80 dark:border-white/10" data-reveal>
                <div class="flex items-center justify-between gap-4">
                    <h3 class="text-xl font-extrabold text-slate-900 dark:text-white">Agenda Kegiatan Terdekat</h3>
                    <a href="{{ $kegiatanHref }}" class="text-xs font-semibold text-blue-700 dark:text-amber-300 hover:underline">
                        Buka Kalender Kegiatan &rarr;
                    </a>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    @forelse ($agendaTerdekat as $agenda)
                        <a href="{{ $kegiatanHref }}" class="rounded-2xl bg-[#f8fafc] dark:bg-white/5 border border-slate-200/90 dark:border-white/10 p-4 hover:border-blue-500/60 hover:-translate-y-0.5 transition flex items-center gap-4">
                            <div class="h-12 w-12 rounded-xl bg-blue-50 dark:bg-blue-500/15 text-blue-800 dark:text-amber-300 font-extrabold text-xs flex flex-col items-center justify-center shrink-0 leading-tight">
                                <span>{{ $agenda->tanggal_mulai?->format('d') ?? '--' }}</span>
                                <span class="text-[10px] uppercase">{{ $agenda->tanggal_mulai?->translatedFormat('M') ?? 'BLN' }}</span>
                            </div>
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-slate-900 dark:text-white truncate">
                                    {{ $agenda->nama_kegiatan ?? 'Agenda Kegiatan' }}
                                </p>
                                <p class="text-xs text-slate-500 dark:text-slate-400 truncate mt-0.5">
                                    {{ $agenda->jenjang ?? 'Kegiatan' }} &bull; {{ $agenda->rayon?->nama_rayon ?? $namaKomisariat }}
                                </p>
                            </div>
                        </a>
                    @empty
                        <div class="md:col-span-3 rounded-2xl bg-[#f8fafc] dark:bg-white/5 border border-slate-200/90 dark:border-white/10 p-5 text-xs sm:text-sm text-slate-500 dark:text-slate-400 flex flex-wrap items-center justify-between gap-3">
                            <span>Jadwal kegiatan dan forum pergerakan dapat dipantau pada kalender kegiatan.</span>
                            <a href="{{ $kegiatanHref }}" class="font-semibold text-blue-700 dark:text-amber-300 hover:underline">
                                Lihat Kalender &rarr;
                            </a>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </section>

    <!-- 5. Section Rayon (Ditampilkan Kembali di Beranda) -->
    <section id="rayon" class="py-14 lg:py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
            <div class="max-w-2xl mx-auto text-center space-y-2" data-reveal>
                <span class="text-xs font-bold uppercase tracking-widest text-blue-700 dark:text-blue-400">Jaringan Rayon</span>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight">
                    Profil Tiap Rayon
                </h2>
                <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-400">
                    Pilih rayon untuk membuka halaman profil, kegiatan, dan tulisan kader masing-masing rayon.
                </p>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3.5" data-reveal style="--reveal-delay: 80ms;">
                @forelse ($daftarRayon as $rayon)
                    @php
                        $logoRayonPath = $rayon->logo ?? $rayon->logo_rayon ?? null;
                        $hasLogoRayon = filled($logoRayonPath) && Storage::disk('public')->exists($logoRayonPath);
                        $logoRayonUrl = $hasLogoRayon ? Storage::disk('public')->url($logoRayonPath) : null;
                        $namaPendekRayon = preg_replace('/^Rayon\s+/i', '', (string) $rayon->nama_rayon);
                        $inisialRayon = collect(preg_split('/\s+/', trim((string) $namaPendekRayon)))
                            ->filter()
                            ->take(2)
                            ->map(fn ($kata) => mb_strtoupper(mb_substr($kata, 0, 1)))
                            ->implode('');
                        $rayonHref = Route::has('rayon.show') ? route('rayon.show', $rayon->slug) : '#rayon';
                    @endphp
                    <a href="{{ $rayonHref }}"
                       title="{{ $rayon->nama_rayon }}"
                       class="group bg-white dark:bg-white/5 rounded-xl border border-slate-200/90 dark:border-white/10 px-3 py-3.5 text-center hover:border-blue-500/70 hover:-translate-y-0.5 dark:hover:border-blue-400/60 hover:bg-blue-50/40 dark:hover:bg-white/[0.08] transition-all duration-200 flex flex-col items-center justify-center gap-2">
                        @if ($logoRayonUrl)
                            <img src="{{ $logoRayonUrl }}"
                                 alt="Logo {{ $rayon->nama_rayon }}"
                                 class="h-11 w-11 rounded-full object-contain bg-slate-50 dark:bg-white/10 p-1 border border-slate-200/80 dark:border-white/10 group-hover:scale-105 transition shrink-0">
                        @else
                            <div class="h-11 w-11 rounded-full bg-blue-700/10 text-blue-800 dark:bg-blue-500/20 dark:text-blue-200 border border-blue-200/70 dark:border-blue-400/30 font-extrabold text-xs flex items-center justify-center group-hover:scale-105 transition shrink-0">
                                {{ $inisialRayon ?: 'RY' }}
                            </div>
                        @endif

                        <span class="text-xs font-bold text-slate-800 dark:text-slate-200 group-hover:text-blue-700 dark:group-hover:text-blue-300 leading-snug line-clamp-2">
                            {{ $rayon->nama_rayon }}
                        </span>
                    </a>
                @empty
                    <div class="col-span-full p-6 text-center text-xs text-slate-500 bg-white rounded-xl border border-slate-200/90 dark:bg-white/5 dark:border-white/10 dark:text-slate-400">
                        Data Rayon belum ditambahkan.
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    <!-- 6. CTA Kalem & Proporsional -->
    <section class="pb-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="rounded-3xl bg-gradient-to-r from-blue-900 via-blue-800 to-indigo-950 px-6 py-10 sm:px-10 text-white flex flex-col lg:flex-row lg:items-center justify-between gap-6 shadow-md border border-blue-700/40 dark:border-white/10" data-reveal>
                <div class="space-y-1.5 max-w-2xl">
                    <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight">Siap Bergabung &amp; Berproses?</h2>
                    <p class="text-sm sm:text-base text-blue-100/90">
                        Daftarkan diri untuk mengikuti kaderisasi formal atau masuk ke portal kader dan jejaring organisasi.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3 shrink-0">
                    @auth
                        <a href="{{ route('dashboard') }}" class="rounded-xl bg-white px-5 py-2.5 text-sm font-semibold text-blue-950 hover:bg-blue-50 transition">
                            Buka Dashboard &rarr;
                        </a>
                    @else
                        <a href="{{ $daftarUrl }}" class="rounded-xl bg-white px-5 py-2.5 text-sm font-semibold text-blue-950 hover:bg-blue-50 transition">
                            Daftar MAPABA &rarr;
                        </a>
                        <a href="{{ $masukUrl }}" class="rounded-xl border border-white/25 bg-white/10 px-5 py-2.5 text-sm font-semibold text-white hover:bg-white/15 transition">
                            Masuk
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </section>

    <!-- Footer Ringkas -->
    <footer id="kontak" class="bg-slate-950 text-slate-300 border-t border-white/10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 grid grid-cols-1 md:grid-cols-12 gap-8 text-sm">
            <div class="md:col-span-6 space-y-2.5">
                <div class="flex items-center gap-2.5">
                    @if ($logoKomisariatUrl)
                        <img src="{{ $logoKomisariatUrl }}" alt="Logo {{ $namaKomisariat }}" class="h-8 w-8 rounded-lg object-contain bg-white p-1 shrink-0">
                    @endif
                    <span class="text-base font-extrabold text-white">{{ $namaKomisariat }}</span>
                </div>
                <p class="text-xs sm:text-sm text-slate-400 max-w-md leading-relaxed">
                    Portal pergerakan mahasiswa Islam: kaderisasi formal, kalender kegiatan, publikasi berita, jejaring alumni, dan galeri dokumentasi.
                </p>
            </div>

            <div class="md:col-span-3 space-y-2">
                <div class="text-xs font-bold uppercase tracking-widest text-slate-400">Halaman Utama</div>
                <ul class="space-y-1.5 text-xs sm:text-sm">
                    <li><a href="{{ $profilHref }}" class="hover:text-amber-300 transition">Profil &amp; Pengurus</a></li>
                    <li><a href="{{ $beritaHref }}" class="hover:text-amber-300 transition">Berita &amp; Artikel</a></li>
                    <li><a href="{{ $kegiatanHref }}" class="hover:text-amber-300 transition">Kegiatan &amp; Kalender</a></li>
                    <li><a href="{{ $kaderisasiHref }}" class="hover:text-amber-300 transition">Kaderisasi Formal</a></li>
                </ul>
            </div>

            <div class="md:col-span-3 space-y-2">
                <div class="text-xs font-bold uppercase tracking-widest text-slate-400">Jejaring &amp; Akses</div>
                <ul class="space-y-1.5 text-xs sm:text-sm">
                    <li><a href="{{ $alumniHref }}" class="hover:text-amber-300 transition">Jejaring Alumni (IKA)</a></li>
                    <li><a href="{{ $galeriHref }}" class="hover:text-amber-300 transition">Galeri Dokumentasi</a></li>
                    @auth
                        <li><a href="{{ route('dashboard') }}" class="hover:text-amber-300 transition">Dashboard</a></li>
                    @else
                        <li><a href="{{ $masukUrl }}" class="hover:text-amber-300 transition">Masuk Akun</a></li>
                    @endauth
                </ul>
            </div>
        </div>

        <div class="border-t border-white/10">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-500">
                <span>&copy; {{ date('Y') }} {{ $namaKomisariat }}. Seluruh hak cipta dilindungi.</span>
                <span>Dzikir &bull; Fikir &bull; Amal Shaleh</span>
            </div>
        </div>
    </footer>

    <!-- Scroll Progress, Reveal, Counter & Parallax -->
    <script>
        (function () {
            var prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            var progressBar = document.getElementById('scroll-progress-bar');
            var heroCard = document.getElementById('hero-parallax-card');

            function updateScrollEffects() {
                var scrollTop = window.scrollY || window.pageYOffset || 0;
                var docHeight = document.documentElement.scrollHeight - window.innerHeight;

                if (progressBar) {
                    var pct = docHeight > 0 ? Math.min(100, Math.max(0, (scrollTop / docHeight) * 100)) : 0;
                    progressBar.style.width = pct + '%';
                }

                if (!prefersReduced && heroCard && window.innerWidth >= 1024) {
                    var offset = Math.min(28, scrollTop * 0.06);
                    heroCard.style.transform = 'translate3d(0, ' + offset.toFixed(1) + 'px, 0)';
                } else if (heroCard) {
                    heroCard.style.transform = '';
                }
            }

            window.addEventListener('scroll', updateScrollEffects, { passive: true });
            window.addEventListener('resize', updateScrollEffects, { passive: true });
            updateScrollEffects();

            function animateCounter(el) {
                var target = parseInt(el.getAttribute('data-count') || '0', 10);
                if (isNaN(target) || target <= 0 || prefersReduced) {
                    el.textContent = target.toLocaleString('id-ID');
                    return;
                }

                var duration = 1100;
                var startTime = null;

                function step(now) {
                    if (!startTime) startTime = now;
                    var progress = Math.min(1, (now - startTime) / duration);
                    var eased = 1 - Math.pow(1 - progress, 3);
                    var current = Math.round(eased * target);
                    el.textContent = current.toLocaleString('id-ID');
                    if (progress < 1) {
                        requestAnimationFrame(step);
                    } else {
                        el.textContent = target.toLocaleString('id-ID');
                    }
                }

                requestAnimationFrame(step);
            }

            var revealTargets = document.querySelectorAll('[data-reveal]');
            var counterTargets = document.querySelectorAll('[data-count]');

            if (prefersReduced || !('IntersectionObserver' in window)) {
                revealTargets.forEach(function (el) { el.classList.add('is-revealed'); });
                counterTargets.forEach(function (el) { animateCounter(el); });
                return;
            }

            var revealObserver = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-revealed');
                        entry.target.querySelectorAll('[data-count]').forEach(function (cnt) {
                            if (!cnt.dataset.counted) {
                                cnt.dataset.counted = '1';
                                animateCounter(cnt);
                            }
                        });
                        revealObserver.unobserve(entry.target);
                    }
                });
            }, {
                threshold: 0.06,
                rootMargin: '0px 0px -24px 0px'
            });

            revealTargets.forEach(function (el) {
                revealObserver.observe(el);
            });
        })();
    </script>
</body>
</html>
