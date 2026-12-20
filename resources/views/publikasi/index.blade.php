<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <span class="inline-block text-[11px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 dark:bg-indigo-500/15 dark:text-indigo-300 dark:border-indigo-500/30 mb-1">
                    Media &amp; Literasi
                </span>
                <h2 class="font-extrabold text-lg sm:text-xl text-slate-900 dark:text-white leading-tight tracking-tight">
                    Publikasi, Berita &amp; Kajian Kader
                </h2>
                <p class="text-xs text-slate-500 dark:text-zinc-400 mt-0.5">
                    Kelola naskah artikel, opini, dan kajian ilmiah, proses review redaksi, serta status penerbitan.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('publikasi.create') }}" class="bg-amber-400 text-zinc-950 text-xs font-extrabold px-4 py-2 rounded-xl hover:bg-amber-300 transition shadow-2xs">
                    + Kirim Karya / Naskah
                </a>
            </div>
        </div>
    </x-slot>

    @php
        $publikasiList = $publikasiList ?? collect();
        $userLogin = auth()->user();
        $canReview = $userLogin?->hasAnyRole(['superadmin', 'admin_komisariat', 'admin_rayon']) ?? false;
    @endphp

    <div class="py-6 sm:py-8 bg-slate-100 dark:bg-[#09090b] min-h-screen text-slate-800 dark:text-zinc-100 transition-colors">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            @if (session('sukses'))
                <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 dark:bg-emerald-500/10 dark:border-emerald-500/30 dark:text-emerald-300 text-sm font-medium">
                    {{ session('sukses') }}
                </div>
            @endif

            @if (session('peringatan'))
                <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 dark:bg-amber-500/10 dark:border-amber-500/30 dark:text-amber-200 text-sm font-medium">
                    {{ session('peringatan') }}
                </div>
            @endif

            <!-- 4 Stat Cards Ber-Bar-Chart -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                <x-humdash-stat-card
                    title="Total Naskah"
                    :value="number_format($statistik['total'] ?? (method_exists($publikasiList, 'total') ? $publikasiList->total() : $publikasiList->count()))"
                    delta="Karya"
                    :positive="true"
                    caption="Seluruh naskah terdaftar"
                    accent="blue"
                    :bars="[24, 35, 30, 48, 44, 60, 55, 70, 66, 78, 72, 82]"
                />

                <x-humdash-stat-card
                    title="Terbit"
                    :value="number_format($statistik['terbit'] ?? 0)"
                    delta="Publik"
                    :positive="true"
                    caption="Tayang di portal publikasi"
                    accent="emerald"
                    :bars="[20, 32, 38, 46, 42, 58, 54, 68, 64, 76, 71, 80]"
                />

                <x-humdash-stat-card
                    title="Menunggu Review"
                    :value="number_format($statistik['review'] ?? 0)"
                    delta="Antrean"
                    :positive="false"
                    caption="Sedang diperiksa redaksi"
                    accent="amber"
                    :bars="[15, 22, 19, 28, 25, 32, 27, 35, 30, 28, 24, 20]"
                />

                <x-humdash-stat-card
                    title="Kajian &amp; Opini"
                    :value="number_format($statistik['kajian'] ?? 0)"
                    delta="Literasi"
                    :positive="true"
                    caption="Artikel &amp; kajian kader"
                    accent="cyan"
                    :bars="[18, 26, 30, 38, 36, 48, 45, 58, 54, 66, 62, 70]"
                />
            </div>

            <!-- Filter Publikasi -->
            <form method="GET" action="{{ route('publikasi.index') }}" class="bg-white dark:bg-[#111115] p-5 rounded-2xl border border-slate-200/90 dark:border-zinc-800/90 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5 shadow-2xs dark:shadow-none">
                <input type="text" name="cari" value="{{ request('cari') }}" placeholder="Cari judul atau penulis..." class="rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 placeholder-slate-400 dark:placeholder-zinc-500 text-sm focus:border-indigo-500 focus:ring-indigo-500/30">

                <select name="status" class="rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 text-sm focus:border-indigo-500 focus:ring-indigo-500/30">
                    <option value="">Semua Status</option>
                    <option value="Terbit" @selected(request('status') === 'Terbit')>Terbit</option>
                    <option value="Review" @selected(request('status') === 'Review')>Review</option>
                    <option value="Draft" @selected(request('status') === 'Draft')>Draft</option>
                    <option value="Revisi" @selected(request('status') === 'Revisi')>Revisi</option>
                </select>

                <select name="rayon_id" class="rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 text-sm focus:border-indigo-500 focus:ring-indigo-500/30">
                    <option value="">Komisariat &amp; Semua Rayon</option>
                    @foreach ($daftarRayon ?? [] as $rayon)
                        <option value="{{ $rayon->id }}" @selected((string) request('rayon_id') === (string) $rayon->id)>{{ $rayon->nama_rayon }}</option>
                    @endforeach
                </select>

                <div class="flex gap-2">
                    <button type="submit" class="flex-1 bg-indigo-600 text-white text-xs font-bold px-4 py-2 rounded-xl hover:bg-indigo-500 transition cursor-pointer">
                        Filter
                    </button>
                    <a href="{{ route('publikasi.index') }}" class="bg-slate-100 text-slate-700 border border-slate-200 dark:bg-[#18181f] dark:text-zinc-300 dark:border-zinc-700/80 text-xs font-bold px-3.5 py-2 rounded-xl hover:bg-slate-200 dark:hover:bg-zinc-800 transition flex items-center">
                        Reset
                    </a>
                </div>
            </form>

            <!-- Tabel Publikasi & Kajian -->
            <div class="bg-white dark:bg-[#111115] rounded-2xl border border-slate-200/90 dark:border-zinc-800/90 overflow-hidden shadow-2xs dark:shadow-none">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200/90 dark:divide-zinc-800/90 text-xs">
                        <thead class="bg-slate-50 dark:bg-[#16161d] text-slate-500 dark:text-zinc-400 font-bold uppercase tracking-wider">
                            <tr>
                                <th class="px-5 py-3.5 text-left">Judul &amp; Kategori</th>
                                <th class="px-4 py-3.5 text-left">Penulis &amp; Rayon</th>
                                <th class="px-4 py-3.5 text-center">Status</th>
                                <th class="px-4 py-3.5 text-left">Tanggal</th>
                                <th class="px-5 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200/70 dark:divide-zinc-800/70">
                            @forelse ($publikasiList as $item)
                                @php
                                    $statusStyle = match ($item->status ?? '') {
                                        'Terbit', 'Published', 'Disetujui' => 'bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30',
                                        'Revisi', 'Ditolak' => 'bg-rose-50 text-rose-700 border border-rose-200 dark:bg-rose-500/15 dark:text-rose-300 dark:border-rose-500/30',
                                        default => 'bg-amber-50 text-amber-700 border border-amber-200 dark:bg-amber-500/15 dark:text-amber-300 dark:border-amber-500/30',
                                    };
                                @endphp
                                <tr class="hover:bg-slate-50 dark:hover:bg-[#18181f]/70 transition">
                                    <td class="px-5 py-3.5 align-middle">
                                        <div class="font-bold text-sm text-slate-900 dark:text-white">{{ $item->judul ?? '-' }}</div>
                                        <div class="text-[11px] text-indigo-600 dark:text-indigo-300 font-semibold mt-0.5">{{ $item->kategori ?? 'Kajian / Berita' }}</div>
                                    </td>
                                    <td class="px-4 py-3.5 align-middle">
                                        <div class="font-bold text-slate-800 dark:text-zinc-100">{{ $item->penulis?->name ?? ($item->user?->name ?? '-') }}</div>
                                        <div class="text-[11px] text-slate-500 dark:text-zinc-400 mt-0.5">{{ $item->rayon?->nama_rayon ?? 'Komisariat Sunan Kudus' }}</div>
                                    </td>
                                    <td class="px-4 py-3.5 align-middle text-center">
                                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold {{ $statusStyle }}">
                                            {{ $item->status ?? 'Draft' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5 align-middle text-slate-700 dark:text-zinc-300">
                                        {{ $item->created_at?->format('d M Y') ?? '-' }}
                                    </td>
                                    <td class="px-5 py-3.5 align-middle text-right space-x-1.5">
                                        @if (! empty($item->slug))
                                            <a href="{{ route('publikasi.baca', $item->slug) }}" target="_blank" class="inline-block bg-slate-100 text-slate-800 border border-slate-200 dark:bg-[#18181f] dark:text-zinc-200 dark:border-zinc-700 text-xs font-bold px-3 py-1.5 rounded-xl hover:bg-slate-200 dark:hover:bg-zinc-800 transition">
                                                Baca
                                            </a>
                                        @endif

                                        @if ($canReview)
                                            <a href="{{ route('publikasi.review', $item->id) }}" class="inline-block bg-indigo-600 text-white text-xs font-bold px-3 py-1.5 rounded-xl hover:bg-indigo-500 transition">
                                                Review
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-10 text-center text-slate-500 dark:text-zinc-400 text-sm">
                                        Belum ada naskah publikasi yang sesuai dengan filter.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if (method_exists($publikasiList, 'links'))
                <div>
                    {{ $publikasiList->links() }}
                </div>
            @endif

        </div>
    </div>
</x-app-layout>
