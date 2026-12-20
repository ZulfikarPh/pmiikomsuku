@php
    use Carbon\Carbon;
    use Carbon\CarbonPeriod;
    use Illuminate\Support\Facades\Route;
    use Illuminate\Support\Facades\Storage;
    use Illuminate\Support\Str;

    $komisariat = $komisariat ?? null;
    $daftarRayon = $daftarRayon ?? collect();
    $daftarKegiatan = $daftarKegiatan ?? collect();
    $agendaMendatang = $agendaMendatang ?? collect();
    $kategoriList = $kategoriList ?? collect();

    $namaKomisariat = $komisariat?->nama_komisariat ?? 'PMII Komisariat Sunan Kudus';
    $logoKomisariatPath = $komisariat?->logo;
    $hasLogo = filled($logoKomisariatPath) && Storage::disk('public')->exists($logoKomisariatPath);
    $logoKomisariatUrl = $hasLogo ? Storage::disk('public')->url($logoKomisariatPath) : null;

    $daftarUrl = Route::has('register') ? route('register') : (Route::has('login') ? route('login') : '#kontak');
    $masukUrl = Route::has('login') ? route('login') : '#kontak';

    // Helper normalisasi field KegiatanKaderisasi agar tahan berbagai skema kolom
    $getJudul = function ($item) {
        return $item->judul_kegiatan ?? $item->nama_kegiatan ?? $item->judul ?? $item->nama ?? 'Agenda Kegiatan';
    };

    $getDeskripsi = function ($item) {
        return $item->deskripsi ?? $item->keterangan ?? $item->ringkasan ?? $item->catatan ?? '';
    };

    $getLokasi = function ($item) {
        return $item->lokasi ?? $item->tempat ?? $item->alamat_lokasi ?? 'Sekretariat / Lingkungan Kampus';
    };

    $getKategori = function ($item) {
        return $item->jenis_kegiatan ?? $item->kategori ?? $item->jenis ?? 'Agenda Organisasi';
    };

    $getStatus = function ($item) {
        return $item->status_kegiatan ?? $item->status ?? 'Terjadwal';
    };

    $getTanggalMulai = function ($item) {
        $raw = $item->tanggal_mulai ?? $item->tanggal ?? $item->tgl_mulai ?? $item->waktu_mulai ?? $item->created_at ?? null;
        if (! $raw) {
            return null;
        }
        try {
            return Carbon::parse($raw);
        } catch (\Throwable $e) {
            return null;
        }
    };

    $getTanggalSelesai = function ($item) use ($getTanggalMulai) {
        $raw = $item->tanggal_selesai ?? $item->tgl_selesai ?? $item->waktu_selesai ?? null;
        if ($raw) {
            try {
                return Carbon::parse($raw);
            } catch (\Throwable $e) {
                // fallback ke tanggal mulai
            }
        }
        return $getTanggalMulai($item);
    };

    // Koleksi mentah (mendukung LengthAwarePaginator maupun Collection)
    $itemsCollection = method_exists($daftarKegiatan, 'getCollection')
        ? $daftarKegiatan->getCollection()
        : collect($daftarKegiatan);

    $sumberKalender = $agendaMendatang->isNotEmpty()
        ? $agendaMendatang->concat($itemsCollection)->unique(fn ($i) => $i->id ?? spl_object_id($i))
        : $itemsCollection;

    // Periode bulan kalender (default bulan aktif atau bulan dari query ?bulan=YYYY-MM)
    $bulanParam = (string) request('bulan', '');
    try {
        $bulanAktif = preg_match('/^\d{4}-\d{2}$/', $bulanParam)
            ? Carbon::createFromFormat('Y-m', $bulanParam)->startOfMonth()
            : now()->startOfMonth();
    } catch (\Throwable $e) {
        $bulanAktif = now()->startOfMonth();
    }

    $bulanSebelumnya = $bulanAktif->copy()->subMonth()->format('Y-m');
    $bulanBerikutnya = $bulanAktif->copy()->addMonth()->format('Y-m');

    // Petakan kegiatan ke tanggal 'Y-m-d'
    $eventByDate = [];
    foreach ($sumberKalender as $ev) {
        $mulai = $getTanggalMulai($ev);
        $selesai = $getTanggalSelesai($ev);
        if (! $mulai) {
            continue;
        }
        $startDay = $mulai->copy()->startOfDay();
        $endDay = ($selesai && $selesai->gte($mulai)) ? $selesai->copy()->startOfDay() : $startDay->copy();

        // Batasi rentang maksimal 31 hari agar aman jika ada data rentang terlalu panjang
        if ($startDay->diffInDays($endDay) > 31) {
            $endDay = $startDay->copy()->addDays(31);
        }

        foreach (CarbonPeriod::create($startDay, $endDay) as $tgl) {
            $key = $tgl->format('Y-m-d');
            $eventByDate[$key][] = [
                'id' => $ev->id ?? null,
                'judul' => $getJudul($ev),
                'lokasi' => $getLokasi($ev),
                'kategori' => $getKategori($ev),
                'status' => $getStatus($ev),
                'rayon' => $ev->rayon?->nama_rayon ?? $namaKomisariat,
                'mulai' => $mulai->translatedFormat('d M Y'),
                'deskripsi' => Str::limit(strip_tags((string) $getDeskripsi($ev)), 140),
            ];
        }
    }

    // Grid tanggal kalender (Senin s/d Minggu)
    $gridStart = $bulanAktif->copy()->startOfWeek(Carbon::MONDAY);
    $gridEnd = $bulanAktif->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);
    $kalenderDays = CarbonPeriod::create($gridStart, $gridEnd)->toArray();

    // Kumpulkan kategori jika tidak dikirim controller
    if ($kategoriList->isEmpty()) {
        $kategoriList = $sumberKalender
            ->map(fn ($ev) => $getKategori($ev))
            ->filter()
            ->unique()
            ->values();
    }
@endphp

<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kalender &amp; Agenda Kegiatan — {{ $namaKomisariat }}</title>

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

    <!-- 1. Header & Filter Agenda Kegiatan -->
    <section class="border-b border-slate-200/80 bg-white dark:border-white/10 dark:bg-[#060c24]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 lg:py-10 space-y-6">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
                <div class="space-y-1.5">
                    <div class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-widest text-blue-700 dark:text-amber-300">
                        <span class="h-2 w-2 rounded-full bg-blue-700 dark:bg-amber-300"></span>
                        <span>Kalender &amp; Rincian Agenda</span>
                    </div>
                    <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight text-slate-900 dark:text-white">
                        Agenda Kegiatan {{ $namaKomisariat }}
                    </h1>
                    <p class="text-sm text-slate-600 dark:text-slate-400">
                        Jadwal kegiatan, kajian, diskusi, aksi sosial, dan agenda pergerakan komisariat serta rayon.
                    </p>
                </div>

                <!-- Filter Pencarian, Kategori & Rayon -->
                <form method="GET" action="{{ url()->current() }}" class="flex flex-wrap items-center gap-2.5">
                    <input type="hidden" name="bulan" value="{{ $bulanAktif->format('Y-m') }}">

                    <input type="text"
                           name="cari"
                           value="{{ request('cari') }}"
                           placeholder="Cari agenda atau lokasi..."
                           class="w-full sm:w-56 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-600 focus:bg-white focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-white">

                    @if ($kategoriList->isNotEmpty())
                        <select name="kategori"
                                class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700 focus:border-blue-600 focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-slate-200">
                            <option value="">Semua Jenis</option>
                            @foreach ($kategoriList as $kat)
                                <option value="{{ $kat }}" @selected(request('kategori') === $kat)>{{ $kat }}</option>
                            @endforeach
                        </select>
                    @endif

                    <select name="rayon_id"
                            class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700 focus:border-blue-600 focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-slate-200">
                        <option value="">Semua Rayon</option>
                        <option value="komisariat" @selected(request('rayon_id') === 'komisariat')>Komisariat</option>
                        @foreach ($daftarRayon as $r)
                            <option value="{{ $r->id }}" @selected((string) request('rayon_id') === (string) $r->id)>{{ $r->nama_rayon }}</option>
                        @endforeach
                    </select>

                    <button type="submit"
                            class="rounded-xl bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800 transition cursor-pointer">
                        Filter
                    </button>

                    @if (request()->filled('cari') || request()->filled('kategori') || request()->filled('rayon_id'))
                        <a href="{{ url()->current() }}?bulan={{ $bulanAktif->format('Y-m') }}"
                           class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 dark:border-white/10 dark:text-slate-300 dark:hover:bg-white/10 transition">
                            Reset
                        </a>
                    @endif
                </form>
            </div>
        </div>
    </section>

    <!-- 2. Kalender Bulanan + Rincian Agenda Terpilih + Daftar Rincian -->
    <section class="py-10 lg:py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <!-- Kalender Bulanan (7 Kolom) -->
                <div class="lg:col-span-7 rounded-2xl bg-white dark:bg-white/[0.03] border border-slate-200/90 dark:border-white/10 p-5 sm:p-6 space-y-5 shadow-sm">
                    <div class="flex items-center justify-between gap-4 border-b border-slate-100 dark:border-white/10 pb-4">
                        <div>
                            <div class="text-[11px] font-bold uppercase tracking-wider text-blue-700 dark:text-amber-300">
                                Kalender Kegiatan
                            </div>
                            <h2 class="text-xl font-extrabold text-slate-900 dark:text-white">
                                {{ $bulanAktif->translatedFormat('F Y') }}
                            </h2>
                        </div>

                        <div class="flex items-center gap-1.5 text-xs font-semibold">
                            <a href="{{ url()->current() }}?{{ http_build_query(array_merge(request()->except('bulan'), ['bulan' => $bulanSebelumnya])) }}"
                               class="rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-white/5 hover:bg-slate-100 dark:hover:bg-white/10 px-3 py-1.5 text-slate-700 dark:text-slate-200 transition">
                                &larr; Bln Lalu
                            </a>
                            <a href="{{ url()->current() }}?{{ http_build_query(array_merge(request()->except('bulan'), ['bulan' => now()->format('Y-m')])) }}"
                               class="rounded-xl border border-blue-200 dark:border-blue-400/30 bg-blue-50 dark:bg-blue-500/15 hover:bg-blue-100 px-3 py-1.5 text-blue-800 dark:text-amber-300 transition">
                                Hari Ini
                            </a>
                            <a href="{{ url()->current() }}?{{ http_build_query(array_merge(request()->except('bulan'), ['bulan' => $bulanBerikutnya])) }}"
                               class="rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-white/5 hover:bg-slate-100 dark:hover:bg-white/10 px-3 py-1.5 text-slate-700 dark:text-slate-200 transition">
                                Bln Depan &rarr;
                            </a>
                        </div>
                    </div>

                    <!-- Nama Hari -->
                    <div class="grid grid-cols-7 gap-1.5 text-center text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        <div>Sen</div>
                        <div>Sel</div>
                        <div>Rab</div>
                        <div>Kam</div>
                        <div>Jum</div>
                        <div class="text-blue-700 dark:text-amber-300">Sab</div>
                        <div class="text-rose-600 dark:text-rose-400">Min</div>
                    </div>

                    <!-- Sel Tanggal -->
                    <div class="grid grid-cols-7 gap-1.5">
                        @foreach ($kalenderDays as $day)
                            @php
                                $dateKey = $day->format('Y-m-d');
                                $isCurrentMonth = $day->month === $bulanAktif->month;
                                $isToday = $day->isToday();
                                $dayEvents = $eventByDate[$dateKey] ?? [];
                                $hasEvents = count($dayEvents) > 0;
                            @endphp
                            <button type="button"
                                    data-date="{{ $dateKey }}"
                                    data-label="{{ $day->translatedFormat('l, d F Y') }}"
                                    onclick="pilihTanggalKalender(this)"
                                    class="kalender-day group relative min-h-[64px] sm:min-h-[76px] rounded-xl border p-1.5 sm:p-2 text-left transition flex flex-col justify-between cursor-pointer
                                        {{ $isCurrentMonth ? 'bg-white dark:bg-white/[0.02] text-slate-900 dark:text-slate-100' : 'bg-slate-50/70 dark:bg-white/[0.01] text-slate-400 dark:text-slate-600' }}
                                        {{ $isToday ? 'border-blue-600 ring-1 ring-blue-600/40 dark:border-amber-400 dark:ring-amber-400/40' : 'border-slate-200/80 dark:border-white/10 hover:border-blue-500/60' }}">
                                <div class="flex items-center justify-between w-full">
                                    <span class="text-xs font-bold {{ $isToday ? 'inline-flex h-5 w-5 items-center justify-center rounded-full bg-blue-700 text-white dark:bg-amber-400 dark:text-slate-950' : '' }}">
                                        {{ $day->day }}
                                    </span>
                                    @if ($hasEvents)
                                        <span class="rounded-full bg-blue-100 dark:bg-blue-500/20 px-1.5 py-0.5 text-[10px] font-extrabold text-blue-800 dark:text-amber-300">
                                            {{ count($dayEvents) }}
                                        </span>
                                    @endif
                                </div>

                                @if ($hasEvents)
                                    <div class="mt-1 space-y-0.5 w-full overflow-hidden">
                                        @foreach (array_slice($dayEvents, 0, 2) as $evShort)
                                            <div class="truncate rounded bg-blue-700/10 dark:bg-amber-400/15 px-1 py-0.5 text-[10px] font-semibold text-blue-900 dark:text-amber-200">
                                                {{ $evShort['judul'] }}
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </button>
                        @endforeach
                    </div>
                </div>

                <!-- Panel Rincian Agenda pada Tanggal Terpilih (5 Kolom) -->
                <div class="lg:col-span-5 rounded-2xl bg-white dark:bg-white/[0.03] border border-slate-200/90 dark:border-white/10 p-5 sm:p-6 space-y-4 shadow-sm lg:sticky lg:top-20">
                    <div class="border-b border-slate-100 dark:border-white/10 pb-3">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-blue-700 dark:text-amber-300">
                            Rincian Agenda Harian
                        </div>
                        <h3 id="judul-tanggal-terpilih" class="text-lg font-extrabold text-slate-900 dark:text-white mt-0.5">
                            {{ now()->translatedFormat('l, d F Y') }}
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            Klik tanggal pada kalender untuk melihat rincian kegiatan di hari tersebut.
                        </p>
                    </div>

                    <div id="daftar-agenda-harian" class="space-y-3">
                        <!-- Diisi otomatis lewat JS berdasarkan data kalender -->
                    </div>
                </div>
            </div>

            <!-- Daftar Rincian Seluruh Agenda Kegiatan -->
            <div class="space-y-5 pt-2">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-200 dark:border-white/10 pb-3">
                    <div>
                        <h2 class="text-xl font-extrabold text-slate-900 dark:text-white">
                            Daftar Rincian Kegiatan
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Informasi lengkap waktu pelaksanaan, lokasi, cakupan rayon, dan deskripsi agenda.
                        </p>
                    </div>
                    <span class="text-xs font-semibold text-slate-600 dark:text-slate-400">
                        {{ method_exists($daftarKegiatan, 'total') ? $daftarKegiatan->total() : $itemsCollection->count() }} agenda tercatat
                    </span>
                </div>

                @if ($itemsCollection->isNotEmpty())
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        @foreach ($itemsCollection as $kegiatan)
                            @php
                                $tglMulai = $getTanggalMulai($kegiatan);
                                $tglSelesai = $getTanggalSelesai($kegiatan);
                                $judulEv = $getJudul($kegiatan);
                                $deskripsiEv = $getDeskripsi($kegiatan);
                                $lokasiEv = $getLokasi($kegiatan);
                                $kategoriEv = $getKategori($kegiatan);
                                $statusEv = $getStatus($kegiatan);
                                $rayonEv = $kegiatan->rayon?->nama_rayon ?? $namaKomisariat;
                            @endphp
                            <article class="rounded-2xl bg-white dark:bg-white/[0.03] border border-slate-200/90 dark:border-white/10 p-5 sm:p-6 hover:border-blue-500/60 transition flex flex-col justify-between gap-4">
                                <div class="space-y-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                        <span class="rounded-md bg-blue-50 dark:bg-blue-500/15 text-blue-800 dark:text-amber-300 px-2.5 py-1 font-bold">
                                            {{ $kategoriEv }}
                                        </span>
                                        <span class="rounded-full bg-slate-100 dark:bg-white/10 text-slate-700 dark:text-slate-300 px-2.5 py-0.5 text-[11px] font-semibold">
                                            {{ $statusEv }}
                                        </span>
                                    </div>

                                    <h3 class="text-lg font-extrabold text-slate-900 dark:text-white leading-snug">
                                        {{ $judulEv }}
                                    </h3>

                                    @if (filled($deskripsiEv))
                                        <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-400 leading-relaxed line-clamp-3">
                                            {{ strip_tags((string) $deskripsiEv) }}
                                        </p>
                                    @endif
                                </div>

                                <div class="pt-3 border-t border-slate-100 dark:border-white/10 grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs text-slate-600 dark:text-slate-400">
                                    <div>
                                        <span class="font-semibold text-slate-800 dark:text-slate-200">Waktu:</span>
                                        @if ($tglMulai)
                                            {{ $tglMulai->translatedFormat('d M Y') }}
                                            @if ($tglSelesai && ! $tglSelesai->isSameDay($tglMulai))
                                                &ndash; {{ $tglSelesai->translatedFormat('d M Y') }}
                                            @endif
                                        @else
                                            Menyesuaikan jadwal
                                        @endif
                                    </div>
                                    <div class="truncate">
                                        <span class="font-semibold text-slate-800 dark:text-slate-200">Lokasi:</span>
                                        {{ $lokasiEv }}
                                    </div>
                                    <div class="sm:col-span-2 truncate">
                                        <span class="font-semibold text-slate-800 dark:text-slate-200">Penyelenggara:</span>
                                        {{ $rayonEv }}
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>

                    @if (method_exists($daftarKegiatan, 'links'))
                        <div class="pt-4">
                            {{ $daftarKegiatan->links() }}
                        </div>
                    @endif
                @else
                    <div class="rounded-2xl bg-white dark:bg-white/[0.03] border border-slate-200/90 dark:border-white/10 p-10 text-center space-y-1.5">
                        <div class="text-base font-bold text-slate-900 dark:text-white">Belum ada data kegiatan untuk ditampilkan</div>
                        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                            Coba ubah filter pencarian, jenis kegiatan, atau pilih bulan lain pada kalender.
                        </p>
                    </div>
                @endif
            </div>
        </div>
    </section>

    <!-- Footer Ringkas -->
    <footer id="kontak" class="bg-slate-950 text-slate-300 border-t border-white/10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-400">
            <span>&copy; {{ date('Y') }} {{ $namaKomisariat }}. Seluruh hak cipta dilindungi.</span>
            <span>Dzikir &bull; Fikir &bull; Amal Shaleh</span>
        </div>
    </footer>

    <script>
        (function () {
            var kalenderData = @json($eventByDate);
            var defaultDate = "{{ $bulanAktif->isSameMonth(now()) ? now()->format('Y-m-d') : $bulanAktif->format('Y-m-01') }}";

            function renderAgendaTanggal(dateStr, labelStr) {
                var target = document.getElementById('daftar-agenda-harian');
                var heading = document.getElementById('judul-tanggal-terpilih');
                if (!target) return;

                if (heading && labelStr) {
                    heading.textContent = labelStr;
                }

                document.querySelectorAll('.kalender-day').forEach(function (el) {
                    var isSelected = el.getAttribute('data-date') === dateStr;
                    el.classList.toggle('bg-blue-50', isSelected);
                    el.classList.toggle('dark:bg-blue-500/15', isSelected);
                    el.classList.toggle('border-blue-600', isSelected);
                    el.classList.toggle('dark:border-amber-400', isSelected);
                });

                var list = kalenderData[dateStr] || [];
                if (!list.length) {
                    target.innerHTML =
                        '<div class="rounded-xl bg-slate-50 dark:bg-white/5 border border-slate-200/80 dark:border-white/10 p-5 text-center space-y-1">' +
                            '<div class="text-xs font-bold text-slate-800 dark:text-slate-200">Tidak ada agenda pada tanggal ini</div>' +
                            '<p class="text-[11px] text-slate-500 dark:text-slate-400">Pilih tanggal lain yang memiliki badge jumlah agenda pada kalender.</p>' +
                        '</div>';
                    return;
                }

                target.innerHTML = list.map(function (ev) {
                    return (
                        '<div class="rounded-xl bg-[#f8fafc] dark:bg-white/5 border border-slate-200/90 dark:border-white/10 p-4 space-y-2">' +
                            '<div class="flex items-center justify-between gap-2 text-[11px]">' +
                                '<span class="rounded bg-blue-700 text-white dark:bg-amber-400 dark:text-slate-950 px-2 py-0.5 font-bold">' + escapeHtml(ev.kategori) + '</span>' +
                                '<span class="text-slate-500 dark:text-slate-400 font-medium">' + escapeHtml(ev.status) + '</span>' +
                            '</div>' +
                            '<div class="text-sm font-extrabold text-slate-900 dark:text-white leading-snug">' + escapeHtml(ev.judul) + '</div>' +
                            (ev.deskripsi ? '<p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">' + escapeHtml(ev.deskripsi) + '</p>' : '') +
                            '<div class="pt-1 text-[11px] text-slate-500 dark:text-slate-400 space-y-0.5">' +
                                '<div><strong class="text-slate-700 dark:text-slate-300">Lokasi:</strong> ' + escapeHtml(ev.lokasi) + '</div>' +
                                '<div><strong class="text-slate-700 dark:text-slate-300">Penyelenggara:</strong> ' + escapeHtml(ev.rayon) + '</div>' +
                            '</div>' +
                        '</div>'
                    );
                }).join('');
            }

            function escapeHtml(str) {
                return String(str || '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            window.pilihTanggalKalender = function (btn) {
                if (!btn) return;
                renderAgendaTanggal(btn.getAttribute('data-date'), btn.getAttribute('data-label'));
            };

            document.addEventListener('DOMContentLoaded', function () {
                var activeBtn = document.querySelector('.kalender-day[data-date="' + defaultDate + '"]');
                if (activeBtn) {
                    renderAgendaTanggal(defaultDate, activeBtn.getAttribute('data-label'));
                } else {
                    renderAgendaTanggal(defaultDate, '');
                }
            });
        })();
    </script>
</body>
</html>
