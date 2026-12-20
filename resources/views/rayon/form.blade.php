@php
    $isEdit = isset($rayon) && !empty($rayon?->id);
    $actionUrl = $actionUrl ?? ($isEdit ? route('organisasi.rayon.update', $rayon->id) : route('organisasi.rayon.store'));
    $formMethod = $formMethod ?? ($isEdit ? 'PUT' : 'POST');
@endphp

<form action="{{ $actionUrl }}" method="POST" enctype="multipart/form-data" class="space-y-5">
    @csrf
    @if (strtoupper($formMethod) !== 'POST')
        @method($formMethod)
    @endif

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
            <label class="block text-xs font-bold text-slate-700 dark:text-zinc-300 mb-1.5">Nama Rayon *</label>
            <input
                type="text"
                name="nama_rayon"
                value="{{ old('nama_rayon', $rayon->nama_rayon ?? '') }}"
                placeholder="Contoh: Rayon Tarbiyah"
                required
                class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 placeholder-slate-400 dark:placeholder-zinc-500 text-sm focus:border-indigo-500 focus:ring-indigo-500/30"
            >
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 dark:text-zinc-300 mb-1.5">Fakultas *</label>
            <input
                type="text"
                name="fakultas"
                value="{{ old('fakultas', $rayon->fakultas ?? '') }}"
                placeholder="Contoh: Fakultas Tarbiyah"
                required
                class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 placeholder-slate-400 dark:placeholder-zinc-500 text-sm focus:border-indigo-500 focus:ring-indigo-500/30"
            >
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 dark:text-zinc-300 mb-1.5">Periode Kepengurusan</label>
            <input
                type="text"
                name="periode"
                value="{{ old('periode', $rayon->periode ?? '') }}"
                placeholder="Contoh: 2025–2026"
                class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 placeholder-slate-400 dark:placeholder-zinc-500 text-sm focus:border-indigo-500 focus:ring-indigo-500/30"
            >
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 dark:text-zinc-300 mb-1.5">Ketua Rayon</label>
            <input
                type="text"
                name="ketua_nama"
                value="{{ old('ketua_nama', $rayon->ketua_nama ?? '') }}"
                placeholder="Nama lengkap Ketua Rayon"
                class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 placeholder-slate-400 dark:placeholder-zinc-500 text-sm focus:border-indigo-500 focus:ring-indigo-500/30"
            >
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 dark:text-zinc-300 mb-1.5">Sekretaris Rayon</label>
            <input
                type="text"
                name="sekretaris_nama"
                value="{{ old('sekretaris_nama', $rayon->sekretaris_nama ?? '') }}"
                placeholder="Nama lengkap Sekretaris Rayon"
                class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 placeholder-slate-400 dark:placeholder-zinc-500 text-sm focus:border-indigo-500 focus:ring-indigo-500/30"
            >
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 dark:text-zinc-300 mb-1.5">Kontak / WhatsApp</label>
            <input
                type="text"
                name="kontak"
                value="{{ old('kontak', $rayon->kontak ?? '') }}"
                placeholder="08xxxxxxxxxx"
                class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 placeholder-slate-400 dark:placeholder-zinc-500 text-sm focus:border-indigo-500 focus:ring-indigo-500/30"
            >
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 dark:text-zinc-300 mb-1.5">Sekretariat Rayon</label>
            <input
                type="text"
                name="sekretariat"
                value="{{ old('sekretariat', $rayon->sekretariat ?? '') }}"
                placeholder="Alamat sekretariat rayon"
                class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 placeholder-slate-400 dark:placeholder-zinc-500 text-sm focus:border-indigo-500 focus:ring-indigo-500/30"
            >
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 dark:text-zinc-300 mb-1.5">Instagram</label>
            <input
                type="text"
                name="instagram"
                value="{{ old('instagram', $rayon->instagram ?? '') }}"
                placeholder="@pmii.rayon..."
                class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 placeholder-slate-400 dark:placeholder-zinc-500 text-sm focus:border-indigo-500 focus:ring-indigo-500/30"
            >
        </div>

        <div class="flex items-end pb-2">
            <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                <input type="hidden" name="is_aktif" value="0">
                <input
                    type="checkbox"
                    name="is_aktif"
                    value="1"
                    @checked((bool) old('is_aktif', $rayon->is_aktif ?? true))
                    class="rounded border-slate-300 dark:border-zinc-700 bg-slate-50 dark:bg-[#18181f] text-indigo-600 focus:ring-indigo-500/30"
                >
                <span class="text-xs font-semibold text-slate-700 dark:text-zinc-300">Rayon Aktif</span>
            </label>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label class="block text-xs font-bold text-slate-700 dark:text-zinc-300 mb-1.5">Logo Rayon</label>
            <div class="flex items-center gap-3">
                @if (! empty($rayon?->logo))
                    <img src="{{ asset('storage/' . $rayon->logo) }}" alt="Logo Rayon" class="w-11 h-11 rounded-xl object-contain bg-slate-100 dark:bg-[#18181f] p-1 border border-slate-200 dark:border-zinc-700 shrink-0">
                @endif
                <input
                    type="file"
                    name="logo"
                    accept="image/*"
                    class="flex-1 rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-700 dark:text-zinc-300 text-xs p-2 file:mr-2.5 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-slate-200 dark:file:bg-zinc-800 file:text-slate-800 dark:file:text-zinc-200"
                >
            </div>
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 dark:text-zinc-300 mb-1.5">Banner Hero Rayon</label>
            <div class="flex items-center gap-3">
                @if (! empty($rayon?->banner))
                    <img src="{{ asset('storage/' . $rayon->banner) }}" alt="Banner Rayon" class="w-20 h-11 rounded-xl object-cover bg-slate-100 dark:bg-[#18181f] border border-slate-200 dark:border-zinc-700 shrink-0">
                @endif
                <input
                    type="file"
                    name="banner"
                    accept="image/*"
                    class="flex-1 rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-700 dark:text-zinc-300 text-xs p-2 file:mr-2.5 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-slate-200 dark:file:bg-zinc-800 file:text-slate-800 dark:file:text-zinc-200"
                >
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label class="block text-xs font-bold text-slate-700 dark:text-zinc-300 mb-1.5">Deskripsi Singkat Rayon</label>
            <textarea
                name="deskripsi"
                rows="3"
                placeholder="Profil singkat dan fokus gerak rayon..."
                class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 placeholder-slate-400 dark:placeholder-zinc-500 text-sm focus:border-indigo-500 focus:ring-indigo-500/30"
            >{{ old('deskripsi', $rayon->deskripsi ?? '') }}</textarea>
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 dark:text-zinc-300 mb-1.5">Visi &amp; Misi Rayon</label>
            <textarea
                name="visi_misi"
                rows="3"
                placeholder="Visi dan misi rayon..."
                class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 placeholder-slate-400 dark:placeholder-zinc-500 text-sm focus:border-indigo-500 focus:ring-indigo-500/30"
            >{{ old('visi_misi', $rayon->visi_misi ?? '') }}</textarea>
        </div>
    </div>

    <div class="flex justify-end pt-2">
        <button
            type="submit"
            class="{{ $isEdit ? 'bg-indigo-600 hover:bg-indigo-500 text-white' : 'bg-amber-400 hover:bg-amber-300 text-zinc-950 font-extrabold' }} text-xs font-bold px-5 py-2.5 rounded-xl transition cursor-pointer"
        >
            {{ $isEdit ? 'Simpan Perubahan Rayon' : '+ Tambah Rayon' }}
        </button>
    </div>
</form>
