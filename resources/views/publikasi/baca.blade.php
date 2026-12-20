@php
    use App\Models\ProfilKomisariat;
    use App\Models\Publikasi;
    use Illuminate\Support\Facades\Route;
    use Illuminate\Support\Facades\Storage;
    use Illuminate\Support\Str;

    $komisariat = $komisariat ?? ProfilKomisariat::utama();
    $namaKomisariat = $komisariat?->nama_komisariat ?? 'PMII Komisariat Sunan Kudus';
    $logoKomisariatPath = $komisariat?->logo;
    $hasLogo = filled($logoKomisariatPath) && Storage::disk('public')->exists($logoKomisariatPath);
    $logoKomisariatUrl = $hasLogo ? Storage::disk('public')->url($logoKomisariatPath) : null;

    $daftarUrl = Route::has('register') ? route('register') : (Route::has('login') ? route('login') : '#kontak');
    $masukUrl = Route::has('login') ? route('login') : '#kontak';
    $kembaliUrl = Route::has('berita.index') ? route('berita.index') : (Route::has('beranda') ? route('beranda') . '#publikasi' : '/');

    $isiArtikel = $publikasi->isi_konten ?? $publikasi->konten ?? $publikasi->isi ?? '';
    $isHtml = $isiArtikel !== strip_tags($isiArtikel);
    $estimasiBaca = max(1, (int) ceil(str_word_count(strip_tags($isiArtikel)) / 200));

    $gambarUtamaUrl = null;
    if (filled($publikasi->gambar_sampul) && Storage::disk('public')->exists($publikasi->gambar_sampul)) {
        $gambarUtamaUrl = Storage::disk('public')->url($publikasi->gambar_sampul);
    } elseif (filled($publikasi->gambar_sampul)) {
        $gambarUtamaUrl = asset('storage/' . ltrim($publikasi->gambar_sampul, '/'));
    }

    $terkait = $terkait ?? Publikasi::with(['penulis', 'rayon'])
        ->where('status_publikasi', 'Terbit')
        ->where('id', '!=', $publikasi->id)
        ->latest()
        ->take(3)
        ->get();

    $shareUrl = urlencode(url()->current());
    $shareTitle = urlencode($publikasi->judul . ' — ' . $namaKomisariat);
    $shareWaText = urlencode($publikasi->judul . "\n" . url()->current());
@endphp

<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $publikasi->judul }} — {{ $namaKomisariat }}</title>

    @if ($logoKomisariatUrl)
        <link rel="icon" href="{{ $logoKomisariatUrl }}">
        <link rel="shortcut icon" href="{{ $logoKomisariatUrl }}">
        <link rel="apple-touch-icon" href="{{ $logoKomisariatUrl }}">
    @endif

    <meta property="og:type" content="article">
    <meta property="og:title" content="{{ $publikasi->judul }}">
    <meta property="og:description" content="{{ Str::limit(filled($publikasi->ringkasan) ? $publikasi->ringkasan : preg_replace('/\s+/', ' ', trim(strip_tags($isiArtikel))), 160) }}">
    <meta property="og:url" content="{{ url()->current() }}">
    @if ($gambarUtamaUrl)
        <meta property="og:image" content="{{ $gambarUtamaUrl }}">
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
        :show-scroll-progress="true"
    />

    <!-- Bar Navigasi Kembali & Cakupan -->
    <div class="border-b border-slate-200/80 bg-white/80 dark:border-white/10 dark:bg-[#060c24]/80">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 h-12 flex items-center justify-between gap-4 text-xs">
            <a href="{{ $kembaliUrl }}" class="inline-flex items-center gap-1.5 font-bold text-blue-700 hover:text-blue-800 dark:text-amber-300 dark:hover:text-amber-200 transition">
                <span>&larr;</span>
                <span>Kembali ke Daftar Berita</span>
            </a>

            <div class="flex items-center gap-2 text-slate-500 dark:text-slate-400">
                <span>{{ $estimasiBaca }} menit baca</span>
                @if ($publikasi->rayon && Route::has('rayon.show'))
                    <span class="hidden sm:inline">&bull;</span>
                    <a href="{{ route('rayon.show', $publikasi->rayon->slug) }}" class="hidden sm:inline-flex items-center rounded-full bg-slate-100 dark:bg-white/10 px-2.5 py-0.5 font-semibold text-slate-700 dark:text-slate-200 hover:bg-blue-50 dark:hover:bg-blue-500/20 transition">
                        {{ $publikasi->rayon->nama_rayon }}
                    </a>
                @endif
            </div>
        </div>
    </div>

    <!-- Konten Artikel Utama -->
    <main class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
        <article class="rounded-2xl bg-white dark:bg-white/[0.03] border border-slate-200/90 dark:border-white/10 shadow-sm overflow-hidden">
            <!-- Header Artikel -->
            <div class="p-6 sm:p-10 pb-5 space-y-4">
                <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                    <span class="rounded-md bg-blue-700 px-2.5 py-1 font-bold text-white dark:bg-blue-500/20 dark:text-amber-300">
                        {{ $publikasi->kategori ?? 'Kajian' }}
                    </span>
                    <span class="text-slate-500 dark:text-slate-400">
                        {{ $publikasi->rayon?->nama_rayon ?? $namaKomisariat }}
                    </span>
                    <span class="text-slate-300 dark:text-slate-600">&bull;</span>
                    <span class="text-slate-500 dark:text-slate-400">
                        {{ $publikasi->created_at?->translatedFormat('d F Y') }}
                    </span>
                </div>

                <h1 class="text-2xl sm:text-4xl font-extrabold text-slate-900 dark:text-white leading-tight tracking-tight">
                    {{ $publikasi->judul }}
                </h1>

                <div class="pt-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-t border-slate-100 dark:border-white/10 text-xs text-slate-600 dark:text-slate-400">
                    <div class="flex items-center gap-2.5">
                        <div class="h-8 w-8 rounded-full bg-blue-100 dark:bg-blue-500/20 text-blue-800 dark:text-amber-300 font-extrabold flex items-center justify-center shrink-0">
                            {{ Str::upper(Str::substr($publikasi->penulis?->name ?? 'KP', 0, 2)) }}
                        </div>
                        <div>
                            <div class="font-bold text-slate-900 dark:text-white">
                                {{ $publikasi->penulis?->name ?? 'Kader PMII' }}
                            </div>
                            <div class="text-[11px] text-slate-500 dark:text-slate-400">
                                {{ $publikasi->rayon?->nama_rayon ?? $namaKomisariat }}
                            </div>
                        </div>
                    </div>

                    @if (! empty($publikasi->sumber))
                        <div class="text-[11px] text-slate-500 dark:text-slate-400 truncate max-w-xs sm:max-w-sm">
                            Sumber: <span class="font-medium text-slate-700 dark:text-slate-300">{{ $publikasi->sumber }}</span>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Thumbnail Sampul Artikel -->
            <div class="px-6 sm:px-10">
                <div class="aspect-[16/9] w-full overflow-hidden rounded-xl border border-slate-200/80 dark:border-white/10 bg-slate-100 dark:bg-white/5">
                    @if ($gambarUtamaUrl)
                        <img src="{{ $gambarUtamaUrl }}"
                             alt="{{ $publikasi->judul }}"
                             class="h-full w-full object-cover">
                    @else
                        <div class="h-full w-full bg-gradient-to-br from-blue-900 via-blue-800 to-indigo-950 flex flex-col items-center justify-center p-6 text-center text-white">
                            <span class="text-xs font-bold uppercase tracking-widest text-amber-300">
                                {{ $publikasi->kategori ?? 'Publikasi Kader' }}
                            </span>
                            <span class="mt-2 text-lg sm:text-xl font-extrabold max-w-lg line-clamp-2">
                                {{ $publikasi->judul }}
                            </span>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Isi Artikel & Bagikan -->
            <div class="p-6 sm:p-10 pt-6 space-y-6">
                @if (! empty($publikasi->ringkasan))
                    <blockquote class="p-4 sm:p-5 rounded-xl bg-blue-50/80 dark:bg-blue-500/10 border-l-4 border-blue-700 dark:border-amber-400 text-sm sm:text-base font-medium text-slate-800 dark:text-slate-200 italic leading-relaxed">
                        {{ $publikasi->ringkasan }}
                    </blockquote>
                @endif

                <div class="text-base sm:text-[17px] text-slate-800 dark:text-slate-200 leading-8 space-y-4">
                    @if ($isHtml)
                        {!! $isiArtikel !!}
                    @else
                        <div class="whitespace-pre-line">{{ $isiArtikel }}</div>
                    @endif
                </div>

                @if ($publikasi->status_publikasi === 'Ditolak' && filled($publikasi->catatan_reviewer))
                    <div class="p-4 rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-400/30 text-xs sm:text-sm text-amber-950 dark:text-amber-200">
                        <strong class="font-bold">Catatan Reviewer:</strong> {{ $publikasi->catatan_reviewer }}
                    </div>
                @endif

                <!-- Bar Share Media Sosial & Salin Tautan -->
                <div class="pt-6 border-t border-slate-200/80 dark:border-white/10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="space-y-1">
                        <div class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">
                            Bagikan Tulisan Ini
                        </div>
                        <div class="text-[11px] text-slate-500 dark:text-slate-400">
                            Diterbitkan oleh {{ $namaKomisariat }}
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                        <a href="https://wa.me/?text={{ $shareWaText }}"
                           target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white px-3.5 py-2 transition">
                            WhatsApp
                        </a>

                        <a href="https://www.facebook.com/sharer/sharer.php?u={{ $shareUrl }}"
                           target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center gap-1.5 rounded-xl bg-blue-700 hover:bg-blue-800 text-white px-3.5 py-2 transition">
                            Facebook
                        </a>

                        <a href="https://twitter.com/intent/tweet?url={{ $shareUrl }}&text={{ $shareTitle }}"
                           target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white dark:bg-white/10 dark:hover:bg-white/20 px-3.5 py-2 transition">
                            X / Twitter
                        </a>

                        <a href="https://t.me/share/url?url={{ $shareUrl }}&text={{ $shareTitle }}"
                           target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white px-3.5 py-2 transition">
                            Telegram
                        </a>

                        <button type="button"
                                onclick="salinTautanArtikel(this)"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-white/5 hover:bg-slate-100 dark:hover:bg-white/10 text-slate-800 dark:text-white px-3.5 py-2 transition cursor-pointer">
                            <span data-label>Salin Tautan</span>
                        </button>
                    </div>
                </div>
            </div>
        </article>

        <!-- Tulisan Lainnya (Dengan Thumbnail) -->
        @if ($terkait->isNotEmpty())
            <section class="mt-12 space-y-5">
                <div class="flex items-center justify-between border-b border-slate-200 dark:border-white/10 pb-3">
                    <h2 class="text-lg font-extrabold text-slate-900 dark:text-white">Tulisan Lainnya</h2>
                    <a href="{{ $kembaliUrl }}" class="text-xs font-bold text-blue-700 dark:text-amber-300 hover:underline">
                        Lihat Semua &rarr;
                    </a>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    @foreach ($terkait as $item)
                        @php
                            $itemImg = null;
                            if (filled($item->gambar_sampul) && Storage::disk('public')->exists($item->gambar_sampul)) {
                                $itemImg = Storage::disk('public')->url($item->gambar_sampul);
                            } elseif (filled($item->gambar_sampul)) {
                                $itemImg = asset('storage/' . ltrim($item->gambar_sampul, '/'));
                            }
                            $itemUrl = Route::has('publikasi.baca') ? route('publikasi.baca', $item->slug) : '#';
                        @endphp
                        <article class="group rounded-2xl bg-white dark:bg-white/[0.03] border border-slate-200/90 dark:border-white/10 overflow-hidden hover:border-blue-500/60 transition flex flex-col justify-between">
                            <div>
                                <a href="{{ $itemUrl }}" class="block aspect-[16/10] bg-slate-100 dark:bg-white/10 overflow-hidden">
                                    @if ($itemImg)
                                        <img src="{{ $itemImg }}" alt="{{ $item->judul }}" class="h-full w-full object-cover group-hover:scale-105 transition duration-300">
                                    @else
                                        <div class="h-full w-full bg-gradient-to-br from-blue-800 via-blue-700 to-indigo-950 flex items-center justify-center p-3 text-center">
                                            <span class="text-[11px] font-bold uppercase tracking-wider text-amber-300">
                                                {{ $item->kategori ?? 'Publikasi' }}
                                            </span>
                                        </div>
                                    @endif
                                </a>

                                <div class="p-4 space-y-1.5">
                                    <div class="text-[11px] font-bold text-blue-700 dark:text-amber-300">
                                        {{ $item->kategori ?? 'Publikasi' }}
                                    </div>
                                    <h3 class="text-sm font-extrabold text-slate-900 dark:text-white line-clamp-2 leading-snug">
                                        <a href="{{ $itemUrl }}" class="hover:text-blue-700 dark:hover:text-blue-300 transition">
                                            {{ $item->judul }}
                                        </a>
                                    </h3>
                                </div>
                            </div>

                            <div class="px-4 py-2.5 border-t border-slate-100 dark:border-white/10 text-[11px] text-slate-500 dark:text-slate-400 flex items-center justify-between">
                                <span class="truncate">{{ $item->penulis?->name ?? 'Redaksi' }}</span>
                                <span class="shrink-0">{{ $item->created_at?->translatedFormat('d M Y') }}</span>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    </main>

    <!-- Footer Ringkas -->
    <footer id="kontak" class="bg-slate-950 text-slate-300 border-t border-white/10 mt-10">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-400">
            <span>&copy; {{ date('Y') }} {{ $namaKomisariat }}. Seluruh hak cipta dilindungi.</span>
            <span>Dzikir &bull; Fikir &bull; Amal Shaleh</span>
        </div>
    </footer>

    <script>
        function salinTautanArtikel(btn) {
            var url = window.location.href;
            var label = btn ? btn.querySelector('[data-label]') : null;

            function setCopied() {
                if (label) {
                    var asal = label.textContent;
                    label.textContent = 'Tautan Disalin!';
                    setTimeout(function () {
                        label.textContent = asal;
                    }, 2000);
                }
            }

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(url).then(setCopied).catch(function () {
                    fallbackCopy(url, setCopied);
                });
            } else {
                fallbackCopy(url, setCopied);
            }
        }

        function fallbackCopy(text, cb) {
            var input = document.createElement('input');
            input.value = text;
            document.body.appendChild(input);
            input.select();
            try {
                document.execCommand('copy');
                if (cb) cb();
            } catch (e) {}
            document.body.removeChild(input);
        }
    </script>
</body>
</html>
