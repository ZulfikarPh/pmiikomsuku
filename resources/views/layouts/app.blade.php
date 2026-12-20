@php
    use App\Models\ProfilKomisariat;
    use Illuminate\Support\Facades\Route;
    use Illuminate\Support\Facades\Storage;

    $komisariat = $komisariat ?? ProfilKomisariat::utama();
    $namaKomisariat = $komisariat?->nama_komisariat ?? 'PMII Komisariat Sunan Kudus';
    $logoKomisariatPath = $komisariat?->logo;
    $hasLogoKomisariat = filled($logoKomisariatPath) && Storage::disk('public')->exists($logoKomisariatPath);
    $logoKomisariatUrl = $hasLogoKomisariat ? Storage::disk('public')->url($logoKomisariatPath) : null;
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $namaKomisariat }} — SISUKU</title>

    @if ($logoKomisariatUrl)
        <link rel="icon" href="{{ $logoKomisariatUrl }}">
        <link rel="shortcut icon" href="{{ $logoKomisariatUrl }}">
        <link rel="apple-touch-icon" href="{{ $logoKomisariatUrl }}">
    @endif

    <!-- Inisialisasi Tema Sebelum Render (Anti-Flicker) -->
    <script>
        (function () {
            const savedTheme = localStorage.getItem('sisuku_theme');
            if (savedTheme === 'light') {
                document.documentElement.classList.remove('dark');
            } else {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-slate-100 text-slate-800 dark:bg-[#09090b] dark:text-zinc-100 selection:bg-indigo-500/30 selection:text-indigo-200 transition-colors duration-200">
    @php
        $user = auth()->user();
        $isPengurus = $user?->hasAnyRole(['superadmin', 'admin_komisariat', 'admin_rayon']) ?? false;
        $roleLabel = $user?->roles?->first()?->name
            ? strtoupper(str_replace('_', ' ', $user->roles->first()->name))
            : 'KADER';
        $inisialUser = $user?->name
            ? mb_strtoupper(mb_substr(trim($user->name), 0, 2))
            : 'US';
    @endphp

    <div
        x-data="{
            sidebarOpen: false,
            isDark: localStorage.getItem('sisuku_theme') !== 'light',
            toggleTheme() {
                this.isDark = !this.isDark;
                document.documentElement.classList.toggle('dark', this.isDark);
                localStorage.setItem('sisuku_theme', this.isDark ? 'dark' : 'light');
            }
        }"
        class="min-h-screen flex items-start bg-slate-100 dark:bg-[#09090b] text-slate-800 dark:text-zinc-100"
    >
        <!-- Mobile Backdrop -->
        <div
            x-show="sidebarOpen"
            x-cloak
            @click="sidebarOpen = false"
            class="fixed inset-0 z-30 bg-black/70 backdrop-blur-xs lg:hidden"
        ></div>

        <!-- Sidebar Tetap (Sticky di Layar Desktop) -->
        <aside
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
            class="fixed inset-y-0 left-0 z-40 w-64 h-screen bg-white dark:bg-[#111115] border-r border-slate-200/90 dark:border-zinc-800/90 flex flex-col transition-all duration-200 ease-out lg:translate-x-0 lg:sticky lg:top-0 lg:h-screen shrink-0"
        >
            <!-- Brand Header (Logo Komisariat) -->
            <div class="h-16 px-5 border-b border-slate-200/80 dark:border-zinc-800/80 flex items-center justify-between shrink-0">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3 min-w-0">
                    @if ($logoKomisariatUrl)
                        <img
                            src="{{ $logoKomisariatUrl }}"
                            alt="Logo {{ $namaKomisariat }}"
                            class="w-8 h-8 rounded-lg object-contain bg-slate-100 dark:bg-[#18181f] p-1 border border-slate-200/80 dark:border-zinc-800 shrink-0"
                        >
                    @else
                        <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 via-purple-500 to-cyan-400 flex items-center justify-center text-white font-extrabold text-xs shadow-sm shrink-0">
                            PK
                        </div>
                    @endif
                    <div class="min-w-0">
                        <div class="text-base font-extrabold tracking-tight text-slate-900 dark:text-white truncate">
                            Sahabat<span class="text-indigo-600 dark:text-indigo-400">ADMIN</span>
                        </div>
                        <div class="text-[10px] text-slate-500 dark:text-zinc-400 truncate">{{ $namaKomisariat }}</div>
                    </div>
                </a>

                <button
                    type="button"
                    @click="sidebarOpen = false"
                    class="lg:hidden p-1.5 rounded-lg text-slate-500 dark:text-zinc-400 hover:bg-slate-100 dark:hover:bg-zinc-800 hover:text-slate-900 dark:hover:text-white"
                    aria-label="Tutup menu"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Menu Utama & PAGES (Scroll Mandiri) -->
            <nav class="flex-1 px-3 py-5 space-y-5 overflow-y-auto text-sm">
                <div class="space-y-1">
                    <a
                        href="{{ route('dashboard') }}"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('dashboard') ? 'bg-indigo-50 text-indigo-700 border border-indigo-200/80 dark:bg-zinc-800/90 dark:text-white dark:border-zinc-700/70' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-zinc-400 dark:hover:bg-zinc-800/50 dark:hover:text-zinc-100' }}"
                    >
                        <svg class="w-4 h-4 shrink-0 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                        </svg>
                        <span>Overview</span>
                    </a>
                </div>

                <div class="space-y-1">
                    <div class="px-3.5 pb-1.5 text-[11px] font-bold uppercase tracking-widest text-slate-400 dark:text-zinc-500">
                        PAGES
                    </div>

                    <a
                        href="{{ route('kaderisasi.index') }}"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('kaderisasi.*') ? 'bg-indigo-50 text-indigo-700 border border-indigo-200/80 dark:bg-zinc-800/90 dark:text-white dark:border-zinc-700/70' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-zinc-400 dark:hover:bg-zinc-800/50 dark:hover:text-zinc-100' }}"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        <span>Kaderisasi</span>
                    </a>

                    <a
                        href="{{ route('administrasi.index') }}"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('administrasi.*') ? 'bg-indigo-50 text-indigo-700 border border-indigo-200/80 dark:bg-zinc-800/90 dark:text-white dark:border-zinc-700/70' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-zinc-400 dark:hover:bg-zinc-800/50 dark:hover:text-zinc-100' }}"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span>Administrasi &amp; Surat</span>
                    </a>

                    <a
                        href="{{ route('publikasi.index') }}"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('publikasi.*') ? 'bg-indigo-50 text-indigo-700 border border-indigo-200/80 dark:bg-zinc-800/90 dark:text-white dark:border-zinc-700/70' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-zinc-400 dark:hover:bg-zinc-800/50 dark:hover:text-zinc-100' }}"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z" />
                        </svg>
                        <span>Publikasi &amp; Kajian</span>
                    </a>

                    <a
                        href="{{ route('profil.edit') }}"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('profil.*') ? 'bg-indigo-50 text-indigo-700 border border-indigo-200/80 dark:bg-zinc-800/90 dark:text-white dark:border-zinc-700/70' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-zinc-400 dark:hover:bg-zinc-800/50 dark:hover:text-zinc-100' }}"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.121 17.804A13.937 13.937 0 0112 16c2.5 0 4.847.655 6.879 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0zm6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Profil Anggota</span>
                    </a>

                    @if ($isPengurus)
                        <div class="pt-3 px-3.5 pb-1 text-[11px] font-bold uppercase tracking-widest text-slate-400 dark:text-zinc-500">
                            PENGELOLAAN
                        </div>

                        <a
                            href="{{ route('anggota.index') }}"
                            class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('anggota.*') ? 'bg-indigo-50 text-indigo-700 border border-indigo-200/80 dark:bg-zinc-800/90 dark:text-white dark:border-zinc-700/70' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-zinc-400 dark:hover:bg-zinc-800/50 dark:hover:text-zinc-100' }}"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <span>Database Anggota</span>
                        </a>

                        <a
                            href="{{ route('organisasi.kelola') }}"
                            class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('organisasi.*') ? 'bg-indigo-50 text-indigo-700 border border-indigo-200/80 dark:bg-zinc-800/90 dark:text-white dark:border-zinc-700/70' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-zinc-400 dark:hover:bg-zinc-800/50 dark:hover:text-zinc-100' }}"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>
                            <span>Kelola Organisasi</span>
                        </a>
                    @endif

                    @role('superadmin')
                        <a
                            href="{{ route('pengaturan.role.index') }}"
                            class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('pengaturan.role.*') ? 'bg-indigo-50 text-indigo-700 border border-indigo-200/80 dark:bg-zinc-800/90 dark:text-white dark:border-zinc-700/70' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-zinc-400 dark:hover:bg-zinc-800/50 dark:hover:text-zinc-100' }}"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                            </svg>
                            <span>Role &amp; Permission</span>
                        </a>
                    @endrole

                    @if (Route::has('profile.edit'))
                        <a
                            href="{{ route('profile.edit') }}"
                            class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('profile.*') ? 'bg-indigo-50 text-indigo-700 border border-indigo-200/80 dark:bg-zinc-800/90 dark:text-white dark:border-zinc-700/70' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-zinc-400 dark:hover:bg-zinc-800/50 dark:hover:text-zinc-100' }}"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <span>Settings</span>
                        </a>
                    @endif
                </div>
            </nav>

            <!-- Sidebar Footer -->
            @if ($user)
                <div class="p-3 border-t border-slate-200/80 dark:border-zinc-800/80 shrink-0">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button
                            type="submit"
                            class="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-xl text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200 hover:bg-rose-50 hover:text-rose-700 hover:border-rose-200 dark:bg-zinc-900 dark:text-zinc-300 dark:border-zinc-800 dark:hover:bg-red-950/50 dark:hover:text-red-300 dark:hover:border-red-900/60 transition cursor-pointer"
                        >
                            <span>Keluar Akun</span>
                        </button>
                    </form>
                </div>
            @endif
        </aside>

        <!-- Main Column -->
        <div class="flex-1 min-w-0 flex flex-col bg-slate-100 dark:bg-[#09090b]">
            <!-- Topbar -->
            <header class="h-16 bg-white dark:bg-[#111115] border-b border-slate-200/90 dark:border-zinc-800/90 px-4 sm:px-6 flex items-center justify-between gap-4 sticky top-0 z-20 transition-colors">
                <div class="flex items-center gap-3 flex-1 min-w-0">
                    <button
                        type="button"
                        @click="sidebarOpen = true"
                        class="lg:hidden p-2 rounded-xl bg-slate-100 border border-slate-200 text-slate-700 dark:bg-zinc-900 dark:border-zinc-800 dark:text-zinc-300 dark:hover:text-white"
                        aria-label="Buka menu"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>

                    <!-- Search Pill -->
                    <form method="GET" action="{{ route('anggota.index') }}" class="hidden sm:flex items-center w-full max-w-md bg-slate-100 dark:bg-[#18181f] border border-slate-200 dark:border-zinc-800 rounded-full px-3.5 py-1.5 focus-within:border-indigo-500/70 transition">
                        <svg class="w-4 h-4 text-slate-400 dark:text-zinc-500 mr-2 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 10a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <input
                            type="text"
                            name="cari"
                            value="{{ request('cari') }}"
                            placeholder="Search anggota, NIM, NIA..."
                            class="w-full bg-transparent border-0 p-0 text-xs text-slate-800 dark:text-zinc-200 placeholder-slate-400 dark:placeholder-zinc-500 focus:ring-0"
                        >
                    </form>
                </div>

                @if ($user)
                    <div class="flex items-center gap-2.5 shrink-0">
                        <!-- Tombol Switch Dark / Light Mode -->
                        <button
                            type="button"
                            @click="toggleTheme()"
                            class="p-2 rounded-full bg-slate-100 dark:bg-[#18181f] border border-slate-200 dark:border-zinc-800 text-slate-600 dark:text-zinc-300 hover:text-indigo-600 dark:hover:text-white transition cursor-pointer"
                            title="Ganti Mode Terang / Gelap"
                            aria-label="Ganti Mode Terang atau Gelap"
                        >
                            <!-- Ikon Matahari (tampil saat Dark Mode untuk beralih ke Light) -->
                            <svg x-show="isDark" x-cloak class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                            </svg>
                            <!-- Ikon Bulan (tampil saat Light Mode untuk beralih ke Dark) -->
                            <svg x-show="!isDark" x-cloak class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                            </svg>
                        </button>

                        <a
                            href="{{ route('administrasi.index') }}"
                            class="relative p-2 rounded-full bg-slate-100 dark:bg-[#18181f] border border-slate-200 dark:border-zinc-800 text-slate-600 dark:text-zinc-400 hover:text-indigo-600 dark:hover:text-white transition"
                            title="Administrasi & Surat"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6 6 0 10-12 0v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                            </svg>
                        </a>

                        <div class="flex items-center gap-2.5 pl-2 border-l border-slate-200 dark:border-zinc-800">
                            <div class="w-8 h-8 rounded-full bg-gradient-to-tr from-indigo-600 to-purple-500 flex items-center justify-center text-white text-xs font-extrabold">
                                {{ $inisialUser }}
                            </div>
                            <div class="hidden md:block text-left leading-tight">
                                <div class="text-xs font-bold text-slate-900 dark:text-white">{{ $user->name }}</div>
                                <div class="text-[10px] font-semibold text-slate-500 dark:text-zinc-400">{{ $roleLabel }}</div>
                            </div>
                        </div>
                    </div>
                @endif
            </header>

            <!-- Page Subheader -->
            @isset($header)
                <div class="border-b border-slate-200/80 dark:border-zinc-800/80 bg-white/80 dark:bg-[#0d0d11] px-4 sm:px-6 py-4 transition-colors">
                    <div class="max-w-7xl mx-auto">
                        {{ $header }}
                    </div>
                </div>
            @endisset

            <!-- Page Content -->
            <main class="flex-1 min-w-0">
                @if (isset($slot) && ! $slot->isEmpty())
                    {{ $slot }}
                @else
                    @yield('content')
                @endif
            </main>
        </div>
    </div>
</body>
</html>
