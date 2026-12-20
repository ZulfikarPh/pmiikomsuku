@props([
    'namaKomisariat' => 'PMII Digital',
    'subBrand' => 'Pergerakan Mahasiswa Islam Indonesia',
    'logoKomisariatUrl' => null,
    'masukUrl' => '#kontak',
    'daftarUrl' => '#kontak',
    'showScrollProgress' => true,
])

@php
    $berandaHref = Route::has('beranda') ? route('beranda') : url('/');
    $profilHref = Route::has('profil.index') ? route('profil.index') : (Route::has('beranda') ? route('beranda') . '#profil' : '#profil');
    $beritaHref = Route::has('berita.index') ? route('berita.index') : (Route::has('publikasi.index') ? route('publikasi.index') : (Route::has('beranda') ? route('beranda') . '#berita' : '#berita'));
    $kegiatanHref = Route::has('kegiatan.index') ? route('kegiatan.index') : (Route::has('beranda') ? route('beranda') . '#kegiatan' : '#kegiatan');
    $kaderisasiHref = Route::has('kaderisasi.formal') ? route('kaderisasi.formal') : (Route::has('kaderisasi.index') ? route('kaderisasi.index') : (Route::has('beranda') ? route('beranda') . '#kaderisasi' : '#kaderisasi'));
    $alumniHref = Route::has('alumni.index') ? route('alumni.index') : (Route::has('beranda') ? route('beranda') . '#alumni' : '#alumni');
    $galeriHref = Route::has('galeri.index') ? route('galeri.index') : (Route::has('beranda') ? route('beranda') . '#galeri' : '#galeri');

    $navItems = [
        [
            'label' => 'Beranda',
            'href' => $berandaHref,
            'active' => request()->routeIs('beranda'),
        ],
        [
            'label' => 'Profil',
            'href' => $profilHref,
            'active' => request()->routeIs('profil.*'),
        ],
        [
            'label' => 'Berita',
            'href' => $beritaHref,
            'active' => request()->routeIs('berita.*', 'publikasi.*'),
        ],
        [
            'label' => 'Kegiatan',
            'href' => $kegiatanHref,
            'active' => request()->routeIs('kegiatan.*'),
        ],
        [
            'label' => 'Kaderisasi',
            'href' => $kaderisasiHref,
            'active' => request()->routeIs('kaderisasi.*'),
        ],
        [
            'label' => 'Alumni',
            'href' => $alumniHref,
            'active' => request()->routeIs('alumni.*'),
        ],
        [
            'label' => 'Galeri',
            'href' => $galeriHref,
            'active' => request()->routeIs('galeri.*'),
        ],
    ];
@endphp

<header x-data="{ open: false }" class="sticky top-0 z-40 border-b border-slate-200/80 bg-white/95 backdrop-blur-md dark:border-white/10 dark:bg-[#040818]/95">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-3">
        <!-- Brand -->
        <a href="{{ $berandaHref }}" class="flex items-center gap-2.5 min-w-0 shrink-0">
            @if ($logoKomisariatUrl)
                <img src="{{ $logoKomisariatUrl }}"
                     alt="Logo {{ $namaKomisariat }}"
                     class="h-9 w-9 rounded-xl object-contain bg-slate-50 p-1 border border-slate-200/80 shrink-0 dark:bg-white/10 dark:border-white/10">
            @else
                <div class="h-9 w-9 rounded-xl bg-blue-700 text-amber-300 font-extrabold flex items-center justify-center text-xs shrink-0 shadow-2xs">
                    PMII
                </div>
            @endif
            <div class="leading-tight min-w-0">
                <div class="text-sm font-extrabold text-slate-900 tracking-tight truncate max-w-[175px] sm:max-w-[220px] dark:text-white">
                    {{ $namaKomisariat }}
                </div>
                <div class="text-[11px] text-slate-500 font-medium truncate max-w-[175px] sm:max-w-[220px] dark:text-slate-400">
                    {{ $subBrand }}
                </div>
            </div>
        </a>

        <!-- Menu Desktop -->
        <nav aria-label="Navigasi Utama" class="hidden xl:flex items-center gap-5 text-sm font-medium">
            @foreach ($navItems as $item)
                <a href="{{ $item['href'] }}"
                   class="relative py-1 transition {{ $item['active'] ? 'text-blue-700 font-bold dark:text-amber-300' : 'text-slate-600 hover:text-blue-700 dark:text-slate-300 dark:hover:text-amber-300' }}">
                    <span>{{ $item['label'] }}</span>
                    @if ($item['active'])
                        <span class="block h-0.5 w-full rounded-full bg-amber-400 mt-0.5"></span>
                    @endif
                </a>
            @endforeach
        </nav>

        <!-- Aksi Kanan -->
        <div class="flex items-center gap-2 shrink-0">
            <button type="button"
                    onclick="toggleTheme()"
                    class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 bg-slate-50 text-slate-600 hover:bg-slate-100 dark:border-white/10 dark:bg-white/5 dark:text-slate-300 dark:hover:bg-white/10 transition cursor-pointer"
                    aria-label="Ganti mode terang atau gelap">
                <svg class="h-4 w-4 dark:hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.718 9.718 0 0118 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 003 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 009.002-5.998z" />
                </svg>
                <svg class="hidden h-4 w-4 dark:block" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591 1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />
                </svg>
            </button>

            <div class="hidden sm:flex items-center gap-2">
                @auth
                    <a href="{{ route('dashboard') }}" class="bg-blue-700 text-white text-sm font-semibold px-4 py-2 rounded-xl hover:bg-blue-800 transition shadow-2xs">
                        Dashboard
                    </a>
                @else
                    <a href="{{ $masukUrl }}" class="text-sm font-semibold text-slate-700 px-3.5 py-2 rounded-xl hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-white/10 transition">
                        Masuk
                    </a>
                    <a href="{{ $daftarUrl }}" class="bg-amber-400 text-blue-950 text-sm font-bold px-4 py-2 rounded-xl hover:bg-amber-300 transition shadow-2xs">
                        Daftar MAPABA &rarr;
                    </a>
                @endauth
            </div>

            <button @click="open = !open"
                    type="button"
                    class="xl:hidden inline-flex items-center justify-center p-2 rounded-xl border border-slate-200 bg-slate-50 text-slate-600 hover:bg-slate-100 dark:border-white/10 dark:bg-white/5 dark:text-slate-300 dark:hover:bg-white/10 transition"
                    aria-label="Buka Menu">
                <svg class="h-5 w-5" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                    <path :class="{ 'hidden': open, 'inline-flex': !open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                    <path :class="{ 'hidden': !open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    </div>

    @if ($showScrollProgress)
        <div class="h-[2.5px] w-full bg-slate-200/70 dark:bg-white/5">
            <div id="scroll-progress-bar" class="h-full w-0 bg-gradient-to-r from-blue-700 via-blue-500 to-amber-400 transition-[width] duration-75 ease-out"></div>
        </div>
    @endif

    <!-- Menu Mobile / Tablet (< xl) -->
    <div x-show="open"
         x-cloak
         class="xl:hidden border-t border-slate-200 bg-white px-4 py-4 space-y-3 text-sm font-medium text-slate-700 dark:border-white/10 dark:bg-[#040818] dark:text-slate-300">
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-1.5">
            @foreach ($navItems as $item)
                <a @click="open = false"
                   href="{{ $item['href'] }}"
                   class="px-3 py-2 rounded-xl transition {{ $item['active'] ? 'bg-blue-50 text-blue-700 font-bold dark:bg-blue-500/15 dark:text-amber-300' : 'hover:bg-slate-100 dark:hover:bg-white/10' }}">
                    {{ $item['label'] }}
                </a>
            @endforeach
        </div>

        <div class="pt-3 border-t border-slate-100 flex flex-wrap gap-2 dark:border-white/10">
            @auth
                <a href="{{ route('dashboard') }}" class="w-full text-center bg-blue-700 text-white text-sm font-semibold px-4 py-2.5 rounded-xl hover:bg-blue-800 transition">
                    Dashboard
                </a>
            @else
                <a href="{{ $masukUrl }}" class="flex-1 text-center border border-slate-300 text-slate-800 text-sm font-semibold px-3.5 py-2 rounded-xl hover:bg-slate-50 dark:border-white/20 dark:text-slate-200 dark:hover:bg-white/10 transition">
                    Masuk
                </a>
                <a href="{{ $daftarUrl }}" class="flex-1 text-center bg-amber-400 text-blue-950 text-sm font-bold px-3.5 py-2 rounded-xl hover:bg-amber-300 transition">
                    Daftar MAPABA
                </a>
            @endauth
        </div>
    </div>
</header>
