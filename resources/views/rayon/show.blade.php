@php
    use App\Models\KegiatanKaderisasi;
    use App\Models\ProfilAnggota;
    use App\Models\ProfilKomisariat;
    use App\Models\Publikasi;
    use Illuminate\Support\Facades\Storage;
    use Illuminate\Support\Str;

    $komisariat = $komisariat ?? ProfilKomisariat::utama();
    $namaKomisariat = $komisariat?->nama_komisariat ?? 'PMII Komisariat Sunan Kudus';
    $adaBanner = filled($rayon->banner);

    $logoRayonPath = $rayon->logo;
    $hasLogoRayon = filled($logoRayonPath) && Storage::disk('public')->exists($logoRayonPath);

    $logoKomisariatPath = $komisariat?->logo;
    $hasLogoKomisariat = filled($logoKomisariatPath) && Storage::disk('public')->exists($logoKomisariatPath);

    $logoNavUrl = $hasLogoRayon
        ? asset('storage/' . $logoRayonPath)
        : ($hasLogoKomisariat ? asset('storage/' . $logoKomisariatPath) : null);

    $logoAlt = $hasLogoRayon
        ? 'Logo ' . $rayon->nama_rayon
        : ($hasLogoKomisariat ? 'Logo ' . $namaKomisariat : 'Logo Rayon');

    $jumlahKaderRayon = $rayon->anggota_count ?? ProfilAnggota::where('rayon_id', $rayon->id)->count();
    $jumlahAgendaRayon = $rayon->kegiatan_kaderisasi_count ?? KegiatanKaderisasi::where('rayon_id', $rayon->id)->count();

    $agendaRayon = $kaderisasiRayon
        ?? KegiatanKaderisasi::where('rayon_id', $rayon->id)->orderByDesc('tanggal_mulai')->take(6)->get();

    $artikelRayon = $publikasiRayon
        ?? Publikasi::with('penulis')->where('rayon_id', $rayon->id)->where('status_publikasi', 'Terbit')->latest()->take(6)->get();

    $jumlahPublikasiRayon = $jumlahPublikasiRayon
        ?? Publikasi::where('rayon_id', $rayon->id)->where('status_publikasi', 'Terbit')->count();

    $igHandle = ltrim((string) ($rayon->instagram ?? ''), '@');
    $igUrl = $igHandle !== ''
        ? (Str::startsWith($igHandle, ['http://', 'https://']) ? $igHandle : 'https://instagram.com/' . $igHandle)
        : null;
@endphp

<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $rayon->nama_rayon }} — {{ $namaKomisariat }}</title>

    @if ($logoNavUrl)
        <link rel="icon" href="{{ $logoNavUrl }}">
        <link rel="shortcut icon" href="{{ $logoNavUrl }}">
        <link rel="apple-touch-icon" href="{{ $logoNavUrl }}">
    @endif

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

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
    </style>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white text-slate-900 antialiased selection:bg-amber-300 selection:text-blue-950 dark:bg-[#030620] dark:text-slate-200 transition-colors">

    <!-- Navbar -->
    <header x-data="{ open: false }" class="sticky top-0 z-40 border-b border-slate-200/70 bg-white/85 backdrop-blur-md dark:border-white/10 dark:bg-[#030620]/85">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('beranda') }}" class="flex items-center gap-3 min-w-0">
                @if ($logoNavUrl)
                    <img src="{{ $logoNavUrl }}" alt="{{ $logoAlt }}" class="h-9 w-9 rounded-lg object-contain bg-blue-600/5 p-1 shrink-0 dark:bg-white/10">
                @else
                    <div class="h-9 w-9 rounded-lg bg-blue-600 text-amber-300 font-extrabold flex items-center justify-center text-sm shrink-0">
                        PR
                    </div>
                @endif
                <div class="leading-tight truncate">
                    <div class="text-sm font-bold text-slate-900 tracking-tight truncate dark:text-white">
                        {{ $rayon->nama_rayon }}
                    </div>
                    <div class="text-[11px] text-slate-500 font-medium truncate dark:text-slate-400">
                        {{ $rayon->fakultas ?: $namaKomisariat }}
                    </div>
                </div>
            </a>

            <nav class="hidden md:flex items-center gap-7 text-sm font-medium text-slate-700 dark:text-slate-300">
                <a href="#profil" class="hover:text-blue-600 dark:hover:text-blue-400 transition">Profil</a>
                <a href="#kaderisasi" class="hover:text-blue-600 dark:hover:text-blue-400 transition">Kaderisasi</a>
                <a href="#publikasi" class="hover:text-blue-600 dark:hover:text-blue-400 transition">Publikasi</a>
                <a href="#kontak" class="hover:text-blue-600 dark:hover:text-blue-400 transition">Sekretariat</a>
            </nav>

            <div class="flex items-center gap-2 shrink-0">
                <button type="button" onclick="toggleTheme()" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10 transition cursor-pointer" aria-label="Ganti mode terang atau gelap">
                    <svg class="h-5 w-5 dark:hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.718 9.718 0 0118 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 003 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 009.002-5.998z" />
                    </svg>
                    <svg class="hidden h-5 w-5 dark:block" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />
                    </svg>
                </button>

                <div class="hidden sm:flex items-center gap-2">
                    <a href="{{ route('beranda') }}" class="text-sm font-semibold text-slate-700 px-3 py-2 rounded-lg hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10 transition">
                        Komisariat
                    </a>
                    @auth
                        <a href="{{ route('dashboard') }}" class="bg-blue-600 text-white text-sm font-semibold px-4 py-2 rounded-lg hover:bg-blue-700 transition">
                            Dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="bg-blue-600 text-white text-sm font-semibold px-4 py-2 rounded-lg hover:bg-blue-700 transition">
                            Masuk
                        </a>
                    @endauth
                </div>

                <button @click="open = !open" type="button" class="md:hidden inline-flex items-center justify-center p-2 rounded-lg text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10 transition" aria-label="Buka Menu">
                    <svg class="h-5 w-5" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{ 'hidden': open, 'inline-flex': !open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{ 'hidden': !open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>

        <!-- Menu Mobile -->
        <div x-show="open" x-cloak class="md:hidden border-t border-slate-200 bg-white px-4 py-4 space-y-3 text-sm font-medium text-slate-700 dark:border-white/10 dark:bg-[#030620] dark:text-slate-300">
            <div class="flex flex-col space-y-2">
                <a @click="open = false" href="#profil" class="py-1 hover:text-blue-600 dark:hover:text-white">Profil</a>
                <a @click="open = false" href="#kaderisasi" class="py-1 hover:text-blue-600 dark:hover:text-white">Kaderisasi</a>
                <a @click="open = false" href="#publikasi" class="py-1 hover:text-blue-600 dark:hover:text-white">Publikasi</a>
                <a @click="open = false" href="#kontak" class="py-1 hover:text-blue-600 dark:hover:text-white">Sekretariat</a>
            </div>
            <div class="pt-3 border-t border-slate-100 flex flex-wrap gap-2 dark:border-white/10">
                <a href="{{ route('beranda') }}" class="flex-1 text-center border border-slate-300 text-slate-800 text-sm font-semibold px-3.5 py-2 rounded-lg hover:bg-slate-50 dark:border-white/20 dark:text-slate-200 dark:hover:bg-white/10 transition">
                    Beranda Komisariat
                </a>
                @auth
                    <a href="{{ route('dashboard') }}" class="flex-1 text-center bg-blue-600 text-white text-sm font-semibold px-3.5 py-2 rounded-lg hover:bg-blue-700 transition">
                        Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}" class="flex-1 text-center bg-blue-600 text-white text-sm font-semibold px-3.5 py-2 rounded-lg hover:bg-blue-700 transition">
                        Masuk
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <!-- Hero Rayon -->
    <section class="relative isolate overflow-hidden {{ $adaBanner ? 'bg-blue-950' : '' }}">
        <div class="pointer-events-none absolute inset-0 -z-10" aria-hidden="true">
            @if ($adaBanner)
                <img src="{{ asset('storage/' . $rayon->banner) }}" alt="" class="absolute inset-0 h-full w-full object-cover">
                <div class="absolute inset-0 bg-gradient-to-b from-blue-950/85 via-blue-950/75 to-[#030620]"></div>
            @else
                <div class="absolute inset-x-0 top-0 h-[540px] bg-gradient-to-b from-blue-50/90 via-indigo-50/40 to-transparent dark:from-blue-950/55 dark:to-transparent"></div>
                <div class="absolute -top-24 left-1/2 h-72 w-72 -translate-x-[120%] rounded-full bg-blue-500/20 blur-3xl dark:bg-blue-500/25"></div>
                <div class="absolute -top-10 left-1/2 h-72 w-72 translate-x-[10%] rounded-full bg-amber-300/25 blur-3xl dark:bg-amber-400/10"></div>
            @endif
        </div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 {{ $adaBanner ? 'py-24 lg:py-32' : 'pt-16 pb-16 lg:pt-24 lg:pb-20' }}">
            <div class="max-w-3xl mx-auto text-center space-y-6">
                <div class="inline-flex flex-wrap items-center justify-center gap-2 rounded-full border py-1 pl-1.5 pr-3 text-xs font-medium {{ $adaBanner ? 'border-white/20 bg-white/10 text-blue-100' : 'border-blue-600/15 bg-blue-50 text-blue-900 dark:border-white/10 dark:bg-white/5 dark:text-blue-200' }}">
                    <span class="rounded-full bg-blue-600 px-2.5 py-0.5 text-[11px] font-bold text-white">Profil Rayon</span>
                    <span>{{ $namaKomisariat }}</span>
                    @if (! empty($rayon->periode))
                        <span class="opacity-60">&bull;</span>
                        <span>Periode {{ $rayon->periode }}</span>
                    @endif
                </div>

                @if ($hasLogoRayon)
                    <div class="flex justify-center">
                        <img src="{{ asset('storage/' . $logoRayonPath) }}" alt="Logo {{ $rayon->nama_rayon }}" class="h-20 w-20 rounded-2xl bg-white p-2.5 object-contain shadow-sm border border-slate-200/80 dark:border-white/15">
                    </div>
                @endif

                <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold tracking-tight leading-tight pb-1 {{ $adaBanner ? 'text-white' : 'bg-gradient-to-r from-blue-700 via-blue-600 to-indigo-500 bg-clip-text text-transparent dark:from-blue-400 dark:via-blue-300 dark:to-indigo-300' }}">
                    {{ $rayon->nama_rayon }}
                </h1>

                <p class="text-lg sm:text-xl leading-relaxed max-w-2xl mx-auto {{ $adaBanner ? 'text-blue-100' : 'text-slate-600 dark:text-slate-400' }}">
                    {{ $rayon->deskripsi ?: 'Unit kepengurusan rayon di lingkungan PMII Komisariat Sunan Kudus yang mengelola kaderisasi dasar, kajian, dan pengabdian.' }}
                </p>

                <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
                    <a href="#profil" class="text-base font-semibold px-6 py-3 rounded-lg transition shadow-sm {{ $adaBanner ? 'bg-amber-400 text-blue-950 hover:bg-amber-300' : 'bg-blue-600 text-white hover:bg-blue-700' }}">
                        Profil &amp; Visi Misi
                    </a>
                    <a href="#publikasi" class="border text-base font-semibold px-6 py-3 rounded-lg transition {{ $adaBanner ? 'border-white/40 text-white hover:bg-white/10' : 'border-slate-300 text-slate-800 hover:bg-slate-50 dark:border-white/20 dark:text-slate-100 dark:hover:bg-white/10' }}">
                        Publikasi Rayon
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Strip -->
    <section class="border-y border-slate-200/70 bg-slate-50/50 dark:border-white/10 dark:bg-white/[0.02]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 grid grid-cols-2 lg:grid-cols-4 gap-8 text-center divide-y sm:divide-y-0 lg:divide-x divide-slate-200/70 dark:divide-white/10">
            <div class="pt-2 lg:pt-0">
                <div class="text-lg sm:text-xl font-extrabold tracking-tight text-blue-600 dark:text-blue-400 truncate">{{ $rayon->ketua_nama ?: 'Belum Diisi' }}</div>
                <div class="text-sm font-medium text-slate-500 mt-1.5 dark:text-slate-400">Ketua Rayon</div>
            </div>
            <div class="pt-4 sm:pt-2 lg:pt-0">
                <div class="text-lg sm:text-xl font-extrabold tracking-tight text-blue-600 dark:text-blue-400 truncate">{{ $rayon->sekretaris_nama ?: 'Belum Diisi' }}</div>
                <div class="text-sm font-medium text-slate-500 mt-1.5 dark:text-slate-400">Sekretaris Rayon</div>
            </div>
            <div class="pt-4 lg:pt-0">
                <div class="text-4xl md:text-5xl font-extrabold tracking-tight text-blue-600 dark:text-blue-400">{{ number_format($jumlahKaderRayon) }}</div>
                <div class="text-sm font-medium text-slate-500 mt-2 dark:text-slate-400">Kader Terdata</div>
            </div>
            <div class="pt-4 lg:pt-0">
                <div class="text-4xl md:text-5xl font-extrabold tracking-tight text-blue-600 dark:text-blue-400">{{ number_format($jumlahPublikasiRayon) }}</div>
                <div class="text-sm font-medium text-slate-500 mt-2 dark:text-slate-400">Publikasi Terbit</div>
            </div>
        </div>
    </section>

    <!-- Profil & Visi Misi -->
    <section id="profil" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
            <div class="lg:col-span-5 space-y-4">
                <span class="text-xs font-bold uppercase tracking-widest text-blue-600 dark:text-blue-400">Profil Rayon</span>
                <h2 class="text-3xl sm:text-4xl font-bold text-slate-900 tracking-tight leading-tight dark:text-white">
                    {{ $rayon->nama_rayon }}
                </h2>
                <p class="text-base text-slate-600 leading-relaxed dark:text-slate-400">
                    {{ $rayon->deskripsi ?: 'Mengawal pembinaan kader di tingkat fakultas/rayon melalui kaderisasi, kajian keilmuan, dan pengabdian yang selaras dengan garis perjuangan komisariat.' }}
                </p>

                <div class="pt-2 space-y-2 text-sm text-slate-600 dark:text-slate-400">
                    <div><strong class="text-slate-900 dark:text-white">Fakultas:</strong> {{ $rayon->fakultas ?: '-' }}</div>
                    <div><strong class="text-slate-900 dark:text-white">Periode:</strong> {{ $rayon->periode ?: '-' }}</div>
                    <div><strong class="text-slate-900 dark:text-white">Agenda Kaderisasi:</strong> {{ number_format($jumlahAgendaRayon) }} Kegiatan</div>
                </div>
            </div>

            <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-2 gap-6">
                <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-2xs hover:border-blue-500/40 transition dark:bg-white/5 dark:border-white/10 dark:shadow-none">
                    <div class="mb-4 inline-flex h-10 w-10 items-center justify-center rounded-full bg-blue-600 text-white">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </div>
                    <h3 class="font-bold text-lg text-slate-900 mb-2 dark:text-white">Visi &amp; Misi Rayon</h3>
                    <p class="text-sm text-slate-600 leading-relaxed whitespace-pre-line dark:text-slate-400">
                        {{ $rayon->visi_misi ?: 'Membentuk kader yang berhaluan Ahlussunnah wal Jama’ah an-Nahdliyah, berintegritas intelektual, dan aktif berkontribusi di lingkungan fakultas serta masyarakat.' }}
                    </p>
                </div>

                <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-2xs hover:border-blue-500/40 transition dark:bg-white/5 dark:border-white/10 dark:shadow-none">
                    <div class="mb-4 inline-flex h-10 w-10 items-center justify-center rounded-full bg-blue-600 text-white">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <h3 class="font-bold text-lg text-slate-900 mb-2 dark:text-white">Kepengurusan Inti</h3>
                    <p class="text-sm text-slate-600 leading-relaxed dark:text-slate-400">
                        Dipimpin oleh <strong class="text-slate-800 dark:text-slate-200">{{ $rayon->ketua_nama ?: 'Ketua Rayon' }}</strong> bersama <strong class="text-slate-800 dark:text-slate-200">{{ $rayon->sekretaris_nama ?: 'Sekretaris Rayon' }}</strong> dalam menaungi kader di {{ $rayon->fakultas ?: 'lingkungan kampus' }}.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Agenda / Kaderisasi Rayon -->
    <section id="kaderisasi" class="bg-slate-50 border-y border-slate-200/70 py-20 dark:bg-white/[0.03] dark:border-white/10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12">
            <div class="max-w-3xl mx-auto text-center space-y-3">
                <span class="text-xs font-bold uppercase tracking-widest text-blue-600 dark:text-blue-400">Gerak Kaderisasi</span>
                <h2 class="text-3xl sm:text-4xl font-bold text-slate-900 tracking-tight dark:text-white">
                    Agenda Kegiatan {{ $rayon->nama_rayon }}
                </h2>
                <p class="text-lg text-slate-600 dark:text-slate-400">
                    Program kaderisasi, diskusi, dan pembinaan anggota di tingkat rayon.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @forelse ($agendaRayon as $kegiatan)
                    <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-2xs space-y-3 dark:bg-white/5 dark:border-white/10 dark:shadow-none">
                        <div class="flex items-center justify-between gap-2 text-xs font-semibold">
                            <span class="px-2.5 py-0.5 rounded-full bg-blue-100 text-blue-800 dark:bg-blue-500/15 dark:text-blue-300">
                                {{ $kegiatan->jenjang ?? ($kegiatan->jenis_kaderisasi ?? 'Kaderisasi') }}
                            </span>
                            @if (! empty($kegiatan->status_kegiatan))
                                <span class="text-slate-500 dark:text-slate-400">{{ $kegiatan->status_kegiatan }}</span>
                            @endif
                        </div>
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white">
                            {{ $kegiatan->nama_kegiatan ?? ($kegiatan->judul ?? 'Agenda Kaderisasi') }}
                        </h3>
                        @if (! empty($kegiatan->tanggal_mulai))
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                {{ \Illuminate\Support\Carbon::parse($kegiatan->tanggal_mulai)->format('d M Y') }}
                                @if (! empty($kegiatan->lokasi))
                                    &bull; {{ $kegiatan->lokasi }}
                                @endif
                            </p>
                        @endif
                    </div>
                @empty
                    <div class="col-span-full p-8 text-center text-sm text-slate-500 bg-white rounded-xl border border-slate-200 dark:bg-white/5 dark:border-white/10 dark:text-slate-400">
                        Belum ada agenda kaderisasi tercatat untuk {{ $rayon->nama_rayon }}.
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    <!-- Publikasi Milik Rayon -->
    <section id="publikasi" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20 space-y-12">
        <div class="max-w-3xl mx-auto text-center space-y-3">
            <span class="text-xs font-bold uppercase tracking-widest text-blue-600 dark:text-blue-400">Warta &amp; Kajian</span>
            <h2 class="text-3xl sm:text-4xl font-bold text-slate-900 tracking-tight dark:text-white">
                Publikasi {{ $rayon->nama_rayon }}
            </h2>
            <p class="text-lg text-slate-600 dark:text-slate-400">
                Tulisan, opini, dan dokumentasi kegiatan yang diterbitkan oleh kader rayon.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            @forelse ($artikelRayon as $post)
                <article class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-2xs hover:shadow-lg transition flex flex-col justify-between dark:bg-white/5 dark:border-white/10 dark:shadow-none">
                    <div>
                        @if (! empty($post->gambar_sampul))
                            <a href="{{ route('publikasi.baca', $post->slug) }}" class="block aspect-video bg-slate-100 overflow-hidden dark:bg-white/10">
                                <img src="{{ asset('storage/' . $post->gambar_sampul) }}" alt="{{ $post->judul }}" class="w-full h-full object-cover hover:scale-105 transition duration-300">
                            </a>
                        @else
                            <div class="aspect-video bg-gradient-to-br from-blue-700 via-blue-600 to-indigo-600 flex items-center justify-center p-6 text-center dark:from-blue-800 dark:to-indigo-950">
                                <span class="text-xs font-bold uppercase tracking-widest text-amber-300">
                                    {{ $post->kategori ?? 'Kajian Rayon' }}
                                </span>
                            </div>
                        @endif

                        <div class="p-6 space-y-3">
                            <div class="flex flex-wrap items-center gap-2 text-xs font-medium text-slate-500 dark:text-slate-400">
                                <span class="text-blue-600 font-bold dark:text-blue-400">{{ $post->kategori ?? 'Publikasi' }}</span>
                                <span>&bull;</span>
                                <span>{{ $post->created_at?->format('d M Y') }}</span>
                            </div>

                            <h3 class="text-xl font-bold text-slate-900 leading-snug line-clamp-2 dark:text-white">
                                <a href="{{ route('publikasi.baca', $post->slug) }}" class="hover:text-blue-600 transition dark:hover:text-blue-300">
                                    {{ $post->judul }}
                                </a>
                            </h3>

                            <p class="text-sm text-slate-600 line-clamp-3 leading-relaxed dark:text-slate-400">
                                {{ $post->ringkasan ?? Str::limit(strip_tags((string) ($post->konten ?? $post->isi ?? $post->isi_konten ?? '')), 140) }}
                            </p>
                        </div>
                    </div>

                    <div class="px-6 py-4 border-t border-slate-100 flex items-center justify-between text-sm dark:border-white/10">
                        <span class="font-medium text-slate-700 dark:text-slate-200">{{ $post->penulis?->name ?? 'Kader Rayon' }}</span>
                        <a href="{{ route('publikasi.baca', $post->slug) }}" class="font-semibold text-blue-600 hover:underline dark:text-blue-400">
                            Baca Selengkapnya &rarr;
                        </a>
                    </div>
                </article>
            @empty
                <div class="col-span-full p-10 text-center text-sm text-slate-500 bg-white rounded-xl border border-slate-200 dark:bg-white/5 dark:border-white/10 dark:text-slate-400">
                    Belum ada tulisan terbit dari {{ $rayon->nama_rayon }}.
                </div>
            @endforelse
        </div>
    </section>

    <!-- Ajakan / Tautan Komisariat -->
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-20">
        <div class="rounded-2xl border border-blue-200/80 bg-gradient-to-br from-blue-600 via-blue-700 to-indigo-800 px-6 py-12 text-center text-white shadow-sm sm:px-12 dark:border-white/10">
            <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight">{{ $rayon->nama_rayon }}</h2>
            <p class="mt-2.5 text-base sm:text-lg text-blue-100 max-w-2xl mx-auto">
                Bagian dari {{ $namaKomisariat }}. Kembali ke beranda komisariat untuk melihat rayon lain atau masuk ke sistem kaderisasi.
            </p>
            <div class="mt-7 flex flex-wrap justify-center gap-3">
                <a href="{{ route('beranda') }}#rayon" class="bg-amber-400 text-blue-950 text-sm sm:text-base font-bold px-6 py-3 rounded-lg hover:bg-amber-300 transition">
                    Lihat Semua Rayon
                </a>
                @auth
                    <a href="{{ route('dashboard') }}" class="border border-white/40 text-white text-sm sm:text-base font-semibold px-6 py-3 rounded-lg hover:bg-white/10 transition">
                        Buka Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}" class="border border-white/40 text-white text-sm sm:text-base font-semibold px-6 py-3 rounded-lg hover:bg-white/10 transition">
                        Masuk Kader
                    </a>
                @endauth
            </div>
        </div>
    </section>

    <!-- Footer & Sekretariat -->
    <footer id="kontak" class="border-t border-slate-200 bg-slate-50 py-12 dark:border-white/10 dark:bg-white/[0.03]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col md:flex-row md:items-center justify-between gap-6 text-sm">
            <div class="space-y-1">
                <div class="text-base font-bold text-slate-900 dark:text-white">
                    {{ $rayon->nama_rayon }}
                </div>
                <p class="text-slate-600 dark:text-slate-400">
                    Sekretariat: {{ $rayon->sekretariat ?: ($komisariat?->sekretariat ?? 'Kabupaten Kudus, Jawa Tengah') }}
                    @if (! empty($rayon->kontak))
                        &bull; {{ $rayon->kontak }}
                    @endif
                    @if ($igUrl)
                        &bull; <a href="{{ $igUrl }}" target="_blank" rel="noopener noreferrer" class="text-blue-600 dark:text-blue-400 hover:underline font-medium">{{ '@' . ltrim($igHandle, '@') }}</a>
                    @endif
                </p>
            </div>
            <div class="text-slate-500 dark:text-slate-400">
                <a href="{{ route('beranda') }}" class="text-blue-600 dark:text-blue-400 font-semibold hover:underline">
                    &larr; Kembali ke {{ $namaKomisariat }}
                </a>
            </div>
        </div>
    </footer>

</body>
</html>
