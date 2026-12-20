<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <div>
                <span class="inline-block text-[11px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 dark:bg-indigo-500/15 dark:text-indigo-300 dark:border-indigo-500/30 mb-1">
                    Meja Redaksi
                </span>
                <h2 class="font-extrabold text-lg sm:text-xl text-slate-900 dark:text-white leading-tight tracking-tight">
                    Review Naskah Publikasi
                </h2>
            </div>
            <a href="{{ route('publikasi.index') }}" class="bg-slate-100 text-slate-800 border border-slate-200 dark:bg-[#18181f] dark:text-zinc-200 dark:border-zinc-700/80 text-xs sm:text-sm font-semibold px-4 py-2 rounded-xl hover:bg-slate-200 dark:hover:bg-zinc-800 transition">
                &larr; Kembali
            </a>
        </div>
    </x-slot>

    <div class="py-6 sm:py-10 bg-slate-100 dark:bg-[#09090b] min-h-screen text-slate-800 dark:text-zinc-100 transition-colors">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <div class="bg-white dark:bg-[#111115] p-6 sm:p-8 rounded-2xl shadow-2xs dark:shadow-none border border-slate-200/90 dark:border-zinc-800/90 space-y-4">
                <div class="flex flex-wrap gap-2 text-xs font-semibold">
                    <span class="bg-indigo-50 text-indigo-700 border border-indigo-200 dark:bg-indigo-500/15 dark:text-indigo-300 dark:border-indigo-500/30 px-2.5 py-1 rounded-lg">{{ $publikasi->kategori }}</span>
                    <span class="bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-400/15 dark:text-amber-300 dark:border-amber-400/30 px-2.5 py-1 rounded-lg">{{ $publikasi->rayon->nama_rayon ?? 'Komisariat Sunan Kudus' }}</span>
                    <span class="bg-slate-100 text-slate-800 border border-slate-200 dark:bg-[#18181f] dark:text-zinc-300 dark:border-zinc-700 px-2.5 py-1 rounded-lg">Status: {{ $publikasi->status_publikasi }}</span>
                </div>

                <h3 class="text-xl sm:text-2xl font-extrabold text-slate-900 dark:text-white">{{ $publikasi->judul }}</h3>
                <p class="text-xs text-slate-500 dark:text-zinc-400">
                    Penulis: <strong class="text-slate-800 dark:text-zinc-200">{{ $publikasi->penulis->name ?? '-' }}</strong> &bull; Dikirim pada {{ $publikasi->created_at->format('d M Y H:i') }}
                </p>

                @if ($publikasi->gambar_sampul)
                    <img src="{{ asset('storage/' . $publikasi->gambar_sampul) }}" alt="{{ $publikasi->judul }}" class="w-full max-h-96 object-cover rounded-xl border border-slate-200 dark:border-zinc-800">
                @endif

                <div class="pt-4 border-t border-slate-200/80 dark:border-zinc-800/80 text-sm text-slate-800 dark:text-zinc-200 leading-relaxed whitespace-pre-line">
                    {{ $publikasi->isi_konten }}
                </div>
            </div>

            <form action="{{ route('publikasi.simpanReview', $publikasi->id) }}" method="POST" class="bg-white dark:bg-[#111115] p-6 rounded-2xl shadow-2xs dark:shadow-none border border-slate-200/90 dark:border-zinc-800/90 space-y-4">
                @csrf
                @method('PUT')

                <h4 class="font-bold text-slate-900 dark:text-white">Keputusan Pengurus / Reviewer</h4>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 dark:text-zinc-300 mb-1">Status Publikasi *</label>
                    <select name="status_publikasi" required class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 text-sm focus:border-indigo-500 focus:ring-indigo-500/30">
                        @foreach (['Menunggu Review', 'Terbit', 'Ditolak'] as $status)
                            <option value="{{ $status }}" @selected(old('status_publikasi', $publikasi->status_publikasi) === $status)>
                                {{ $status }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 dark:text-zinc-300 mb-1">Catatan Reviewer / Masukan Revisi</label>
                    <textarea name="catatan_reviewer" rows="3" placeholder="Tuliskan catatan perbaikan atau alasan jika ditolak..." class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 placeholder-slate-400 dark:placeholder-zinc-500 text-sm focus:border-indigo-500 focus:ring-indigo-500/30">{{ old('catatan_reviewer', $publikasi->catatan_reviewer) }}</textarea>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-bold px-6 py-2.5 rounded-xl shadow-2xs transition cursor-pointer">
                        Simpan Hasil Review
                    </button>
                </div>
            </form>

        </div>
    </div>
</x-app-layout>
