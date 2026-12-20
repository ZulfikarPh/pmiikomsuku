<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="font-extrabold text-lg sm:text-xl text-slate-900 dark:text-white tracking-tight">
                    Dashboard Sahabat Sunan Kudus
                </h2>
                <p class="text-xs text-slate-500 dark:text-zinc-400 mt-0.5">
                    Ringkasan keanggotaan, kaderisasi, administrasi persuratan, dan publikasi organisasi.
                </p>
            </div>

            <div class="flex items-center gap-2">
                <span class="px-3 py-1 rounded-lg text-[11px] font-bold uppercase tracking-wider bg-indigo-50 text-indigo-700 border border-indigo-200 dark:bg-indigo-500/15 dark:text-indigo-300 dark:border-indigo-500/30">
                    {{ strtoupper(str_replace('_', ' ', auth()->user()?->roles?->first()?->name ?? 'KADER')) }}
                </span>
            </div>
        </div>
    </x-slot>

    @php
        $user = auth()->user();
        $profil = $user?->profilAnggota;
        $isPengurus = $user?->hasAnyRole(['superadmin', 'admin_komisariat', 'admin_rayon']) ?? false;

        $totalAnggotaVal = $totalAnggota ?? 0;
        $totalKaderisasiVal = $totalKaderisasi ?? 0;
        $totalPublikasiVal = $totalPublikasi ?? 0;
    @endphp

    <div class="py-6 sm:py-8 bg-slate-100 dark:bg-[#09090b] min-h-screen transition-colors">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <!-- Hero Banner Dual Mode -->
            <div class="bg-white dark:bg-[#111115] border border-slate-200/90 dark:border-zinc-800/90 rounded-2xl p-6 sm:p-7 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6 shadow-2xs dark:shadow-none">
                <div class="space-y-2.5 max-w-2xl">
                    <span class="inline-flex items-center px-2.5 py-1 rounded-md text-[11px] font-bold uppercase tracking-wider bg-indigo-50 text-indigo-700 border border-indigo-200 dark:bg-indigo-500/15 dark:text-indigo-300 dark:border-indigo-500/30">
                        PMII Komisariat Sunan Kudus
                    </span>

                    <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 dark:text-white tracking-tight">
                        Assalamu'alaikum, Sahabat {{ $user?->name ?? 'Kader' }}
                    </h1>

                    <p class="text-xs sm:text-sm text-slate-600 dark:text-zinc-400 leading-relaxed">
                        Kelola profil kader, agenda kaderisasi, administrasi persuratan, serta publikasi ilmiah dan berita organisasi dalam satu ruang kerja.
                    </p>

                    @if (! $profil)
                        <div class="pt-1">
                            <p class="text-xs font-medium text-amber-800 bg-amber-50 border border-amber-200 dark:text-amber-300/90 dark:bg-amber-500/10 dark:border-amber-500/25 rounded-xl px-3.5 py-2 inline-block">
                                Profil anggota belum dilengkapi. Silakan lengkapi data diri agar akses kaderisasi, KTA, dan administrasi berjalan optimal.
                            </p>
                        </div>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-3 shrink-0">
                    <a
                        href="{{ route('profil.edit') }}"
                        class="px-4 py-2.5 rounded-xl bg-amber-400 hover:bg-amber-300 text-zinc-950 text-xs font-extrabold transition shadow-2xs"
                    >
                        Lengkapi Profil
                    </a>
                    <a
                        href="{{ route('publikasi.create') }}"
                        class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-200 dark:bg-[#18181f] dark:hover:bg-zinc-800 dark:text-white dark:border-zinc-700/80 text-xs font-bold transition"
                    >
                        + Kirim Karya
                    </a>
                </div>
            </div>

            <!-- 3 Stat Cards Utama Ber-Bar-Chart -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <x-humdash-stat-card
                    title="Total Anggota"
                    :value="number_format($totalAnggotaVal)"
                    delta="Komisariat"
                    :positive="true"
                    caption="Kader &amp; anggota tercatat di database"
                    accent="blue"
                    :bars="[32, 48, 42, 65, 58, 76, 62, 84, 70, 92, 78, 88]"
                />

                <x-humdash-stat-card
                    title="Agenda Kaderisasi"
                    :value="number_format($totalKaderisasiVal)"
                    delta="Program"
                    :positive="true"
                    caption="Mapaba, PKD, dan kegiatan pelatihan"
                    accent="emerald"
                    :bars="[25, 38, 45, 50, 42, 60, 55, 72, 68, 80, 64, 75]"
                />

                <x-humdash-stat-card
                    title="Publikasi &amp; Karya"
                    :value="number_format($totalPublikasiVal)"
                    delta="Konten"
                    :positive="true"
                    caption="Artikel, opini, dan kajian kader"
                    accent="amber"
                    :bars="[20, 35, 30, 48, 52, 44, 62, 58, 70, 66, 74, 80]"
                />
            </div>

            <!-- Modul Sistem (01 - 05) -->
            <div class="bg-white dark:bg-[#111115] border border-slate-200/90 dark:border-zinc-800/90 rounded-2xl p-6 space-y-5 shadow-2xs dark:shadow-none">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-slate-200/80 dark:border-zinc-800/80 pb-4">
                    <div>
                        <h3 class="text-base font-bold text-slate-900 dark:text-white">Modul Sistem</h3>
                        <p class="text-xs text-slate-500 dark:text-zinc-400 mt-0.5">Pintasan langsung ke seluruh layanan utama organisasi.</p>
                    </div>
                    <span class="text-xs font-medium text-slate-400 dark:text-zinc-500">Akses cepat fitur utama</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                    <a
                        href="{{ route('profil.edit') }}"
                        class="group bg-slate-50 hover:bg-indigo-50/60 border border-slate-200/80 hover:border-indigo-300 dark:bg-[#18181f] dark:hover:bg-zinc-800/80 dark:border-zinc-800 dark:hover:border-indigo-500/50 rounded-xl p-4 transition flex flex-col justify-between space-y-3"
                    >
                        <div class="text-xs font-extrabold text-indigo-600 dark:text-indigo-400">01</div>
                        <div>
                            <div class="text-sm font-bold text-slate-900 group-hover:text-indigo-700 dark:text-white dark:group-hover:text-indigo-300 transition">Profil &amp; Data Diri</div>
                            <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1 leading-relaxed">Data anggota, rayon, jenjang &amp; status.</p>
                        </div>
                    </a>

                    <a
                        href="{{ route('kaderisasi.index') }}"
                        class="group bg-slate-50 hover:bg-emerald-50/60 border border-slate-200/80 hover:border-emerald-300 dark:bg-[#18181f] dark:hover:bg-zinc-800/80 dark:border-zinc-800 dark:hover:border-emerald-500/50 rounded-xl p-4 transition flex flex-col justify-between space-y-3"
                    >
                        <div class="text-xs font-extrabold text-emerald-600 dark:text-emerald-400">02</div>
                        <div>
                            <div class="text-sm font-bold text-slate-900 group-hover:text-emerald-700 dark:text-white dark:group-hover:text-emerald-300 transition">Kaderisasi</div>
                            <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1 leading-relaxed">Jadwal, absensi sesi, nilai &amp; ACC.</p>
                        </div>
                    </a>

                    <a
                        href="{{ route('kaderisasi.index') }}"
                        class="group bg-slate-50 hover:bg-amber-50/60 border border-slate-200/80 hover:border-amber-300 dark:bg-[#18181f] dark:hover:bg-zinc-800/80 dark:border-zinc-800 dark:hover:border-amber-500/50 rounded-xl p-4 transition flex flex-col justify-between space-y-3"
                    >
                        <div class="text-xs font-extrabold text-amber-600 dark:text-amber-400">03</div>
                        <div>
                            <div class="text-sm font-bold text-slate-900 group-hover:text-amber-700 dark:text-white dark:group-hover:text-amber-300 transition">KTA &amp; Piagam</div>
                            <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1 leading-relaxed">Aktif setelah kelulusan kaderisasi.</p>
                        </div>
                    </a>

                    <a
                        href="{{ route('publikasi.index') }}"
                        class="group bg-slate-50 hover:bg-purple-50/60 border border-slate-200/80 hover:border-purple-300 dark:bg-[#18181f] dark:hover:bg-zinc-800/80 dark:border-zinc-800 dark:hover:border-purple-500/50 rounded-xl p-4 transition flex flex-col justify-between space-y-3"
                    >
                        <div class="text-xs font-extrabold text-purple-600 dark:text-purple-400">04</div>
                        <div>
                            <div class="text-sm font-bold text-slate-900 group-hover:text-purple-700 dark:text-white dark:group-hover:text-purple-300 transition">Publikasi</div>
                            <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1 leading-relaxed">Kelola naskah, review &amp; terbitan.</p>
                        </div>
                    </a>

                    <a
                        href="{{ route('administrasi.index') }}"
                        class="group bg-slate-50 hover:bg-cyan-50/60 border border-slate-200/80 hover:border-cyan-300 dark:bg-[#18181f] dark:hover:bg-zinc-800/80 dark:border-zinc-800 dark:hover:border-cyan-500/50 rounded-xl p-4 transition flex flex-col justify-between space-y-3"
                    >
                        <div class="text-xs font-extrabold text-cyan-600 dark:text-cyan-400">05</div>
                        <div>
                            <div class="text-sm font-bold text-slate-900 group-hover:text-cyan-700 dark:text-white dark:group-hover:text-cyan-300 transition">Administrasi</div>
                            <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1 leading-relaxed">Pengajuan surat, arsip &amp; ekspor Excel.</p>
                        </div>
                    </a>
                </div>
            </div>

            <!-- Panel Tambahan Khusus Pengurus / Superadmin -->
            @if ($isPengurus)
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
                    <div class="lg:col-span-2 bg-white dark:bg-[#111115] border border-slate-200/90 dark:border-zinc-800/90 rounded-2xl p-6 space-y-4 shadow-2xs dark:shadow-none">
                        <div>
                            <h3 class="text-base font-bold text-slate-900 dark:text-white">Pintasan Pengelolaan Organisasi</h3>
                            <p class="text-xs text-slate-500 dark:text-zinc-400 mt-0.5">Kelola basis data anggota, struktur rayon, dan persuratan.</p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <a href="{{ route('anggota.index') }}" class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 hover:border-slate-300 dark:bg-[#18181f] dark:border-zinc-800 dark:hover:border-zinc-700 transition">
                                <div class="text-xs font-bold text-indigo-600 dark:text-indigo-400">DATABASE</div>
                                <div class="text-sm font-bold text-slate-900 dark:text-white mt-1">Anggota &amp; Kader</div>
                                <p class="text-[11px] text-slate-500 dark:text-zinc-400 mt-1">Filter, NIA, impor/ekspor CSV.</p>
                            </a>

                            <a href="{{ route('organisasi.kelola') }}" class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 hover:border-slate-300 dark:bg-[#18181f] dark:border-zinc-800 dark:hover:border-zinc-700 transition">
                                <div class="text-xs font-bold text-emerald-600 dark:text-emerald-400">STRUKTUR</div>
                                <div class="text-sm font-bold text-slate-900 dark:text-white mt-1">Komisariat &amp; Rayon</div>
                                <p class="text-[11px] text-slate-500 dark:text-zinc-400 mt-1">Profil, logo, banner &amp; data rayon.</p>
                            </a>

                            <a href="{{ route('administrasi.index') }}" class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 hover:border-slate-300 dark:bg-[#18181f] dark:border-zinc-800 dark:hover:border-zinc-700 transition">
                                <div class="text-xs font-bold text-amber-600 dark:text-amber-400">PERSURATAN</div>
                                <div class="text-sm font-bold text-slate-900 dark:text-white mt-1">ACC &amp; Arsip Surat</div>
                                <p class="text-[11px] text-slate-500 dark:text-zinc-400 mt-1">Proses permohonan &amp; cetak surat.</p>
                            </a>
                        </div>
                    </div>

                    <div class="bg-white dark:bg-[#111115] border border-slate-200/90 dark:border-zinc-800/90 rounded-2xl p-6 flex flex-col justify-between space-y-4 shadow-2xs dark:shadow-none">
                        <div>
                            <h3 class="text-base font-bold text-slate-900 dark:text-white">Portal Publik &amp; Akses</h3>
                            <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1 leading-relaxed">
                                Lihat halaman beranda publik komisariat atau atur hak akses role &amp; permission sistem.
                            </p>
                        </div>

                        <div class="space-y-2.5">
                            <a href="{{ route('beranda') }}" target="_blank" class="w-full inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 border border-slate-200 text-slate-800 dark:bg-[#18181f] dark:hover:bg-zinc-800 dark:border-zinc-700/80 text-xs font-bold dark:text-zinc-200 transition">
                                Buka Beranda Publik
                            </a>

                            @role('superadmin')
                                <a href="{{ route('pengaturan.role.index') }}" class="w-full inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-xs font-bold text-white transition">
                                    Pengaturan Role &amp; Permission
                                </a>
                            @endrole
                        </div>
                    </div>
                </div>
            @endif

        </div>
    </div>
</x-app-layout>
