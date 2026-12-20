<x-app-layout>
    @php
        $rayonLabel = $profil->rayon
            ? ($profil->rayon->nama_rayon . ($profil->rayon->fakultas ? ' (' . $profil->rayon->fakultas . ')' : ''))
            : '-';
        $jenjangSaatIni = old('jenjang_terakhir', $profil->jenjang_terakhir ?? 'Belum Mapaba');
        $statusKeanggotaanSaatIni = old('status_keanggotaan', $profil->status_keanggotaan ?? 'Calon Anggota');
    @endphp

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <span class="inline-block text-[11px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 dark:bg-indigo-500/15 dark:text-indigo-300 dark:border-indigo-500/30 mb-1">
                    Profil Anggota
                </span>
                <h2 class="font-extrabold text-lg sm:text-xl text-slate-900 dark:text-white leading-tight tracking-tight">
                    Profil &amp; Data Diri Anggota
                </h2>
                <p class="text-xs text-slate-500 dark:text-zinc-400 mt-0.5">
                    Anda dapat memperbarui Foto Profil, Program Studi, Angkatan, Minat &amp; Bakat, serta Alamat.
                </p>
            </div>
        </div>
    </x-slot>

    <div class="py-6 sm:py-10 bg-slate-100 dark:bg-[#09090b] min-h-screen text-slate-800 dark:text-zinc-100 transition-colors">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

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
                    <p class="font-bold mb-1">Periksa kembali isian berikut:</p>
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('profil.update') }}" method="POST" enctype="multipart/form-data" class="bg-white dark:bg-[#111115] p-6 sm:p-8 rounded-2xl shadow-2xs dark:shadow-none border border-slate-200/90 dark:border-zinc-800/90 space-y-6">
                @csrf
                @method('PUT')

                <!-- Foto Profil (Bisa Diubah) -->
                <div class="flex flex-col sm:flex-row items-center gap-6 pb-6 border-b border-slate-200/80 dark:border-zinc-800/80">
                    <div class="shrink-0">
                        @if ($profil->foto)
                            <img src="{{ asset('storage/' . $profil->foto) }}" alt="Foto {{ $user->name }}" class="w-24 h-24 rounded-full object-cover border-2 border-indigo-600 dark:border-amber-400">
                        @else
                            <div class="w-24 h-24 rounded-full bg-indigo-50 text-indigo-700 dark:bg-indigo-500/20 dark:text-amber-300 font-extrabold text-2xl flex items-center justify-center border-2 border-indigo-600 dark:border-amber-400">
                                {{ strtoupper(substr($user->name, 0, 1)) }}
                            </div>
                        @endif
                    </div>
                    <div class="flex-1 w-full">
                        <label class="block text-sm font-semibold text-slate-700 dark:text-zinc-300 mb-1">Foto Profil (Opsional, maks. 2 MB)</label>
                        <input type="file" name="foto" accept="image/*" class="block w-full text-sm text-slate-600 dark:text-zinc-300 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 dark:file:bg-indigo-500/15 dark:file:text-indigo-300 hover:file:bg-indigo-100 dark:hover:file:bg-indigo-500/25">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <!-- Terkunci -->
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-zinc-300 mb-1">Nama Lengkap</label>
                        <input type="text" value="{{ $user->name }}" readonly aria-readonly="true" class="w-full rounded-xl bg-slate-100 dark:bg-[#16161d] border-slate-200 dark:border-zinc-800/90 text-slate-600 dark:text-zinc-400 text-sm font-medium cursor-not-allowed select-none">
                    </div>

                    <!-- Terkunci -->
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-zinc-300 mb-1">Alamat Email</label>
                        <input type="email" value="{{ $user->email }}" readonly aria-readonly="true" class="w-full rounded-xl bg-slate-100 dark:bg-[#16161d] border-slate-200 dark:border-zinc-800/90 text-slate-600 dark:text-zinc-400 text-sm font-medium cursor-not-allowed select-none">
                    </div>

                    <!-- Terkunci -->
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-zinc-300 mb-1">Fakultas / Rayon</label>
                        <input type="text" value="{{ $rayonLabel }}" readonly aria-readonly="true" class="w-full rounded-xl bg-slate-100 dark:bg-[#16161d] border-slate-200 dark:border-zinc-800/90 text-slate-600 dark:text-zinc-400 text-sm font-medium cursor-not-allowed select-none">
                    </div>

                    <!-- Bisa Diubah -->
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-zinc-300 mb-1">Program Studi *</label>
                        <input type="text" name="program_studi" value="{{ old('program_studi', $profil->program_studi) }}" placeholder="Contoh: Pendidikan Agama Islam" required class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 placeholder-slate-400 dark:placeholder-zinc-500 text-sm focus:border-indigo-500 focus:ring-indigo-500/30">
                    </div>

                    <!-- Terkunci -->
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-zinc-300 mb-1">Nomor HP / WhatsApp</label>
                        <input type="text" value="{{ $profil->no_hp ?? '-' }}" readonly aria-readonly="true" class="w-full rounded-xl bg-slate-100 dark:bg-[#16161d] border-slate-200 dark:border-zinc-800/90 text-slate-600 dark:text-zinc-400 text-sm font-medium cursor-not-allowed select-none">
                    </div>

                    <!-- Bisa Diubah -->
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-zinc-300 mb-1">Angkatan *</label>
                        <input type="number" name="angkatan" value="{{ old('angkatan', $profil->angkatan ?? date('Y')) }}" min="1990" max="{{ date('Y') + 1 }}" required class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 placeholder-slate-400 dark:placeholder-zinc-500 text-sm focus:border-indigo-500 focus:ring-indigo-500/30">
                    </div>

                    <!-- Terkunci -->
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-zinc-300 mb-1">Jenis Kelamin</label>
                        <input type="text" value="{{ $profil->jenis_kelamin ?? '-' }}" readonly aria-readonly="true" class="w-full rounded-xl bg-slate-100 dark:bg-[#16161d] border-slate-200 dark:border-zinc-800/90 text-slate-600 dark:text-zinc-400 text-sm font-medium cursor-not-allowed select-none">
                    </div>

                    <!-- Terkunci -->
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-zinc-300 mb-1">Jenjang Kaderisasi Terakhir</label>
                        <input type="text" value="{{ $jenjangSaatIni }}" readonly aria-readonly="true" class="w-full rounded-xl bg-slate-100 dark:bg-[#16161d] border-slate-200 dark:border-zinc-800/90 text-slate-600 dark:text-zinc-400 text-sm font-semibold cursor-not-allowed select-none">
                    </div>

                    <!-- Terkunci -->
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-zinc-300 mb-1">Status Keanggotaan</label>
                        <input type="text" value="{{ $statusKeanggotaanSaatIni }}" readonly aria-readonly="true" class="w-full rounded-xl bg-slate-100 dark:bg-[#16161d] border-slate-200 dark:border-zinc-800/90 text-slate-600 dark:text-zinc-400 text-sm font-semibold cursor-not-allowed select-none">
                    </div>

                    <!-- Terkunci -->
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-zinc-300 mb-1">NIM</label>
                        <input type="text" value="{{ $profil->nim ?: '-' }}" readonly aria-readonly="true" class="w-full rounded-xl bg-slate-100 dark:bg-[#16161d] border-slate-200 dark:border-zinc-800/90 text-slate-600 dark:text-zinc-400 text-sm font-medium cursor-not-allowed select-none">
                    </div>

                    <!-- Terkunci -->
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-zinc-300 mb-1">NIA / Nomor Induk Anggota</label>
                        <input type="text" value="{{ $profil->nia ?: 'Belum Terbit' }}" readonly aria-readonly="true" class="w-full rounded-xl bg-slate-100 dark:bg-[#16161d] border-slate-200 dark:border-zinc-800/90 text-slate-600 dark:text-zinc-400 text-sm font-mono font-semibold cursor-not-allowed select-none">
                    </div>
                </div>

                <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-[#16161d] border border-slate-200/90 dark:border-zinc-800 text-xs text-slate-600 dark:text-zinc-400">
                    Kolom selain <strong class="text-slate-800 dark:text-zinc-200">Foto Profil</strong>, <strong class="text-slate-800 dark:text-zinc-200">Program Studi</strong>, <strong class="text-slate-800 dark:text-zinc-200">Angkatan</strong>, <strong class="text-slate-800 dark:text-zinc-200">Minat dan Bakat</strong>, dan <strong class="text-slate-800 dark:text-zinc-200">Alamat</strong> dikunci di halaman ini. Hubungi pengurus berwenang jika ada data yang perlu disesuaikan.
                </div>

                <!-- Bisa Diubah -->
                <div>
                    <label class="block text-sm font-semibold text-slate-700 dark:text-zinc-300 mb-1">Minat dan Bakat</label>
                    <input type="text" name="minat_bakat" value="{{ old('minat_bakat', $profil->minat_bakat) }}" placeholder="Contoh: Kepenulisan, Desain Grafis, Advokasi, Public Speaking" class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 placeholder-slate-400 dark:placeholder-zinc-500 text-sm focus:border-indigo-500 focus:ring-indigo-500/30">
                </div>

                <!-- Bisa Diubah -->
                <div>
                    <label class="block text-sm font-semibold text-slate-700 dark:text-zinc-300 mb-1">Alamat *</label>
                    <textarea name="alamat" rows="3" required class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 placeholder-slate-400 dark:placeholder-zinc-500 text-sm focus:border-indigo-500 focus:ring-indigo-500/30">{{ old('alamat', $profil->alamat) }}</textarea>
                </div>

                <div class="flex justify-end pt-4 border-t border-slate-200/80 dark:border-zinc-800/80">
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-500 text-white font-semibold px-6 py-2.5 rounded-xl shadow-2xs transition cursor-pointer">
                        Simpan Data Profil
                    </button>
                </div>
            </form>

        </div>
    </div>
</x-app-layout>
