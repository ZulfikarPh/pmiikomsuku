<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <span class="inline-block text-[11px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 dark:bg-indigo-500/15 dark:text-indigo-300 dark:border-indigo-500/30 mb-1">
                    Profil &amp; Kaderisasi
                </span>
                <h2 class="font-extrabold text-lg sm:text-xl text-slate-900 dark:text-white leading-tight tracking-tight">
                    Detail Profil &amp; Riwayat Kaderisasi
                </h2>
                <p class="text-xs text-slate-500 dark:text-zinc-400 mt-0.5">
                    {{ $profil->user?->name }} &bull; {{ $profil->rayon?->nama_rayon ?? 'Komisariat Sunan Kudus' }}
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                @if ((int) $profil->user_id === (int) auth()->id() && $profil->bisaUnduhKta())
                    <a href="{{ route('kaderisasi.kta') }}" class="bg-amber-400 text-zinc-950 text-xs sm:text-sm font-extrabold px-4 py-2 rounded-xl hover:bg-amber-300 transition">
                        Unduh KTA PDF
                    </a>
                @endif

                @hasanyrole('superadmin|admin_komisariat|admin_rayon')
                    <a href="{{ route('anggota.index') }}" class="bg-slate-100 text-slate-800 border border-slate-200 dark:bg-[#18181f] dark:text-zinc-200 dark:border-zinc-700/80 text-xs sm:text-sm font-semibold px-4 py-2 rounded-xl hover:bg-slate-200 dark:hover:bg-zinc-800 transition">
                        Kembali ke Direktori
                    </a>
                @else
                    <a href="{{ route('dashboard') }}" class="bg-slate-100 text-slate-800 border border-slate-200 dark:bg-[#18181f] dark:text-zinc-200 dark:border-zinc-700/80 text-xs sm:text-sm font-semibold px-4 py-2 rounded-xl hover:bg-slate-200 dark:hover:bg-zinc-800 transition">
                        Kembali
                    </a>
                @endhasanyrole
            </div>
        </div>
    </x-slot>

    <div class="py-6 sm:py-10 bg-slate-100 dark:bg-[#09090b] min-h-screen text-slate-800 dark:text-zinc-100 transition-colors">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            @if (session('sukses'))
                <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 dark:bg-emerald-500/10 dark:border-emerald-500/30 dark:text-emerald-300 text-sm font-medium">
                    {{ session('sukses') }}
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

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Kartu Identitas Anggota -->
                <div class="bg-white dark:bg-[#111115] rounded-2xl p-6 shadow-2xs dark:shadow-none border border-slate-200/90 dark:border-zinc-800/90 space-y-5">
                    <div class="flex flex-col items-center text-center">
                        @if ($profil->foto)
                            <img src="{{ asset('storage/' . $profil->foto) }}" alt="{{ $profil->user?->name }}" class="w-24 h-24 rounded-full object-cover border-2 border-amber-400 shadow-2xs">
                        @else
                            <div class="w-24 h-24 rounded-full bg-indigo-50 text-indigo-700 border-2 border-amber-400 dark:bg-indigo-500/20 dark:text-amber-300 font-extrabold text-2xl flex items-center justify-center">
                                {{ strtoupper(substr($profil->user?->name ?? 'P', 0, 2)) }}
                            </div>
                        @endif

                        <h3 class="font-extrabold text-lg text-slate-900 dark:text-white mt-3">{{ $profil->user?->name }}</h3>
                        <p class="text-xs text-slate-500 dark:text-zinc-400">{{ $profil->user?->email }}</p>

                        <div class="flex flex-wrap justify-center gap-1.5 mt-3">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 dark:bg-indigo-500/15 dark:text-indigo-300 dark:border-indigo-500/30">
                                {{ $profil->jenjang_terakhir }}
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-400/15 dark:text-amber-300 dark:border-amber-400/30">
                                {{ $profil->status_keanggotaan }}
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $profil->status_aktif === 'Aktif' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30' : 'bg-rose-50 text-rose-700 border border-rose-200 dark:bg-rose-500/15 dark:text-rose-300 dark:border-rose-500/30' }}">
                                {{ $profil->status_aktif }}
                            </span>
                        </div>
                    </div>

                    <dl class="border-t border-slate-200/80 dark:border-zinc-800/80 pt-4 space-y-2.5 text-xs">
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500 dark:text-zinc-400">NIA</dt>
                            <dd class="font-mono font-bold text-slate-900 dark:text-white">{{ $profil->nia ?? 'Belum Terbit' }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500 dark:text-zinc-400">NIM</dt>
                            <dd class="font-semibold text-slate-800 dark:text-zinc-200">{{ $profil->nim ?? '-' }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500 dark:text-zinc-400">Rayon</dt>
                            <dd class="font-semibold text-indigo-700 dark:text-indigo-300 text-right">{{ $profil->rayon?->nama_rayon ?? '-' }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500 dark:text-zinc-400">Program Studi</dt>
                            <dd class="font-semibold text-slate-800 dark:text-zinc-200 text-right">{{ $profil->program_studi }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500 dark:text-zinc-400">Angkatan</dt>
                            <dd class="font-semibold text-slate-800 dark:text-zinc-200">{{ $profil->angkatan }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500 dark:text-zinc-400">Jenis Kelamin</dt>
                            <dd class="font-semibold text-slate-800 dark:text-zinc-200">{{ $profil->jenis_kelamin }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500 dark:text-zinc-400">No. WhatsApp / HP</dt>
                            <dd class="font-semibold text-slate-800 dark:text-zinc-200">{{ $profil->no_hp }}</dd>
                        </div>
                        <div class="pt-2 border-t border-slate-200/80 dark:border-zinc-800/80">
                            <dt class="text-slate-500 dark:text-zinc-400 mb-1">Alamat</dt>
                            <dd class="text-slate-800 dark:text-zinc-200 leading-relaxed">{{ $profil->alamat }}</dd>
                        </div>
                        @if ($profil->minat_bakat)
                            <div class="pt-2 border-t border-slate-200/80 dark:border-zinc-800/80">
                                <dt class="text-slate-500 dark:text-zinc-400 mb-1">Minat &amp; Bakat</dt>
                                <dd class="text-slate-800 dark:text-zinc-200 leading-relaxed">{{ $profil->minat_bakat }}</dd>
                            </div>
                        @endif
                    </dl>
                </div>

                <!-- Kolom Kanan: Form Pembaruan Status (Pengurus) & Riwayat Kaderisasi -->
                <div class="lg:col-span-2 space-y-6">
                    @if ($bolehKelola)
                        <div class="bg-white dark:bg-[#111115] rounded-2xl p-6 shadow-2xs dark:shadow-none border border-slate-200/90 dark:border-zinc-800/90 space-y-4">
                            <div>
                                <h3 class="font-bold text-base text-slate-900 dark:text-white">Pembaruan Jenjang, NIA &amp; Status Keanggotaan</h3>
                                <p class="text-xs text-slate-500 dark:text-zinc-400">Jika NIA dikosongkan untuk kader yang sudah Mapaba ke atas, sistem akan membuatkan nomor NIA otomatis.</p>
                            </div>

                            <form method="POST" action="{{ route('anggota.status.update', $profil->id) }}" class="space-y-4">
                                @csrf
                                @method('PATCH')

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 dark:text-zinc-300 mb-1">Jenjang Kaderisasi Terakhir</label>
                                        <select name="jenjang_terakhir" class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 text-sm focus:border-indigo-500 focus:ring-indigo-500/30" required>
                                            @foreach (\App\Models\ProfilAnggota::JENJANG_LIST as $jenjang)
                                                <option value="{{ $jenjang }}" @selected(old('jenjang_terakhir', $profil->jenjang_terakhir) === $jenjang)>{{ $jenjang }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 dark:text-zinc-300 mb-1">Nomor Induk Anggota (NIA)</label>
                                        <input type="text" name="nia" value="{{ old('nia', $profil->nia) }}" placeholder="Otomatis jika kosong &amp; sudah Mapaba" class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 placeholder-slate-400 dark:placeholder-zinc-500 text-sm font-mono focus:border-indigo-500 focus:ring-indigo-500/30">
                                    </div>

                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 dark:text-zinc-300 mb-1">Status Keanggotaan</label>
                                        <select name="status_keanggotaan" class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 text-sm focus:border-indigo-500 focus:ring-indigo-500/30" required>
                                            @foreach (\App\Models\ProfilAnggota::STATUS_KEANGGOTAAN_LIST as $st)
                                                <option value="{{ $st }}" @selected(old('status_keanggotaan', $profil->status_keanggotaan) === $st)>{{ $st }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 dark:text-zinc-300 mb-1">Status Aktif</label>
                                        <select name="status_aktif" class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 text-sm focus:border-indigo-500 focus:ring-indigo-500/30" required>
                                            @foreach (\App\Models\ProfilAnggota::STATUS_AKTIF_LIST as $aktif)
                                                <option value="{{ $aktif }}" @selected(old('status_aktif', $profil->status_aktif) === $aktif)>{{ $aktif }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="flex justify-end pt-2">
                                    <button type="submit" class="bg-indigo-600 text-white text-sm font-semibold px-5 py-2 rounded-xl hover:bg-indigo-500 transition cursor-pointer">
                                        Simpan Status Keanggotaan
                                    </button>
                                </div>
                            </form>
                        </div>
                    @endif

                    <!-- Riwayat Kegiatan Kaderisasi -->
                    <div class="bg-white dark:bg-[#111115] rounded-2xl p-6 shadow-2xs dark:shadow-none border border-slate-200/90 dark:border-zinc-800/90 space-y-4">
                        <div class="flex items-center justify-between">
                            <div>
                                <h3 class="font-bold text-base text-slate-900 dark:text-white">Riwayat Kaderisasi &amp; Pelatihan</h3>
                                <p class="text-xs text-slate-500 dark:text-zinc-400">Jejak keikutsertaan kegiatan formal, informal, maupun nonformal.</p>
                            </div>
                            <span class="text-xs font-bold px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 border border-slate-200 dark:bg-[#18181f] dark:text-zinc-300 dark:border-zinc-700">
                                {{ $profil->kepesertaanKaderisasi->count() }} Kegiatan
                            </span>
                        </div>

                        <div class="overflow-x-auto border border-slate-200/90 dark:border-zinc-800/90 rounded-xl">
                            <table class="min-w-full text-sm">
                                <thead class="bg-slate-50 dark:bg-[#16161d] text-slate-500 dark:text-zinc-400 text-xs uppercase border-b border-slate-200/90 dark:border-zinc-800/90">
                                    <tr>
                                        <th class="px-4 py-2.5 text-left">Nama Kegiatan</th>
                                        <th class="px-4 py-2.5 text-left">Jenis &amp; Jenjang</th>
                                        <th class="px-4 py-2.5 text-center">Kehadiran</th>
                                        <th class="px-4 py-2.5 text-center">Status</th>
                                        <th class="px-4 py-2.5 text-right">Piagam</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200/70 dark:divide-zinc-800/70">
                                    @forelse ($profil->kepesertaanKaderisasi as $riwayat)
                                        <tr class="hover:bg-slate-50 dark:hover:bg-[#18181f]/70 transition">
                                            <td class="px-4 py-3">
                                                <div class="font-semibold text-slate-900 dark:text-white">{{ $riwayat->kegiatan?->nama_kegiatan ?? '-' }}</div>
                                                <div class="text-[11px] text-slate-500 dark:text-zinc-400">
                                                    {{ $riwayat->kegiatan?->rayon?->nama_rayon ?? 'Komisariat Sunan Kudus' }} &bull;
                                                    {{ $riwayat->kegiatan?->tanggal_mulai?->format('d M Y') }}
                                                </div>
                                            </td>
                                            <td class="px-4 py-3 text-xs">
                                                <span class="font-semibold text-indigo-700 dark:text-indigo-300">{{ $riwayat->kegiatan?->jenis_kaderisasi }}</span>
                                                <span class="text-slate-500 dark:text-zinc-400">({{ $riwayat->kegiatan?->jenjang }})</span>
                                            </td>
                                            <td class="px-4 py-3 text-center text-xs font-bold text-slate-900 dark:text-white">
                                                {{ $riwayat->persen_kehadiran ?? 0 }}%
                                            </td>
                                            <td class="px-4 py-3 text-center">
                                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $riwayat->status_kelulusan === 'Lulus / ACC' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30' : 'bg-slate-100 text-slate-700 border border-slate-200 dark:bg-zinc-800 dark:text-zinc-300 dark:border-zinc-700' }}">
                                                    {{ $riwayat->status_kelulusan }}
                                                </span>
                                            </td>
                                            <td class="px-4 py-3 text-right">
                                                @if ($riwayat->status_kelulusan === 'Lulus / ACC')
                                                    <a href="{{ route('kaderisasi.piagam', $riwayat->id) }}" class="text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:underline">
                                                        Unduh PDF
                                                    </a>
                                                @else
                                                    <span class="text-xs text-slate-400 dark:text-zinc-500">-</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="px-4 py-6 text-center text-slate-500 dark:text-zinc-400 text-xs">
                                                Belum tercatat mengikuti agenda kaderisasi di sistem.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
