@php
    use Illuminate\Support\Facades\Route;
    use Illuminate\Support\Facades\Storage;

    $komisariat = $komisariat ?? null;
    $daftarRayon = $daftarRayon ?? collect();
    $pengurusRayon = $pengurusRayon ?? collect();
    $ringkasan = $ringkasan ?? [];

    $namaKomisariat = $komisariat?->nama_komisariat ?? 'PMII Komisariat Sunan Kudus';
    $logoKomisariatPath = $komisariat?->logo;
    $hasLogo = filled($logoKomisariatPath) && Storage::disk('public')->exists($logoKomisariatPath);
    $logoKomisariatUrl = $hasLogo ? Storage::disk('public')->url($logoKomisariatPath) : null;

    $bannerPath = $komisariat?->banner;
    $hasBanner = filled($bannerPath) && Storage::disk('public')->exists($bannerPath);
    $bannerUrl = $hasBanner ? Storage::disk('public')->url($bannerPath) : null;

    $daftarUrl = Route::has('register') ? route('register') : (Route::has('login') ? route('login') : '#kontak');
    $masukUrl = Route::has('login') ? route('login') : '#kontak';

    $jumlahRayon = (int) ($ringkasan['jumlah_rayon'] ?? $daftarRayon->count());
    $totalAnggota = (int) ($ringkasan['total_anggota'] ?? 0);
    $totalPublikasi = (int) ($ringkasan['total_publikasi'] ?? 0);
@endphp

<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil &amp; Kepengurusan — {{ $namaKomisariat }}</title>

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

    <!-- 1. Header Profil Organisasi -->
    <section class="relative overflow-hidden border-b border-slate-200/80 bg-white dark:border-white/10 dark:bg-[#060c24]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 lg:py-16">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                <div class="lg:col-span-7 space-y-4">
                    <div class="inline-flex items-center gap-2 rounded-full bg-blue-50 border border-blue-200/70 px-3.5 py-1 text-xs font-semibold text-blue-800 dark:bg-blue-500/15 dark:border-blue-400/20 dark:text-amber-300">
                        <span>Profil Organisasi</span>
                        @if ($komisariat?->periode)
                            <span>&bull; Periode {{ $komisariat->periode }}</span>
                        @endif
                    </div>

                    <h1 class="text-3xl sm:text-4xl lg:text-[2.65rem] font-extrabold tracking-tight text-slate-900 dark:text-white leading-tight">
                        {{ $namaKomisariat }}
                    </h1>

                    <p class="text-sm sm:text-base text-slate-600 dark:text-slate-400 leading-relaxed max-w-2xl">
                        {{ $komisariat?->deskripsi ?? $komisariat?->deskripsi_singkat ?? 'Wadah kaderisasi mahasiswa Islam berhaluan Ahlussunnah wal Jama’ah an-Nahdliyah yang memadukan kedalaman spiritualitas, nalar kritis intelektual, dan khidmat sosial kemasyarakatan.' }}
                    </p>

                    <div class="flex flex-wrap gap-2 pt-2 text-xs font-medium">
                        <a href="#sejarah" class="rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2 text-slate-700 hover:border-blue-500/50 dark:border-white/10 dark:bg-white/5 dark:text-slate-300 transition">
                            Sejarah &amp; Identitas
                        </a>
                        <a href="#visi-misi" class="rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2 text-slate-700 hover:border-blue-500/50 dark:border-white/10 dark:bg-white/5 dark:text-slate-300 transition">
                            Visi &amp; Misi
                        </a>
                        <a href="#pengurus" class="rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2 text-slate-700 hover:border-blue-500/50 dark:border-white/10 dark:bg-white/5 dark:text-slate-300 transition">
                            Susunan Pengurus
                        </a>
                        <a href="#rayon-aktif" class="rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2 text-slate-700 hover:border-blue-500/50 dark:border-white/10 dark:bg-white/5 dark:text-slate-300 transition">
                            Rayon Aktif
                        </a>
                    </div>
                </div>

                <div class="lg:col-span-5">
                    <div class="rounded-3xl bg-gradient-to-br from-blue-900 via-blue-800 to-indigo-950 text-white p-6 sm:p-8 shadow-md border border-blue-700/40 dark:border-white/10 space-y-6">
                        @if ($bannerUrl)
                            <div class="aspect-[16/9] rounded-2xl overflow-hidden border border-white/15">
                                <img src="{{ $bannerUrl }}" alt="Banner {{ $namaKomisariat }}" class="w-full h-full object-cover">
                            </div>
                        @endif

                        <div class="grid grid-cols-3 gap-3 text-center divide-x divide-white/15">
                            <div class="px-2">
                                <div class="text-2xl sm:text-3xl font-extrabold text-amber-300">{{ number_format($jumlahRayon) }}</div>
                                <div class="text-[11px] text-blue-100 mt-0.5">Rayon Aktif</div>
                            </div>
                            <div class="px-2">
                                <div class="text-2xl sm:text-3xl font-extrabold text-white">{{ number_format($totalAnggota) }}</div>
                                <div class="text-[11px] text-blue-100 mt-0.5">Kader Terdata</div>
                            </div>
                            <div class="px-2">
                                <div class="text-2xl sm:text-3xl font-extrabold text-white">{{ number_format($totalPublikasi) }}</div>
                                <div class="text-[11px] text-blue-100 mt-0.5">Karya Terbit</div>
                            </div>
                        </div>

                        <div class="pt-4 border-t border-white/15 text-xs text-blue-100/90 space-y-1">
                            <div><span class="font-semibold text-white">Sekretariat:</span> {{ $komisariat?->sekretariat ?? 'Kabupaten Kudus, Jawa Tengah' }}</div>
                            @if ($komisariat?->email_resmi)
                                <div><span class="font-semibold text-white">Email:</span> {{ $komisariat->email_resmi }}</div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 2. Sejarah & Visi Misi -->
    <section id="sejarah" class="py-14 lg:py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-8">
            <div class="lg:col-span-6 rounded-2xl bg-white dark:bg-white/[0.03] border border-slate-200/90 dark:border-white/10 p-6 sm:p-8 space-y-4">
                <span class="text-xs font-bold uppercase tracking-widest text-blue-700 dark:text-blue-400">Sejarah &amp; Haluan</span>
                <h2 class="text-2xl font-extrabold text-slate-900 dark:text-white">Jejak Pergerakan &amp; Nilai Dasar</h2>
                <p class="text-sm text-slate-600 dark:text-slate-400 leading-relaxed whitespace-pre-line">
                    {{ $komisariat?->sejarah_singkat ?? 'Pergerakan Mahasiswa Islam Indonesia (PMII) lahir sebagai ikhtiar meneguhkan peran mahasiswa Islam yang berilmu, berbudi luhur, dan berkomitmen menjaga keislaman, keindonesiaan, serta keilmuan berlandaskan Ahlussunnah wal Jama’ah.' }}
                </p>
                <div class="pt-2 flex flex-wrap gap-2 text-xs font-semibold text-blue-800 dark:text-amber-300">
                    <span class="rounded-full bg-blue-50 dark:bg-blue-500/15 px-3 py-1">Dzikir &bull; Fikir &bull; Amal Shaleh</span>
                    <span class="rounded-full bg-blue-50 dark:bg-blue-500/15 px-3 py-1">Aswaja an-Nahdliyah</span>
                </div>
            </div>

            <div id="visi-misi" class="lg:col-span-6 rounded-2xl bg-white dark:bg-white/[0.03] border border-slate-200/90 dark:border-white/10 p-6 sm:p-8 space-y-5">
                <div>
                    <span class="text-xs font-bold uppercase tracking-widest text-blue-700 dark:text-blue-400">Arah Gerak</span>
                    <h2 class="text-2xl font-extrabold text-slate-900 dark:text-white mt-1">Visi &amp; Misi Organisasi</h2>
                </div>

                <div class="space-y-2">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Visi</h3>
                    <p class="text-sm text-slate-600 dark:text-slate-400 leading-relaxed whitespace-pre-line">
                        {{ $komisariat?->visi ?? 'Terwujudnya pribadi muslim Indonesia yang bertaqwa kepada Allah SWT, berbudi luhur, berilmu, cakap dan bertanggung jawab dalam mengamalkan ilmunya.' }}
                    </p>
                </div>

                <div class="space-y-2 pt-3 border-t border-slate-100 dark:border-white/10">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Misi</h3>
                    <p class="text-sm text-slate-600 dark:text-slate-400 leading-relaxed whitespace-pre-line">
                        {{ $komisariat?->misi ?? $komisariat?->visi_misi ?? "1. Mengembangkan sistem kaderisasi yang terukur, berjenjang, dan berkelanjutan.\n2. Menghidupkan tradisi kajian kritis, riset, dan literasi kader.\n3. Memperkuat khidmat sosial, advokasi, dan jejaring kemasyarakatan." }}
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- 3. Susunan Pengurus -->
    <section id="pengurus" class="border-y border-slate-200/80 bg-white py-14 lg:py-16 dark:border-white/10 dark:bg-white/[0.02]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                <div class="space-y-1">
                    <span class="text-xs font-bold uppercase tracking-widest text-blue-700 dark:text-blue-400">Struktur Kepengurusan</span>
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight">
                        Susunan Pengurus &amp; Pimpinan
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-400">
                        Pimpinan komisariat serta jajaran kepengurusan rayon yang menjalankan roda organisasi.
                    </p>
                </div>
                @if ($komisariat?->periode)
                    <span class="inline-flex items-center rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-1.5 text-xs font-semibold text-slate-700 dark:border-white/10 dark:bg-white/5 dark:text-slate-300">
                        Masa Khidmat: {{ $komisariat->periode }}
                    </span>
                @endif
            </div>

            <!-- Pimpinan Inti Komisariat -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div class="rounded-2xl bg-[#f8fafc] dark:bg-white/5 border border-slate-200/90 dark:border-white/10 p-5 flex items-center gap-4">
                    <div class="h-12 w-12 rounded-xl bg-blue-700 text-white font-extrabold text-sm flex items-center justify-center shrink-0">
                        KT
                    </div>
                    <div>
                        <div class="text-xs font-semibold uppercase tracking-wider text-blue-700 dark:text-amber-300">Ketua Komisariat</div>
                        <div class="text-base font-bold text-slate-900 dark:text-white mt-0.5">
                            {{ $komisariat?->ketua_nama ?? 'Pengurus Komisariat' }}
                        </div>
                        <div class="text-xs text-slate-500 dark:text-slate-400">{{ $namaKomisariat }}</div>
                    </div>
                </div>

                <div class="rounded-2xl bg-[#f8fafc] dark:bg-white/5 border border-slate-200/90 dark:border-white/10 p-5 flex items-center gap-4">
                    <div class="h-12 w-12 rounded-xl bg-blue-50 dark:bg-blue-500/15 text-blue-700 dark:text-amber-300 border border-blue-200/70 dark:border-blue-400/20 font-extrabold text-sm flex items-center justify-center shrink-0">
                        SK
                    </div>
                    <div>
                        <div class="text-xs font-semibold uppercase tracking-wider text-blue-700 dark:text-amber-300">Sekretaris Komisariat</div>
                        <div class="text-base font-bold text-slate-900 dark:text-white mt-0.5">
                            {{ $komisariat?->sekretaris_nama ?? 'Sekretariat Komisariat' }}
                        </div>
                        <div class="text-xs text-slate-500 dark:text-slate-400">{{ $namaKomisariat }}</div>
                    </div>
                </div>
            </div>

            <!-- Daftar Pengurus dari KepengurusanRayon jika tersedia, atau Pimpinan Tiap Rayon -->
            @if ($pengurusRayon->isNotEmpty())
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach ($pengurusRayon as $pengurus)
                        @php
                            $namaPengurus = $pengurus->nama_pengurus
                                ?? $pengurus->nama
                                ?? $pengurus->profilAnggota?->user?->name
                                ?? $pengurus->profilAnggota?->nama_lengkap
                                ?? $pengurus->anggota?->user?->name
                                ?? $pengurus->anggota?->nama_lengkap
                                ?? $pengurus->user?->name
                                ?? 'Pengurus';
                            $jabatanPengurus = $pengurus->jabatan ?? $pengurus->posisi ?? 'Pengurus';
                            $asalRayon = $pengurus->rayon?->nama_rayon ?? $namaKomisariat;
                        @endphp
                        <div class="rounded-2xl bg-[#f8fafc] dark:bg-white/5 border border-slate-200/80 dark:border-white/10 p-4 space-y-1">
                            <div class="text-xs font-semibold text-blue-700 dark:text-amber-300">{{ $jabatanPengurus }}</div>
                            <div class="text-sm font-bold text-slate-900 dark:text-white">{{ $namaPengurus }}</div>
                            <div class="text-xs text-slate-500 dark:text-slate-400">{{ $asalRayon }}</div>
                        </div>
                    @endforeach
                </div>
            @elseif ($daftarRayon->isNotEmpty())
                <div class="space-y-3">
                    <h3 class="text-sm font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">
                        Pimpinan Kepengurusan Rayon
                    </h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        @foreach ($daftarRayon as $rayon)
                            <div class="rounded-2xl bg-[#f8fafc] dark:bg-white/5 border border-slate-200/80 dark:border-white/10 p-4 space-y-1.5">
                                <div class="text-sm font-bold text-slate-900 dark:text-white">{{ $rayon->nama_rayon }}</div>
                                <div class="text-xs text-slate-600 dark:text-slate-400">
                                    Ketua: <span class="font-semibold text-slate-800 dark:text-slate-200">{{ $rayon->ketua_nama ?? '-' }}</span>
                                </div>
                                <div class="text-xs text-slate-600 dark:text-slate-400">
                                    Sekretaris: <span class="font-semibold text-slate-800 dark:text-slate-200">{{ $rayon->sekretaris_nama ?? '-' }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </section>

    <!-- 4. Rayon Aktif -->
    <section id="rayon-aktif" class="py-14 lg:py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <span class="text-xs font-bold uppercase tracking-widest text-blue-700 dark:text-blue-400">Jaringan Struktural</span>
                    <h2 class="text-2xl font-extrabold text-slate-900 dark:text-white mt-0.5">Rayon di Bawah Komisariat</h2>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @forelse ($daftarRayon as $rayon)
                    @php
                        $rayonHref = Route::has('rayon.show') ? route('rayon.show', $rayon->slug) : '#rayon-aktif';
                    @endphp
                    <a href="{{ $rayonHref }}" class="rounded-2xl bg-white dark:bg-white/[0.03] border border-slate-200/90 dark:border-white/10 p-5 hover:border-blue-500/70 transition flex items-center justify-between gap-4">
                        <div class="min-w-0">
                            <div class="text-base font-bold text-slate-900 dark:text-white truncate">{{ $rayon->nama_rayon }}</div>
                            <div class="text-xs text-slate-500 dark:text-slate-400 truncate mt-0.5">
                                {{ $rayon->fakultas ?? 'Lingkungan Kampus' }}
                            </div>
                        </div>
                        <span class="text-xs font-semibold text-blue-700 dark:text-amber-300 shrink-0">Profil &rarr;</span>
                    </a>
                @empty
                    <div class="col-span-full rounded-2xl bg-white dark:bg-white/5 border border-slate-200/90 dark:border-white/10 p-6 text-center text-sm text-slate-500 dark:text-slate-400">
                        Belum ada data rayon aktif.
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    <!-- Footer Ringkas -->
    <footer id="kontak" class="bg-slate-950 text-slate-300 border-t border-white/10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-400">
            <span>&copy; {{ date('Y') }} {{ $namaKomisariat }}. Seluruh hak cipta dilindungi.</span>
            <span>Dzikir &bull; Fikir &bull; Amal Shaleh</span>
        </div>
    </footer>

</body>
</html>
