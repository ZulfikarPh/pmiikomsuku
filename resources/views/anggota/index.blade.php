<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <span class="inline-block text-[11px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 dark:bg-indigo-500/15 dark:text-indigo-300 dark:border-indigo-500/30 mb-1">
                    Keanggotaan &amp; Kader
                </span>
                <h2 class="font-extrabold text-lg sm:text-xl text-slate-900 dark:text-white leading-tight tracking-tight">
                    Database Anggota &amp; Kader PMII Komisariat Sunan Kudus
                </h2>
                <p class="text-xs text-slate-500 dark:text-zinc-400 mt-0.5">
                    Direktori terpadu keanggotaan, jenjang kaderisasi berjenjang, nomor induk anggota (NIA), dan status keaktifan.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('anggota.export.csv', request()->query()) }}" class="bg-amber-400 text-zinc-950 text-xs font-extrabold px-4 py-2 rounded-xl hover:bg-amber-300 transition shadow-2xs">
                    Ekspor CSV / Excel
                </a>
                <button type="button" onclick="document.getElementById('panelImporCsv').classList.toggle('hidden')" class="bg-indigo-600 text-white text-xs font-bold px-4 py-2 rounded-xl hover:bg-indigo-500 transition cursor-pointer">
                    + Impor Massal CSV
                </button>
            </div>
        </div>
    </x-slot>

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

            @if ($errors->any())
                <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 dark:bg-rose-500/10 dark:border-rose-500/30 dark:text-rose-300 text-sm">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Panel Impor Massal CSV -->
            <div id="panelImporCsv" class="{{ $errors->has('file_csv') ? '' : 'hidden' }} bg-white dark:bg-[#111115] border border-indigo-200 dark:border-indigo-500/30 rounded-2xl p-6 space-y-4 shadow-2xs dark:shadow-none">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-200 dark:border-zinc-800 pb-3">
                    <div>
                        <h3 class="font-bold text-base text-slate-900 dark:text-white">Impor Massal Data Anggota &amp; Kader (.CSV)</h3>
                        <p class="text-xs text-slate-500 dark:text-zinc-400 mt-0.5">
                            Unduh template terlebih dahulu, isi data anggota dari Excel lalu simpan sebagai <strong class="text-slate-800 dark:text-zinc-200">CSV</strong>. Akun baru otomatis dibuat dengan password default <code class="bg-slate-100 dark:bg-[#18181f] px-1.5 py-0.5 rounded border border-slate-200 dark:border-zinc-700 font-mono text-indigo-600 dark:text-indigo-300">pmiikomsuku123</code>.
                        </p>
                    </div>
                    <a href="{{ route('anggota.import.template') }}" class="bg-slate-100 text-slate-800 border border-slate-200 dark:bg-[#18181f] dark:text-zinc-200 dark:border-zinc-700 text-xs font-bold px-3.5 py-2 rounded-xl hover:bg-slate-200 dark:hover:bg-zinc-800 transition shrink-0">
                        Unduh Template CSV
                    </a>
                </div>

                <form method="POST" action="{{ route('anggota.import.store') }}" enctype="multipart/form-data" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                    @csrf
                    <input type="file" name="file_csv" accept=".csv,.txt" required class="flex-1 bg-slate-50 dark:bg-[#18181f] text-slate-700 dark:text-zinc-200 rounded-xl border border-slate-200 dark:border-zinc-800 text-xs p-2.5 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-slate-200 dark:file:bg-zinc-800 file:text-slate-800 dark:file:text-zinc-200 hover:file:bg-slate-300 dark:hover:file:bg-zinc-700">
                    <button type="submit" class="bg-indigo-600 text-white text-xs font-bold px-5 py-2.5 rounded-xl hover:bg-indigo-500 transition shrink-0 cursor-pointer">
                        Unggah &amp; Proses Impor
                    </button>
                </form>
            </div>

            <!-- 4 Stat Cards Ber-Bar-Chart -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                <x-humdash-stat-card
                    title="Total Terdata"
                    :value="number_format($statistik['total'])"
                    delta="Direktori"
                    :positive="true"
                    caption="Sesuai cakupan &amp; filter aktif"
                    accent="blue"
                    :bars="[35, 50, 42, 65, 58, 75, 68, 84, 72, 90, 76, 86]"
                />

                <x-humdash-stat-card
                    title="Status Aktif"
                    :value="number_format($statistik['aktif'])"
                    delta="Bergerak"
                    :positive="true"
                    caption="Anggota &amp; kader aktif tercatat"
                    accent="emerald"
                    :bars="[28, 42, 46, 55, 50, 68, 64, 78, 72, 85, 79, 88]"
                />

                <x-humdash-stat-card
                    title="Kader Lanjut (PKD–PKN)"
                    :value="number_format($statistik['kader_lanjut'])"
                    delta="Jenjang"
                    :positive="true"
                    caption="Lulus minimal jenjang PKD"
                    accent="cyan"
                    :bars="[22, 30, 38, 44, 40, 56, 52, 66, 60, 74, 68, 78]"
                />

                <x-humdash-stat-card
                    title="Memiliki NIA"
                    :value="number_format($statistik['punya_nia'])"
                    delta="KTA"
                    :positive="true"
                    caption="Siap cetak KTA resmi"
                    accent="amber"
                    :bars="[25, 34, 41, 49, 47, 61, 58, 70, 65, 79, 73, 82]"
                />
            </div>

            <!-- Filter & Pencarian Direktori -->
            <form method="GET" action="{{ route('anggota.index') }}" class="bg-white dark:bg-[#111115] p-6 rounded-2xl border border-slate-200/90 dark:border-zinc-800/90 space-y-4 shadow-2xs dark:shadow-none">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3.5">
                    <div class="lg:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 dark:text-zinc-300 mb-1.5">Pencarian Cepat</label>
                        <input type="text" name="cari" value="{{ request('cari') }}" placeholder="Nama, NIM, NIA, Prodi, atau No. HP..." class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 placeholder-slate-400 dark:placeholder-zinc-500 text-sm focus:border-indigo-500 focus:ring-indigo-500/30">
                    </div>

                    @unlessrole('admin_rayon')
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-zinc-300 mb-1.5">Rayon</label>
                            <select name="rayon_id" class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 text-sm focus:border-indigo-500 focus:ring-indigo-500/30">
                                <option value="">Semua Rayon</option>
                                @foreach ($daftarRayon as $rayon)
                                    <option value="{{ $rayon->id }}" @selected((string) request('rayon_id') === (string) $rayon->id)>
                                        {{ $rayon->nama_rayon }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endunlessrole

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-zinc-300 mb-1.5">Jenjang Kaderisasi</label>
                        <select name="jenjang" class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 text-sm focus:border-indigo-500 focus:ring-indigo-500/30">
                            <option value="">Semua Jenjang</option>
                            @foreach (\App\Models\ProfilAnggota::JENJANG_LIST as $jenjang)
                                <option value="{{ $jenjang }}" @selected(request('jenjang') === $jenjang)>{{ $jenjang }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-zinc-300 mb-1.5">Status Keanggotaan</label>
                        <select name="status" class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 text-sm focus:border-indigo-500 focus:ring-indigo-500/30">
                            <option value="">Semua Keanggotaan</option>
                            @foreach (\App\Models\ProfilAnggota::STATUS_KEANGGOTAAN_LIST as $st)
                                <option value="{{ $st }}" @selected(request('status') === $st)>{{ $st }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-zinc-300 mb-1.5">Status Aktif</label>
                        <select name="status_aktif" class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 text-sm focus:border-indigo-500 focus:ring-indigo-500/30">
                            <option value="">Semua Status</option>
                            @foreach (\App\Models\ProfilAnggota::STATUS_AKTIF_LIST as $aktif)
                                <option value="{{ $aktif }}" @selected(request('status_aktif') === $aktif)>{{ $aktif }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-slate-200/80 dark:border-zinc-800/80">
                    <div class="flex items-center gap-2">
                        <label class="text-xs font-bold text-slate-700 dark:text-zinc-300">Angkatan:</label>
                        <select name="angkatan" class="rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 text-xs py-1.5 focus:border-indigo-500 focus:ring-indigo-500/30">
                            <option value="">Semua Tahun</option>
                            @foreach ($daftarAngkatan as $tahun)
                                <option value="{{ $tahun }}" @selected((string) request('angkatan') === (string) $tahun)>{{ $tahun }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex gap-2">
                        <a href="{{ route('anggota.index') }}" class="bg-slate-100 text-slate-700 border border-slate-200 dark:bg-[#18181f] dark:text-zinc-300 dark:border-zinc-700/80 text-xs font-bold px-4 py-2 rounded-xl hover:bg-slate-200 dark:hover:bg-zinc-800 transition">
                            Reset Filter
                        </a>
                        <button type="submit" class="bg-indigo-600 text-white text-xs font-bold px-5 py-2 rounded-xl hover:bg-indigo-500 transition cursor-pointer">
                            Terapkan Filter
                        </button>
                    </div>
                </div>
            </form>

            <!-- Tabel Direktori Anggota & Kader -->
            <div class="bg-white dark:bg-[#111115] rounded-2xl border border-slate-200/90 dark:border-zinc-800/90 overflow-hidden shadow-2xs dark:shadow-none">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200/90 dark:divide-zinc-800/90 text-xs">
                        <thead class="bg-slate-50 dark:bg-[#16161d] text-slate-500 dark:text-zinc-400 font-bold uppercase tracking-wider">
                            <tr>
                                <th class="px-5 py-3.5 text-left">Anggota / Kader</th>
                                <th class="px-4 py-3.5 text-left">Rayon &amp; Prodi</th>
                                <th class="px-4 py-3.5 text-left">NIA / NIM</th>
                                <th class="px-4 py-3.5 text-center">Jenjang</th>
                                <th class="px-4 py-3.5 text-center">Keanggotaan</th>
                                <th class="px-4 py-3.5 text-center">Status Aktif</th>
                                <th class="px-5 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200/70 dark:divide-zinc-800/70">
                            @forelse ($anggotaList as $item)
                                @php
                                    $jenjangBadge = match ($item->jenjang_terakhir) {
                                        'PKN' => 'bg-purple-50 text-purple-700 border border-purple-200 dark:bg-purple-500/15 dark:text-purple-300 dark:border-purple-500/30',
                                        'PKL' => 'bg-indigo-50 text-indigo-700 border border-indigo-200 dark:bg-indigo-500/15 dark:text-indigo-300 dark:border-indigo-500/30',
                                        'PKD' => 'bg-sky-50 text-sky-700 border border-sky-200 dark:bg-sky-500/15 dark:text-sky-300 dark:border-sky-500/30',
                                        'Mapaba' => 'bg-amber-50 text-amber-700 border border-amber-200 dark:bg-amber-500/15 dark:text-amber-300 dark:border-amber-500/30',
                                        default => 'bg-slate-100 text-slate-700 border border-slate-200 dark:bg-zinc-800 dark:text-zinc-300 dark:border-zinc-700',
                                    };

                                    $aktifBadge = match ($item->status_aktif) {
                                        'Aktif' => 'bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30',
                                        'Alumni' => 'bg-amber-50 text-amber-700 border border-amber-200 dark:bg-amber-500/15 dark:text-amber-300 dark:border-amber-500/30',
                                        default => 'bg-rose-50 text-rose-700 border border-rose-200 dark:bg-rose-500/15 dark:text-rose-300 dark:border-rose-500/30',
                                    };
                                @endphp
                                <tr class="hover:bg-slate-50 dark:hover:bg-[#18181f]/70 transition">
                                    <td class="px-5 py-3.5 align-middle">
                                        <div class="flex items-center gap-3">
                                            @if ($item->foto)
                                                <img src="{{ asset('storage/' . $item->foto) }}" alt="{{ $item->user?->name }}" class="w-9 h-9 rounded-full object-cover border border-slate-200 dark:border-zinc-700 shrink-0">
                                            @else
                                                <div class="w-9 h-9 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200 dark:bg-indigo-500/20 dark:text-indigo-300 dark:border-indigo-500/30 font-extrabold text-xs flex items-center justify-center shrink-0">
                                                    {{ strtoupper(substr($item->user?->name ?? 'P', 0, 2)) }}
                                                </div>
                                            @endif
                                            <div>
                                                <div class="font-bold text-sm text-slate-900 dark:text-white">{{ $item->user?->name ?? '-' }}</div>
                                                <div class="text-[11px] text-slate-500 dark:text-zinc-400">{{ $item->user?->email }} &bull; {{ $item->no_hp }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3.5 align-middle">
                                        <div class="font-bold text-slate-800 dark:text-zinc-100">{{ $item->rayon?->nama_rayon ?? '-' }}</div>
                                        <div class="text-[11px] text-slate-500 dark:text-zinc-400 mt-0.5">{{ $item->program_studi }} ({{ $item->angkatan }})</div>
                                    </td>
                                    <td class="px-4 py-3.5 align-middle">
                                        <div class="font-mono font-bold text-slate-800 dark:text-zinc-200">{{ $item->nia ?? 'Belum terbit' }}</div>
                                        <div class="text-[11px] text-slate-500 dark:text-zinc-400 mt-0.5">NIM: {{ $item->nim ?? '-' }}</div>
                                    </td>
                                    <td class="px-4 py-3.5 align-middle text-center">
                                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold {{ $jenjangBadge }}">
                                            {{ $item->jenjang_terakhir }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5 align-middle text-center font-semibold text-slate-700 dark:text-zinc-300">
                                        {{ $item->status_keanggotaan }}
                                    </td>
                                    <td class="px-4 py-3.5 align-middle text-center">
                                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold {{ $aktifBadge }}">
                                            {{ $item->status_aktif }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 align-middle text-right">
                                        <a href="{{ route('anggota.show', $item->id) }}" class="inline-block bg-slate-100 text-slate-800 border border-slate-200 dark:bg-[#18181f] dark:text-zinc-100 dark:border-zinc-700 text-xs font-bold px-3.5 py-1.5 rounded-xl hover:bg-slate-200 dark:hover:bg-zinc-800 transition">
                                            Detail &amp; Kelola
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-6 py-10 text-center text-slate-500 dark:text-zinc-400 text-sm">
                                        Belum ada data anggota atau kader yang sesuai dengan filter pencarian.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div>
                {{ $anggotaList->links() }}
            </div>

        </div>
    </div>
</x-app-layout>
