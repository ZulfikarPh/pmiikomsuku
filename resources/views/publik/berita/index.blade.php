@php
    use Illuminate\Support\Facades\Route;
    use Illuminate\Support\Facades\Storage;
    use Illuminate\Support\Str;

    $komisariat = $komisariat ?? null;
    $daftarRayon = $daftarRayon ?? collect();
    $beritaUtama = $beritaUtama ?? null;
    $beritaSorotan = $beritaSorotan ?? collect();
    $daftarBerita = $daftarBerita ?? collect();
    $beritaTerpopuler = $beritaTerpopuler ?? collect();
    $kategoriList = $kategoriList ?? collect();

    $namaKomisariat = $komisariat?->nama_komisariat ?? 'PMII Komisariat Sunan Kudus';
    $logoKomisariatPath = $komisariat?->logo;
    $hasLogo = filled($logoKomisariatPath) && Storage::disk('public')->exists($logoKomisariatPath);
    $logoKomisariatUrl = $hasLogo ? Storage::disk('public')->url($logoKomisariatPath) : null;

    $daftarUrl = Route::has('register') ? route('register') : (Route::has('login') ? route('login') : '#kontak');
    $masukUrl = Route::has('login') ? route('login') : '#kontak';

    $bacaUrl = function ($post) {
        return Route::has('publikasi.baca') ? route('publikasi.baca', $post->slug) : '#';
    };

    $gambarUrl = function ($post) {
        if (filled($post?->gambar_sampul) && Storage::disk('public')->exists($post->gambar_sampul)) {
            return Storage::disk('public')->url($post->gambar_sampul);
        }
        return null;
    };

    $cuplikan = function ($post, int $limit = 140) {
        if (filled($post?->ringkasan)) {
            return Str::limit($post->ringkasan, $limit);
        }
        $teks = strip_tags((string) ($post?->isi_konten ?? $post?->konten ?? $post?->isi ?? ''));
        return Str::limit(preg_replace('/\s+/', ' ', trim($teks)), $limit);
    };

    $sorotanUtama = $beritaSorotan->take(2);
    $sorotanSamping = $beritaSorotan->slice(2)->take(4);
    if ($beritaSorotan->count() <= 4) {
        $sorotanUtama = collect();
        $sorotanSamping = $beritaSorotan->take(4);
    }
@endphp

<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Berita &amp; Artikel — {{ $namaKomisariat }}</title>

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
    </style>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#f8fafc] text-slate-900 antialiased selection:bg-amber-200 selection:text-blue-950 dark:bg-[#040818] dark:text-slate-200 transition-colors">

    <x-navbar-publik
        :nama-komisariat="$namaKomisariat"
        :logo-komisariat-url="$logoKomisariatUrl"
        :masuk-url="$masukUrl"
        :daftar-url="$daftarUrl"
        :show-scroll-progress="false"
    />

    <!-- Breaking / Headline Ticker Bar (Gaya TailNews) -->
    @if ($beritaUtama || $beritaTerpopuler->isNotEmpty())
        @php
            $tickerPost = $beritaUtama ?? $beritaTerpopuler->first();
        @endphp
        <div class="border-b border-slate-200/80 bg-slate-100/90 dark:border-white/10 dark:bg-[#070f2e]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-2.5 flex items-center gap-3 text-xs">
                <span class="shrink-0 inline-flex items-center gap-1.5 rounded bg-blue-700 px-2.5 py-1 font-bold uppercase tracking-wider text-white dark:bg-amber-400 dark:text-slate-950">
                    <span class="h-1.5 w-1.5 rounded-full bg-amber-300 dark:bg-blue-950 animate-pulse"></span>
                    Terkini
                </span>
                <p class="truncate text-slate-700 dark:text-slate-300">
                    <a href="{{ $bacaUrl($tickerPost) }}" class="font-semibold hover:text-blue-700 dark:hover:text-amber-300 transition">
                        {{ $tickerPost->judul }}
                    </a>
                </p>
                <span class="hidden sm:inline shrink-0 ml-auto text-[11px] text-slate-500 dark:text-slate-400">
                    {{ now()->translatedFormat('l, d F Y') }}
                </span>
            </div>
        </div>
    @endif

    <!-- Header Portal, Pencarian & Filter Kategori -->
    <section class="border-b border-slate-200/80 bg-white dark:border-white/10 dark:bg-[#060c24]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-7 lg:py-9 space-y-6">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
                <div class="space-y-1.5">
                    <div class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-widest text-blue-700 dark:text-amber-300">
                        <span class="h-2 w-2 rounded-full bg-blue-700 dark:bg-amber-300"></span>
                        <span>Portal Berita &amp; Majalah Kader</span>
                    </div>
                    <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight text-slate-900 dark:text-white">
                        Warta &amp; Kajian {{ $namaKomisariat }}
                    </h1>
                    <p class="text-sm text-slate-600 dark:text-slate-400">
                        Liputan agenda pergerakan, opini intelektual, resensi, dan kabar rayon secara terkurasi.
                    </p>
                </div>

                <!-- Form Pencarian & Filter -->
                <form method="GET" action="{{ route('berita.index') }}" class="flex flex-wrap items-center gap-2.5">
                    <input type="text"
                           name="cari"
                           value="{{ request('cari') }}"
                           placeholder="Cari judul, topik, atau penulis..."
                           class="w-full sm:w-60 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-600 focus:bg-white focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-white">

                    <select name="kategori"
                            class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700 focus:border-blue-600 focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-slate-200">
                        <option value="">Semua Kategori</option>
                        @foreach ($kategoriList as $kat)
                            <option value="{{ $kat }}" @selected(request('kategori') === $kat)>{{ $kat }}</option>
                        @endforeach
                    </select>

                    <select name="rayon_id"
                            class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700 focus:border-blue-600 focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-slate-200">
                        <option value="">Semua Cakupan</option>
                        <option value="komisariat" @selected(request('rayon_id') === 'komisariat')>Komisariat</option>
                        @foreach ($daftarRayon as $r)
                            <option value="{{ $r->id }}" @selected((string) request('rayon_id') === (string) $r->id)>{{ $r->nama_rayon }}</option>
                        @endforeach
                    </select>

                    <button type="submit"
                            class="rounded-xl bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800 transition cursor-pointer">
                        Cari
                    </button>

                    @if (request()->hasAny(['cari', 'kategori', 'rayon_id']) && (request('cari') || request('kategori') || request('rayon_id')))
                        <a href="{{ route('berita.index') }}"
                           class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 dark:border-white/10 dark:text-slate-300 dark:hover:bg-white/10 transition">
                            Reset
                        </a>
                    @endif
                </form>
            </div>

            <!-- Bar Kategori Cepat -->
            @if ($kategoriList->isNotEmpty())
                <div class="flex items-center gap-2 overflow-x-auto pb-1 text-xs border-t border-slate-100 dark:border-white/10 pt-4">
                    <a href="{{ route('berita.index') }}"
                       class="shrink-0 rounded-full px-3.5 py-1.5 font-semibold transition {{ ! request('kategori') ? 'bg-blue-700 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200 dark:bg-white/5 dark:text-slate-300 dark:hover:bg-white/10' }}">
                        Semua Topik
                    </a>
                    @foreach ($kategoriList as $kat)
                        <a href="{{ route('berita.index', array_filter(['kategori' => $kat, 'cari' => request('cari'), 'rayon_id' => request('rayon_id')])) }}"
                           class="shrink-0 rounded-full px-3.5 py-1.5 font-semibold transition {{ request('kategori') === $kat ? 'bg-blue-700 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200 dark:bg-white/5 dark:text-slate-300 dark:hover:bg-white/10' }}">
                            {{ $kat }}
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <!-- Hero Editorial Grid (1 Headline Besar + 4 Sorotan Ringkas Gaya TailNews) -->
    @if ($beritaUtama)
        <section class="py-9">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                    @php
                        $utamaImg = $gambarUrl($beritaUtama);
                        $utamaLink = $bacaUrl($beritaUtama);
                    @endphp
                    <article class="lg:col-span-7 group relative rounded-2xl overflow-hidden bg-slate-900 text-white min-h-[350px] sm:min-h-[430px] flex flex-col justify-end border border-slate-200/80 dark:border-white/10 shadow-sm">
                        @if ($utamaImg)
                            <img src="{{ $utamaImg }}"
                                 alt="{{ $beritaUtama->judul }}"
                                 class="absolute inset-0 h-full w-full object-cover group-hover:scale-105 transition duration-500">
                        @else
                            <div class="absolute inset-0 bg-gradient-to-br from-blue-900 via-blue-800 to-slate-950"></div>
                        @endif
                        <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-950/65 to-transparent"></div>

                        <div class="relative p-6 sm:p-8 space-y-3">
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <span class="rounded-md bg-blue-600 px-2.5 py-1 font-bold text-white">
                                    {{ $beritaUtama->kategori ?? 'Berita Utama' }}
                                </span>
                                <span class="text-slate-200 font-medium">
                                    {{ $beritaUtama->rayon?->nama_rayon ?? $namaKomisariat }}
                                </span>
                                <span class="text-slate-400">&bull;</span>
                                <span class="text-slate-300">{{ $beritaUtama->created_at?->translatedFormat('d M Y') }}</span>
                            </div>

                            <h2 class="text-2xl sm:text-3xl font-extrabold leading-snug">
                                <a href="{{ $utamaLink }}" class="hover:text-amber-300 transition">
                                    {{ $beritaUtama->judul }}
                                </a>
                            </h2>

                            <p class="text-xs sm:text-sm text-slate-200/90 line-clamp-2 max-w-2xl">
                                {{ $cuplikan($beritaUtama, 175) }}
                            </p>

                            <div class="pt-1 flex items-center justify-between text-xs text-slate-300">
                                <span>Oleh <strong class="font-semibold text-white">{{ $beritaUtama->penulis?->name ?? 'Redaksi' }}</strong></span>
                                <a href="{{ $utamaLink }}" class="font-semibold text-amber-300 hover:underline">
                                    Baca Selengkapnya &rarr;
                                </a>
                            </div>
                        </div>
                    </article>

                    <!-- Kolom Kanan: 4 Berita Sorotan -->
                    <div class="lg:col-span-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-1 gap-4">
                        @foreach ($sorotanSamping as $sorotan)
                            @php
                                $sImg = $gambarUrl($sorotan);
                                $sLink = $bacaUrl($sorotan);
                            @endphp
                            <article class="group rounded-2xl bg-white dark:bg-white/[0.03] border border-slate-200/90 dark:border-white/10 p-3.5 flex items-center gap-3.5 hover:border-blue-500/60 transition">
                                <a href="{{ $sLink }}" class="h-20 w-24 rounded-xl overflow-hidden bg-slate-100 dark:bg-white/10 shrink-0 flex items-center justify-center">
                                    @if ($sImg)
                                        <img src="{{ $sImg }}" alt="{{ $sorotan->judul }}" class="h-full w-full object-cover group-hover:scale-105 transition duration-300">
                                    @else
                                        <span class="text-[10px] font-bold uppercase text-blue-700 dark:text-amber-300 px-1.5 text-center">
                                            {{ $sorotan->kategori ?? 'Berita' }}
                                        </span>
                                    @endif
                                </a>

                                <div class="min-w-0 space-y-1">
                                    <div class="flex items-center gap-1.5 text-[11px] text-slate-500 dark:text-slate-400">
                                        <span class="font-bold text-blue-700 dark:text-amber-300">{{ $sorotan->kategori ?? 'Warta' }}</span>
                                        <span>&bull;</span>
                                        <span>{{ $sorotan->created_at?->translatedFormat('d M Y') }}</span>
                                    </div>
                                    <h3 class="text-sm font-bold text-slate-900 dark:text-white leading-snug line-clamp-2">
                                        <a href="{{ $sLink }}" class="hover:text-blue-700 dark:hover:text-blue-300 transition">
                                            {{ $sorotan->judul }}
                                        </a>
                                    </h3>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>

                <!-- Strip 2 Kartu Sorotan Pilihan (Gaya TailNews) -->
                @if ($sorotanUtama->isNotEmpty())
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-2 border-t border-slate-200/80 dark:border-white/10">
                        @foreach ($sorotanUtama as $pilihan)
                            @php
                                $pilImg = $gambarUrl($pilihan);
                                $pilLink = $bacaUrl($pilihan);
                            @endphp
                            <article class="group rounded-2xl bg-white dark:bg-white/[0.03] border border-slate-200/90 dark:border-white/10 p-4 flex flex-col sm:flex-row gap-4 hover:border-blue-500/60 transition">
                                <a href="{{ $pilLink }}" class="aspect-[16/10] sm:w-44 sm:h-28 rounded-xl overflow-hidden bg-slate-100 dark:bg-white/10 shrink-0 flex items-center justify-center">
                                    @if ($pilImg)
                                        <img src="{{ $pilImg }}" alt="{{ $pilihan->judul }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                                    @else
                                        <span class="text-xs font-bold uppercase text-blue-700 dark:text-amber-300 px-2 text-center">
                                            {{ $pilihan->kategori ?? 'Sorotan' }}
                                        </span>
                                    @endif
                                </a>
                                <div class="min-w-0 flex flex-col justify-between space-y-1.5">
                                    <div class="space-y-1">
                                        <div class="flex items-center gap-2 text-[11px] text-slate-500 dark:text-slate-400">
                                            <span class="font-bold text-blue-700 dark:text-amber-300">{{ $pilihan->kategori ?? 'Kajian' }}</span>
                                            <span>&bull;</span>
                                            <span>{{ $pilihan->created_at?->translatedFormat('d M Y') }}</span>
                                        </div>
                                        <h3 class="text-base font-bold text-slate-900 dark:text-white leading-snug line-clamp-2">
                                            <a href="{{ $pilLink }}" class="hover:text-blue-700 dark:hover:text-blue-300 transition">
                                                {{ $pilihan->judul }}
                                            </a>
                                        </h3>
                                        <p class="text-xs text-slate-600 dark:text-slate-400 line-clamp-2">
                                            {{ $cuplikan($pilihan, 110) }}
                                        </p>
                                    </div>
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400">
                                        {{ $pilihan->rayon?->nama_rayon ?? $namaKomisariat }}
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    @endif

    <!-- Konten Utama + Sidebar (TailNews Layout) -->
    <section class="pb-16 pt-2">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <!-- Grid Artikel -->
            <div class="lg:col-span-8 space-y-6">
                <div class="flex items-center justify-between border-b border-slate-200 dark:border-white/10 pb-3">
                    <h2 class="text-lg font-extrabold text-slate-900 dark:text-white">
                        {{ $beritaUtama ? 'Artikel & Warta Lainnya' : 'Hasil Berita & Publikasi' }}
                    </h2>
                    <span class="text-xs text-slate-500 dark:text-slate-400">
                        {{ method_exists($daftarBerita, 'total') ? $daftarBerita->total() : $daftarBerita->count() }} tulisan
                    </span>
                </div>

                @if ($daftarBerita->count() > 0)
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                        @foreach ($daftarBerita as $post)
                            @php
                                $pImg = $gambarUrl($post);
                                $pLink = $bacaUrl($post);
                            @endphp
                            <article class="group rounded-2xl bg-white dark:bg-white/[0.03] border border-slate-200/90 dark:border-white/10 overflow-hidden hover:border-blue-500/60 transition flex flex-col justify-between">
                                <div>
                                    <a href="{{ $pLink }}" class="block aspect-[16/10] bg-slate-100 dark:bg-white/10 overflow-hidden">
                                        @if ($pImg)
                                            <img src="{{ $pImg }}" alt="{{ $post->judul }}" class="h-full w-full object-cover group-hover:scale-105 transition duration-300">
                                        @else
                                            <div class="h-full w-full bg-gradient-to-br from-blue-800 via-blue-700 to-indigo-950 flex items-center justify-center p-4 text-center">
                                                <span class="text-xs font-bold uppercase tracking-wider text-amber-300">
                                                    {{ $post->kategori ?? 'Publikasi Kader' }}
                                                </span>
                                            </div>
                                        @endif
                                    </a>

                                    <div class="p-5 space-y-2">
                                        <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                                            <span class="font-bold text-blue-700 dark:text-amber-300">{{ $post->kategori ?? 'Berita' }}</span>
                                            <span>&bull;</span>
                                            <span>{{ $post->created_at?->translatedFormat('d M Y') }}</span>
                                        </div>

                                        <h3 class="text-base font-bold text-slate-900 dark:text-white leading-snug line-clamp-2">
                                            <a href="{{ $pLink }}" class="hover:text-blue-700 dark:hover:text-blue-300 transition">
                                                {{ $post->judul }}
                                            </a>
                                        </h3>

                                        <p class="text-xs text-slate-600 dark:text-slate-400 line-clamp-3 leading-relaxed">
                                            {{ $cuplikan($post, 130) }}
                                        </p>
                                    </div>
                                </div>

                                <div class="px-5 py-3 border-t border-slate-100 dark:border-white/10 flex items-center justify-between text-xs text-slate-500 dark:text-slate-400">
                                    <span class="truncate font-medium text-slate-700 dark:text-slate-300">
                                        {{ $post->penulis?->name ?? 'Redaksi' }}
                                    </span>
                                    <a href="{{ $pLink }}" class="font-semibold text-blue-700 dark:text-amber-300 hover:underline shrink-0">
                                        Baca &rarr;
                                    </a>
                                </div>
                            </article>
                        @endforeach
                    </div>

                    @if (method_exists($daftarBerita, 'links'))
                        <div class="pt-4">
                            {{ $daftarBerita->links() }}
                        </div>
                    @endif
                @else
                    <div class="rounded-2xl bg-white dark:bg-white/[0.03] border border-slate-200/90 dark:border-white/10 p-10 text-center space-y-2">
                        <div class="text-base font-bold text-slate-900 dark:text-white">Tidak ada berita yang cocok</div>
                        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                            Coba ubah kata kunci pencarian atau reset filter kategori.
                        </p>
                    </div>
                @endif
            </div>

            <!-- Sidebar: Terbaru & Cakupan Rayon -->
            <aside class="lg:col-span-4 space-y-6 lg:sticky lg:top-20">
                <div class="rounded-2xl bg-white dark:bg-white/[0.03] border border-slate-200/90 dark:border-white/10 p-5 space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-100 dark:border-white/10 pb-2.5">
                        <h3 class="text-sm font-extrabold uppercase tracking-wider text-slate-900 dark:text-white">
                            Tulisan Terbaru
                        </h3>
                        <span class="text-[11px] font-semibold text-blue-700 dark:text-amber-300">Top {{ $beritaTerpopuler->take(5)->count() }}</span>
                    </div>
                    <div class="divide-y divide-slate-100 dark:divide-white/10">
                        @foreach ($beritaTerpopuler->take(5) as $i => $item)
                            <div class="py-3 first:pt-0 last:pb-0 flex items-start gap-3">
                                <span class="text-sm font-extrabold text-blue-700/70 dark:text-amber-300/80 w-5 shrink-0">
                                    0{{ $i + 1 }}
                                </span>
                                <div class="min-w-0 space-y-0.5">
                                    <a href="{{ $bacaUrl($item) }}" class="text-xs sm:text-sm font-bold text-slate-900 dark:text-white hover:text-blue-700 dark:hover:text-blue-300 line-clamp-2 transition">
                                        {{ $item->judul }}
                                    </a>
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400">
                                        {{ $item->rayon?->nama_rayon ?? $namaKomisariat }} &bull; {{ $item->created_at?->translatedFormat('d M Y') }}
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                @if ($daftarRayon->isNotEmpty())
                    <div class="rounded-2xl bg-white dark:bg-white/[0.03] border border-slate-200/90 dark:border-white/10 p-5 space-y-3">
                        <h3 class="text-sm font-extrabold uppercase tracking-wider text-slate-900 dark:text-white border-b border-slate-100 dark:border-white/10 pb-2.5">
                            Cakupan Rayon
                        </h3>
                        <div class="flex flex-wrap gap-1.5 text-xs">
                            <a href="{{ route('berita.index', array_filter(['rayon_id' => 'komisariat', 'kategori' => request('kategori'), 'cari' => request('cari')])) }}"
                               class="rounded-lg px-2.5 py-1.5 font-semibold transition {{ request('rayon_id') === 'komisariat' ? 'bg-blue-700 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200 dark:bg-white/5 dark:text-slate-300 dark:hover:bg-white/10' }}">
                                Komisariat
                            </a>
                            @foreach ($daftarRayon as $r)
                                <a href="{{ route('berita.index', array_filter(['rayon_id' => $r->id, 'kategori' => request('kategori'), 'cari' => request('cari')])) }}"
                                   class="rounded-lg px-2.5 py-1.5 font-semibold transition {{ (string) request('rayon_id') === (string) $r->id ? 'bg-blue-700 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200 dark:bg-white/5 dark:text-slate-300 dark:hover:bg-white/10' }}">
                                    {{ $r->nama_rayon }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </aside>
        </div>
    </section>

    <!-- Footer Ringkas -->
    <footer id="kontak" class="bg-slate-950 text-slate-300 border-t border-white/10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-400">
            <span>&copy; {{ date('Y') }} {{ $namaKomisariat }}. Seluruh hak cipta dilindungi.</span>
            <span>Dzikir &bull; Fikir &bull; Amal Shaleh</span>
        </div>
    </footer>

</body>
</html>
