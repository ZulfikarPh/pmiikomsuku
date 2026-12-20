@php
    use App\Models\ProfilKomisariat;
    use Illuminate\Support\Facades\Storage;

    $komisariat = $komisariat ?? ProfilKomisariat::utama();
    $namaKomisariat = $komisariat?->nama_komisariat ?? 'PMII Komisariat Sunan Kudus';
    $logoKomisariatPath = $komisariat?->logo;
    $hasLogoKomisariat = filled($logoKomisariatPath) && Storage::disk('public')->exists($logoKomisariatPath);
    $logoKomisariatUrl = $hasLogoKomisariat ? asset('storage/' . $logoKomisariatPath) : null;
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Autentikasi' }} — {{ $namaKomisariat }}</title>

    @if ($logoKomisariatUrl)
        <link rel="icon" href="{{ $logoKomisariatUrl }}">
        <link rel="shortcut icon" href="{{ $logoKomisariatUrl }}">
        <link rel="apple-touch-icon" href="{{ $logoKomisariatUrl }}">
    @endif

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
<body class="font-sans antialiased bg-slate-100 text-slate-800 dark:bg-[#09090b] dark:text-zinc-100 selection:bg-indigo-500/30 selection:text-indigo-200 transition-colors">
    <div
        x-data="{
            isDark: localStorage.getItem('sisuku_theme') !== 'light',
            toggleTheme() {
                this.isDark = !this.isDark;
                document.documentElement.classList.toggle('dark', this.isDark);
                localStorage.setItem('sisuku_theme', this.isDark ? 'dark' : 'light');
            }
        }"
        class="min-h-screen flex flex-col justify-center items-center px-4 py-10"
    >
        <!-- Tombol Kembali & Switch Tema -->
        <div class="w-full max-w-md flex items-center justify-between mb-4 text-xs">
            <a href="{{ route('beranda') }}" class="font-semibold text-slate-600 dark:text-zinc-400 hover:text-indigo-600 dark:hover:text-indigo-400 transition">
                &larr; Kembali ke Beranda
            </a>

            <button
                type="button"
                @click="toggleTheme()"
                class="p-2 rounded-full bg-white dark:bg-[#111115] border border-slate-200 dark:border-zinc-800 text-slate-600 dark:text-zinc-300 hover:text-indigo-600 dark:hover:text-white transition cursor-pointer"
                aria-label="Ganti Mode Terang atau Gelap"
            >
                <svg x-show="isDark" x-cloak class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                </svg>
                <svg x-show="!isDark" x-cloak class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                </svg>
            </button>
        </div>

        <!-- Logo Komisariat di Atas Kartu -->
        <div class="mb-5 text-center">
            <a href="{{ route('beranda') }}" class="inline-flex flex-col items-center gap-2.5">
                @if ($logoKomisariatUrl)
                    <img src="{{ $logoKomisariatUrl }}" alt="Logo {{ $namaKomisariat }}" class="w-14 h-14 rounded-2xl object-contain bg-white dark:bg-[#111115] p-2 border border-slate-200 dark:border-zinc-800 shadow-2xs">
                @else
                    <div class="w-14 h-14 rounded-2xl bg-indigo-600 text-amber-300 font-extrabold flex items-center justify-center text-lg shadow-2xs">
                        PK
                    </div>
                @endif
                <div>
                    <div class="text-base font-extrabold tracking-tight text-slate-900 dark:text-white">{{ $namaKomisariat }}</div>
                    <div class="text-xs text-slate-500 dark:text-zinc-400">Sistem Informasi Sahabat Sunan Kudus</div>
                </div>
            </a>
        </div>

        <!-- Kartu Konten Auth -->
        <div class="w-full max-w-md bg-white dark:bg-[#111115] border border-slate-200/90 dark:border-zinc-800/90 rounded-2xl p-6 sm:p-7 shadow-2xs dark:shadow-none">
            {{ $slot }}
        </div>
    </div>
</body>
</html>
