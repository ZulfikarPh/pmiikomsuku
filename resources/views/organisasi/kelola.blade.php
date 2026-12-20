<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <span class="inline-block text-[11px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 dark:bg-indigo-500/15 dark:text-indigo-300 dark:border-indigo-500/30 mb-1">
                    Struktur &amp; Identitas
                </span>
                <h2 class="font-extrabold text-lg sm:text-xl text-slate-900 dark:text-white leading-tight tracking-tight">
                    Kelola Organisasi Komisariat &amp; Rayon
                </h2>
                <p class="text-xs text-slate-500 dark:text-zinc-400 mt-0.5">
                    Perbarui profil, logo, banner komisariat, serta kelola data seluruh rayon di bawah naungan organisasi.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('beranda') }}" target="_blank" rel="noopener noreferrer" class="bg-slate-100 text-slate-800 border border-slate-200 dark:bg-[#18181f] dark:text-zinc-200 dark:border-zinc-700/80 text-xs font-bold px-4 py-2 rounded-xl hover:bg-slate-200 dark:hover:bg-zinc-800 transition">
                    Lihat Beranda Publik
                </a>
            </div>
        </div>
    </x-slot>

    @php
        $komisariat = $komisariat ?? null;
        $daftarRayon = $daftarRayon ?? collect();
        $isKomisariatAdmin = $isKomisariatAdmin ?? false;
        $totalAnggota = $daftarRayon->sum('anggota_count');
        $totalKaderisasi = $daftarRayon->sum('kegiatan_kaderisasi_count');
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

            @if ($errors->any())
                <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 dark:bg-rose-500/10 dark:border-rose-500/30 dark:text-rose-300 text-sm">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- 4 Stat Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                <x-humdash-stat-card
                    title="Total Rayon"
                    :value="number_format($daftarRayon->count())"
                    delta="Unit"
                    :positive="true"
                    caption="Rayon terhubung"
                    accent="blue"
                    :bars="[20, 28, 35, 32, 45, 50, 48, 60, 56, 68, 64, 72]"
                />

                <x-humdash-stat-card
                    title="Profil Komisariat"
                    :value="$komisariat ? 'Aktif' : 'Draft'"
                    delta="Identitas"
                    :positive="(bool) $komisariat"
                    caption="Logo, banner &amp; deskripsi"
                    accent="emerald"
                    :bars="[30, 40, 45, 55, 52, 65, 62, 75, 70, 82, 78, 85]"
                />

                <x-humdash-stat-card
                    title="Total Anggota"
                    :value="number_format($totalAnggota)"
                    delta="Database"
                    :positive="true"
                    caption="Kader terdata rayon"
                    accent="cyan"
                    :bars="[25, 38, 42, 54, 49, 66, 60, 74, 70, 84, 79, 88]"
                />

                <x-humdash-stat-card
                    title="Agenda Kaderisasi"
                    :value="number_format($totalKaderisasi)"
                    delta="Program"
                    :positive="true"
                    caption="Kegiatan kaderisasi rayon"
                    accent="amber"
                    :bars="[18, 26, 32, 40, 36, 48, 44, 56, 52, 64, 58, 68]"
                />
            </div>

            <!-- Form Profil, Logo & Banner Komisariat -->
            @if ($isKomisariatAdmin)
                <div class="bg-white dark:bg-[#111115] rounded-2xl p-6 border border-slate-200/90 dark:border-zinc-800/90 space-y-5 shadow-2xs dark:shadow-none">
                    <div class="border-b border-slate-200/80 dark:border-zinc-800/80 pb-3">
                        <h3 class="text-base font-bold text-slate-900 dark:text-white">Profil, Logo &amp; Banner Komisariat</h3>
                        <p class="text-xs text-slate-500 dark:text-zinc-400 mt-0.5">Kelola identitas utama PMII Komisariat Sunan Kudus.</p>
                    </div>

                    <form method="POST" action="{{ route('organisasi.komisariat.update') }}" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @csrf
                        @method('PUT')

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-zinc-300 mb-1.5">Nama Komisariat *</label>
                            <input type="text" name="nama_komisariat" value="{{ old('nama_komisariat', $komisariat->nama_komisariat ?? 'PMII Komisariat Sunan Kudus') }}" required class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 text-sm focus:border-indigo-500 focus:ring-indigo-500/30">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-zinc-300 mb-1.5">Periode Kepengurusan</label>
                            <input type="text" name="periode" value="{{ old('periode', $komisariat->periode ?? '') }}" placeholder="Contoh: 2025–2026" class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 placeholder-slate-400 dark:placeholder-zinc-500 text-sm focus:border-indigo-500 focus:ring-indigo-500/30">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-zinc-300 mb-1.5">Ketua Komisariat</label>
                            <input type="text" name="ketua_nama" value="{{ old('ketua_nama', $komisariat->ketua_nama ?? '') }}" placeholder="Nama Ketua Komisariat" class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 placeholder-slate-400 dark:placeholder-zinc-500 text-sm focus:border-indigo-500 focus:ring-indigo-500/30">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-zinc-300 mb-1.5">Sekretaris Komisariat</label>
                            <input type="text" name="sekretaris_nama" value="{{ old('sekretaris_nama', $komisariat->sekretaris_nama ?? '') }}" placeholder="Nama Sekretaris Komisariat" class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 placeholder-slate-400 dark:placeholder-zinc-500 text-sm focus:border-indigo-500 focus:ring-indigo-500/30">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-zinc-300 mb-1.5">Email Resmi</label>
                            <input type="email" name="email_resmi" value="{{ old('email_resmi', $komisariat->email_resmi ?? '') }}" placeholder="sekretariat@pmiikomsuku.or.id" class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 placeholder-slate-400 dark:placeholder-zinc-500 text-sm focus:border-indigo-500 focus:ring-indigo-500/30">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-zinc-300 mb-1.5">Kontak Resmi / WA</label>
                            <input type="text" name="kontak_resmi" value="{{ old('kontak_resmi', $komisariat->kontak_resmi ?? '') }}" placeholder="08xxxxxxxxxx" class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 placeholder-slate-400 dark:placeholder-zinc-500 text-sm focus:border-indigo-500 focus:ring-indigo-500/30">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-zinc-300 mb-1.5">Alamat Sekretariat</label>
                            <input type="text" name="sekretariat" value="{{ old('sekretariat', $komisariat->sekretariat ?? '') }}" placeholder="Alamat lengkap sekretariat komisariat..." class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 placeholder-slate-400 dark:placeholder-zinc-500 text-sm focus:border-indigo-500 focus:ring-indigo-500/30">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-zinc-300 mb-1.5">Instagram</label>
                            <input type="text" name="instagram" value="{{ old('instagram', $komisariat->instagram ?? '') }}" placeholder="@pmii.komsuku" class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 placeholder-slate-400 dark:placeholder-zinc-500 text-sm focus:border-indigo-500 focus:ring-indigo-500/30">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-zinc-300 mb-1.5">Deskripsi / Profil Singkat</label>
                            <textarea name="deskripsi" rows="3" placeholder="Deskripsi profil komisariat..." class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 placeholder-slate-400 dark:placeholder-zinc-500 text-sm focus:border-indigo-500 focus:ring-indigo-500/30">{{ old('deskripsi', $komisariat->deskripsi ?? '') }}</textarea>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-zinc-300 mb-1.5">Visi &amp; Misi Komisariat</label>
                            <textarea name="visi_misi" rows="3" placeholder="Visi dan misi komisariat..." class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 placeholder-slate-400 dark:placeholder-zinc-500 text-sm focus:border-indigo-500 focus:ring-indigo-500/30">{{ old('visi_misi', $komisariat->visi_misi ?? '') }}</textarea>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-zinc-300 mb-1.5">Logo Komisariat</label>
                            <div class="flex items-center gap-3">
                                @if (! empty($komisariat?->logo))
                                    <img src="{{ asset('storage/' . $komisariat->logo) }}" alt="Logo" class="w-12 h-12 rounded-xl object-contain border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-[#18181f] p-1 shrink-0">
                                @endif
                                <input type="file" name="logo" accept="image/*" class="flex-1 rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-700 dark:text-zinc-300 text-xs p-2 file:mr-2.5 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-slate-200 dark:file:bg-zinc-800 file:text-slate-800 dark:file:text-zinc-200">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-zinc-300 mb-1.5">Banner Komisariat</label>
                            <div class="flex items-center gap-3">
                                @if (! empty($komisariat?->banner))
                                    <img src="{{ asset('storage/' . $komisariat->banner) }}" alt="Banner" class="w-20 h-12 rounded-xl object-cover border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-[#18181f] shrink-0">
                                @endif
                                <input type="file" name="banner" accept="image/*" class="flex-1 rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-700 dark:text-zinc-300 text-xs p-2 file:mr-2.5 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-slate-200 dark:file:bg-zinc-800 file:text-slate-800 dark:file:text-zinc-200">
                            </div>
                        </div>

                        <div class="md:col-span-2 flex justify-end pt-2">
                            <button type="submit" class="bg-indigo-600 text-white text-xs font-bold px-5 py-2.5 rounded-xl hover:bg-indigo-500 transition cursor-pointer">
                                Simpan Profil Komisariat
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Tambah Rayon Baru -->
                <div class="bg-white dark:bg-[#111115] rounded-2xl p-6 border border-slate-200/90 dark:border-zinc-800/90 space-y-4 shadow-2xs dark:shadow-none">
                    <div class="border-b border-slate-200/80 dark:border-zinc-800/80 pb-3">
                        <h3 class="text-base font-bold text-slate-900 dark:text-white">Tambah Rayon Baru</h3>
                        <p class="text-xs text-slate-500 dark:text-zinc-400 mt-0.5">Daftarkan unit rayon baru ke dalam struktur komisariat.</p>
                    </div>

                    @include('rayon.form', ['rayon' => null])
                </div>
            @endif

            <!-- Daftar & Edit Profil Lengkap Tiap Rayon -->
            <div class="bg-white dark:bg-[#111115] rounded-2xl border border-slate-200/90 dark:border-zinc-800/90 overflow-hidden shadow-2xs dark:shadow-none">
                <div class="px-6 py-4 border-b border-slate-200/80 dark:border-zinc-800/80">
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">Profil &amp; Kelola Data Rayon</h3>
                    <p class="text-xs text-slate-500 dark:text-zinc-400 mt-0.5">Perbarui identitas, kepengurusan, visi misi, logo, banner, dan sekretariat tiap rayon.</p>
                </div>

                <div class="divide-y divide-slate-200/80 dark:divide-zinc-800/80">
                    @forelse ($daftarRayon as $itemRayon)
                        <div class="p-6 space-y-5 hover:bg-slate-50/60 dark:hover:bg-[#14141a] transition">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <span class="text-sm font-extrabold text-slate-900 dark:text-white">{{ $itemRayon->nama_rayon }}</span>
                                    <span class="ml-2 text-xs font-mono text-slate-500 dark:text-zinc-400">/rayon-{{ $itemRayon->slug }}</span>
                                    @if (! empty($itemRayon->fakultas))
                                        <div class="text-xs text-slate-500 dark:text-zinc-400">
                                            {{ $itemRayon->fakultas }}
                                            @if (! empty($itemRayon->periode))
                                                &bull; Periode {{ $itemRayon->periode }}
                                            @endif
                                        </div>
                                    @endif
                                </div>

                                @if (! empty($itemRayon->slug))
                                    <a href="{{ route('rayon.show', $itemRayon->slug) }}" target="_blank" rel="noopener noreferrer" class="text-xs font-bold px-3.5 py-1.5 rounded-xl bg-slate-100 text-indigo-700 border border-slate-200 dark:bg-[#18181f] dark:text-indigo-300 dark:border-zinc-700 hover:bg-slate-200 dark:hover:bg-zinc-800 transition">
                                        Buka Halaman Rayon &rarr;
                                    </a>
                                @endif
                            </div>

                            @include('rayon.form', ['rayon' => $itemRayon])
                        </div>
                    @empty
                        <div class="p-8 text-center text-slate-500 dark:text-zinc-400 text-sm">
                            Belum ada data rayon yang terdaftar.
                        </div>
                    @endforelse
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
