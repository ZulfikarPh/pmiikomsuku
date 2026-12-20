<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <div>
                <span class="inline-block text-[11px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 dark:bg-indigo-500/15 dark:text-indigo-300 dark:border-indigo-500/30 mb-1">
                    Kirim Karya Kader
                </span>
                <h2 class="font-extrabold text-lg sm:text-xl text-slate-900 dark:text-white leading-tight tracking-tight">
                    Kirim Karya Tulis / Berita / Artikel
                </h2>
                <p class="text-xs text-slate-500 dark:text-zinc-400 mt-0.5">
                    Bagikan berita kegiatan, artikel, opini, maupun karya kader PMII Komisariat Sunan Kudus.
                </p>
            </div>
            <a href="{{ route('publikasi.index') }}" class="bg-slate-100 text-slate-800 border border-slate-200 dark:bg-[#18181f] dark:text-zinc-200 dark:border-zinc-700/80 text-xs sm:text-sm font-semibold px-4 py-2 rounded-xl hover:bg-slate-200 dark:hover:bg-zinc-800 transition">
                &larr; Kembali
            </a>
        </div>
    </x-slot>

    <div class="py-6 sm:py-10 bg-slate-100 dark:bg-[#09090b] min-h-screen text-slate-800 dark:text-zinc-100 transition-colors">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">

            @if ($errors->any())
                <div class="mb-4 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 dark:bg-rose-500/10 dark:border-rose-500/30 dark:text-rose-300 text-sm">
                    <p class="font-bold mb-1">Periksa kembali isian berikut:</p>
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('publikasi.store') }}" method="POST" enctype="multipart/form-data" class="bg-white dark:bg-[#111115] p-6 sm:p-8 rounded-2xl shadow-2xs dark:shadow-none border border-slate-200/90 dark:border-zinc-800/90 space-y-5">
                @csrf

                <div>
                    <label class="block text-sm font-semibold text-slate-700 dark:text-zinc-300 mb-1">Judul Tulisan *</label>
                    <input type="text" name="judul" value="{{ old('judul') }}" placeholder="Judul berita, artikel, opini, atau karya kader..." required class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 placeholder-slate-400 dark:placeholder-zinc-500 text-sm focus:border-indigo-500 focus:ring-indigo-500/30">
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-zinc-300 mb-1">Kategori *</label>
                        <select name="kategori" required class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 text-sm focus:border-indigo-500 focus:ring-indigo-500/30">
                            @foreach (\App\Models\Publikasi::KATEGORI_LIST as $kat)
                                <option value="{{ $kat }}" @selected(old('kategori') === $kat)>{{ $kat }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-zinc-300 mb-1">Lingkup Rayon / Komisariat</label>
                        <select name="rayon_id" class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 text-sm focus:border-indigo-500 focus:ring-indigo-500/30">
                            <option value="">Komisariat Sunan Kudus (Umum)</option>
                            @foreach ($daftarRayon as $rayon)
                                <option value="{{ $rayon->id }}" @selected((string) old('rayon_id', $rayonBawaan) === (string) $rayon->id)>
                                    {{ $rayon->nama_rayon }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 dark:text-zinc-300 mb-1">Gambar Sampul (Opsional, maks. 2 MB)</label>
                    <input type="file" name="gambar_sampul" accept="image/*" class="block w-full text-sm text-slate-600 dark:text-zinc-300 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 dark:file:bg-indigo-500/15 dark:file:text-indigo-300 hover:file:bg-indigo-100 dark:hover:file:bg-indigo-500/25">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 dark:text-zinc-300 mb-1">Isi Tulisan *</label>
                    <textarea name="isi_konten" rows="10" required placeholder="Tuliskan isi berita, artikel, atau karya kader di sini (minimal 30 karakter)..." class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 placeholder-slate-400 dark:placeholder-zinc-500 text-sm leading-relaxed focus:border-indigo-500 focus:ring-indigo-500/30">{{ old('isi_konten') }}</textarea>
                </div>

                @hasanyrole('superadmin|admin_komisariat')
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-zinc-300 mb-1">Status Awal (Khusus Pengurus Komisariat / Superadmin)</label>
                        <select name="status_publikasi" class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 text-sm focus:border-indigo-500 focus:ring-indigo-500/30">
                            <option value="Menunggu Review" @selected(old('status_publikasi') === 'Menunggu Review')>Masuk Antrean Review</option>
                            <option value="Terbit" @selected(old('status_publikasi') === 'Terbit')>Langsung Terbitkan</option>
                        </select>
                    </div>
                @endhasanyrole

                <div class="flex justify-end gap-3 pt-4 border-t border-slate-200/80 dark:border-zinc-800/80">
                    <a href="{{ route('publikasi.index') }}" class="px-4 py-2.5 rounded-xl bg-slate-100 text-slate-700 border border-slate-200 dark:bg-[#18181f] dark:text-zinc-300 dark:border-zinc-700 text-sm font-medium hover:bg-slate-200 dark:hover:bg-zinc-800 transition">
                        Batal
                    </a>
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-semibold px-6 py-2.5 rounded-xl shadow-2xs transition cursor-pointer">
                        Kirim Publikasi
                    </button>
                </div>
            </form>

        </div>
    </div>
</x-app-layout>
