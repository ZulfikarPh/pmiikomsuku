<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <span class="inline-block text-[11px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 dark:bg-indigo-500/15 dark:text-indigo-300 dark:border-indigo-500/30 mb-1">
                    Sekretariat &amp; Persuratan
                </span>
                <h2 class="font-extrabold text-lg sm:text-xl text-slate-900 dark:text-white leading-tight tracking-tight">
                    Administrasi &amp; Arsip Organisasi
                </h2>
                <p class="text-xs text-slate-500 dark:text-zinc-400 mt-0.5">
                    Pengajuan surat kader, ACC &amp; tanda tangan Ketua, penomoran otomatis PMII, cetak surat resmi, dan buku agenda arsip.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @hasanyrole('superadmin|admin_komisariat|admin_rayon')
                    <form method="POST" action="{{ route('administrasi.import.excel') }}" enctype="multipart/form-data" class="flex items-center gap-2 bg-slate-50 dark:bg-[#18181f] border border-slate-200 dark:border-zinc-800 rounded-xl px-3 py-1.5">
                        @csrf
                        <input type="file" name="file_excel" accept=".csv,.xls,.xlsx,.txt" required class="text-xs text-slate-700 dark:text-zinc-300 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-amber-400 file:text-zinc-950 hover:file:bg-amber-300 max-w-[190px]">
                        <button type="submit" class="bg-amber-400 text-zinc-950 text-xs font-extrabold px-3 py-1.5 rounded-lg hover:bg-amber-300 transition cursor-pointer">
                            Impor
                        </button>
                    </form>

                    <a href="{{ route('administrasi.export.excel', ['tipe' => 'arsip']) }}" class="bg-emerald-600 text-white text-xs font-bold px-3.5 py-2 rounded-xl hover:bg-emerald-500 transition">
                        Ekspor Arsip (.xls)
                    </a>
                @endhasanyrole

                <a href="{{ route('administrasi.export.excel', ['tipe' => 'pengajuan']) }}" class="bg-slate-100 text-slate-800 border border-slate-200 dark:bg-[#18181f] dark:text-zinc-200 dark:border-zinc-700/80 text-xs font-bold px-3.5 py-2 rounded-xl hover:bg-slate-200 dark:hover:bg-zinc-800 transition">
                    Ekspor Pengajuan (.xls)
                </a>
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

            <!-- 4 Stat Cards Ber-Bar-Chart -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                <x-humdash-stat-card
                    title="Surat Masuk"
                    :value="number_format($statistik['surat_masuk'] ?? 0)"
                    delta="Agenda"
                    :positive="true"
                    caption="Arsip surat diterima unit"
                    accent="blue"
                    :bars="[20, 35, 28, 45, 40, 58, 52, 65, 60, 72, 66, 76]"
                />

                <x-humdash-stat-card
                    title="Surat Keluar"
                    :value="number_format($statistik['surat_keluar'] ?? 0)"
                    delta="Terbit"
                    :positive="true"
                    caption="Arsip surat keluar tercatat"
                    accent="cyan"
                    :bars="[25, 38, 42, 50, 48, 62, 58, 70, 66, 78, 74, 84]"
                />

                <x-humdash-stat-card
                    title="Menunggu Proses"
                    :value="number_format($statistik['menunggu'] ?? 0)"
                    delta="Antrean"
                    :positive="false"
                    caption="Diajukan atau sedang diproses"
                    accent="amber"
                    :bars="[15, 25, 22, 32, 28, 36, 30, 40, 34, 38, 29, 24]"
                />

                <x-humdash-stat-card
                    title="Disetujui"
                    :value="number_format($statistik['disetujui'] ?? 0)"
                    delta="Siap Cetak"
                    :positive="true"
                    caption="Surat resmi telah disetujui"
                    accent="emerald"
                    :bars="[22, 34, 40, 52, 49, 64, 60, 74, 70, 82, 78, 86]"
                />
            </div>

            <!-- Form Ajukan Permohonan Surat Resmi -->
            <div class="bg-white dark:bg-[#111115] rounded-2xl p-6 border border-slate-200/90 dark:border-zinc-800/90 space-y-4 shadow-2xs dark:shadow-none">
                <div class="border-b border-slate-200/80 dark:border-zinc-800/80 pb-3">
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">Ajukan Permohonan Surat Resmi</h3>
                    <p class="text-xs text-slate-500 dark:text-zinc-400 mt-0.5">
                        Ajukan Surat Rekomendasi, Surat Mandat, Surat Keterangan Aktif, atau Surat Pengantar.
                    </p>
                </div>

                <form method="POST" action="{{ route('administrasi.pengajuan.store') }}" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    @csrf

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-zinc-300 mb-1.5">Jenis Surat *</label>
                        <select name="jenis_surat" required class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 text-sm focus:border-indigo-500 focus:ring-indigo-500/30">
                            <option value="Surat Rekomendasi">Surat Rekomendasi</option>
                            <option value="Surat Mandat">Surat Mandat</option>
                            <option value="Surat Keterangan Aktif">Surat Keterangan Aktif</option>
                            <option value="Surat Pengantar">Surat Pengantar</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-zinc-300 mb-1.5">Tujuan Instansi / Pihak *</label>
                        <input type="text" name="tujuan_instansi" required placeholder="Contoh: PC PMII Kabupaten Kudus" class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 placeholder-slate-400 dark:placeholder-zinc-500 text-sm focus:border-indigo-500 focus:ring-indigo-500/30">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-zinc-300 mb-1.5">Tanggal Dibutuhkan *</label>
                        <input type="date" name="tanggal_dibutuhkan" required class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 text-sm focus:border-indigo-500 focus:ring-indigo-500/30">
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 dark:text-zinc-300 mb-1.5">Perihal / Nama Agenda *</label>
                        <input type="text" name="perihal" required placeholder="Contoh: Permohonan Rekomendasi Peserta PKD" class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 placeholder-slate-400 dark:placeholder-zinc-500 text-sm focus:border-indigo-500 focus:ring-indigo-500/30">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-zinc-300 mb-1.5">Unit Tujuan Surat</label>
                        <select name="rayon_id" class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 text-sm focus:border-indigo-500 focus:ring-indigo-500/30">
                            <option value="">Komisariat Sunan Kudus</option>
                            @foreach ($daftarRayon ?? [] as $rayon)
                                <option value="{{ $rayon->id }}">{{ $rayon->nama_rayon }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="md:col-span-3">
                        <label class="block text-xs font-bold text-slate-700 dark:text-zinc-300 mb-1.5">Keterangan Tambahan</label>
                        <textarea name="keterangan" rows="2" placeholder="Catatan pendukung permohonan surat..." class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 placeholder-slate-400 dark:placeholder-zinc-500 text-sm focus:border-indigo-500 focus:ring-indigo-500/30"></textarea>
                    </div>

                    <div class="md:col-span-3 flex justify-end">
                        <button type="submit" class="bg-indigo-600 text-white text-xs font-bold px-5 py-2.5 rounded-xl hover:bg-indigo-500 transition cursor-pointer">
                            Kirim Permohonan Surat
                        </button>
                    </div>
                </form>
            </div>

            <!-- Tabel Daftar Permohonan Surat -->
            <div class="bg-white dark:bg-[#111115] rounded-2xl border border-slate-200/90 dark:border-zinc-800/90 overflow-hidden shadow-2xs dark:shadow-none">
                <div class="px-6 py-4 border-b border-slate-200/80 dark:border-zinc-800/80 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-slate-900 dark:text-white">Daftar Permohonan Surat</h3>
                        <p class="text-xs text-slate-500 dark:text-zinc-400">Pantau status verifikasi, penomoran, ACC Ketua, dan cetak surat.</p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200/90 dark:divide-zinc-800/90 text-xs">
                        <thead class="bg-slate-50 dark:bg-[#16161d] text-slate-500 dark:text-zinc-400 font-bold uppercase tracking-wider">
                            <tr>
                                <th class="px-5 py-3.5 text-left">Pemohon &amp; Jenis</th>
                                <th class="px-4 py-3.5 text-left">Perihal &amp; Tujuan</th>
                                <th class="px-4 py-3.5 text-left">No. Surat</th>
                                <th class="px-4 py-3.5 text-center">Status</th>
                                <th class="px-5 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200/70 dark:divide-zinc-800/70">
                            @forelse ($pengajuanList ?? [] as $p)
                                @php
                                    $statusBadge = match ($p->status) {
                                        'Disetujui', 'Selesai', 'Terbit' => 'bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30',
                                        'Ditolak' => 'bg-rose-50 text-rose-700 border border-rose-200 dark:bg-rose-500/15 dark:text-rose-300 dark:border-rose-500/30',
                                        default => 'bg-amber-50 text-amber-700 border border-amber-200 dark:bg-amber-500/15 dark:text-amber-300 dark:border-amber-500/30',
                                    };
                                @endphp
                                <tr class="hover:bg-slate-50 dark:hover:bg-[#18181f]/70 transition">
                                    <td class="px-5 py-3.5 align-middle">
                                        <div class="font-bold text-sm text-slate-900 dark:text-white">{{ $p->user?->name ?? '-' }}</div>
                                        <div class="text-[11px] text-indigo-600 dark:text-indigo-300 font-semibold mt-0.5">{{ $p->jenis_surat }}</div>
                                    </td>
                                    <td class="px-4 py-3.5 align-middle">
                                        <div class="font-bold text-slate-800 dark:text-zinc-100">{{ $p->perihal }}</div>
                                        <div class="text-[11px] text-slate-500 dark:text-zinc-400 mt-0.5">Tujuan: {{ $p->tujuan_instansi }}</div>
                                    </td>
                                    <td class="px-4 py-3.5 align-middle font-mono text-slate-700 dark:text-zinc-300">
                                        {{ $p->nomor_surat ?? 'Belum terbit' }}
                                    </td>
                                    <td class="px-4 py-3.5 align-middle text-center">
                                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold {{ $statusBadge }}">
                                            {{ $p->status }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 align-middle text-right space-x-1.5">
                                        <a href="{{ route('administrasi.pengajuan.cetak', $p->id) }}" target="_blank" class="inline-block bg-slate-100 text-slate-800 border border-slate-200 dark:bg-[#18181f] dark:text-zinc-200 dark:border-zinc-700 text-xs font-bold px-3 py-1.5 rounded-xl hover:bg-slate-200 dark:hover:bg-zinc-800 transition">
                                            Cetak
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-8 text-center text-slate-500 dark:text-zinc-400 text-sm">
                                        Belum ada data permohonan surat.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Buku Agenda Arsip Surat -->
            <div class="bg-white dark:bg-[#111115] rounded-2xl border border-slate-200/90 dark:border-zinc-800/90 overflow-hidden shadow-2xs dark:shadow-none">
                <div class="px-6 py-4 border-b border-slate-200/80 dark:border-zinc-800/80 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-slate-900 dark:text-white">Buku Agenda Arsip Surat</h3>
                        <p class="text-xs text-slate-500 dark:text-zinc-400">Catatan arsip surat masuk dan surat keluar organisasi.</p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200/90 dark:divide-zinc-800/90 text-xs">
                        <thead class="bg-slate-50 dark:bg-[#16161d] text-slate-500 dark:text-zinc-400 font-bold uppercase tracking-wider">
                            <tr>
                                <th class="px-5 py-3.5 text-left">Arah / Jenis</th>
                                <th class="px-4 py-3.5 text-left">Nomor &amp; Perihal</th>
                                <th class="px-4 py-3.5 text-left">Tanggal</th>
                                <th class="px-4 py-3.5 text-center">Status</th>
                                <th class="px-5 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200/70 dark:divide-zinc-800/70">
                            @forelse ($arsipList ?? [] as $arsip)
                                <tr class="hover:bg-slate-50 dark:hover:bg-[#18181f]/70 transition">
                                    <td class="px-5 py-3.5 align-middle font-bold text-indigo-600 dark:text-indigo-300">
                                        {{ $arsip->jenis_arsip ?? ($arsip->arah ?? 'Arsip') }}
                                    </td>
                                    <td class="px-4 py-3.5 align-middle">
                                        <div class="font-bold text-slate-900 dark:text-white">{{ $arsip->perihal ?? '-' }}</div>
                                        <div class="text-[11px] font-mono text-slate-500 dark:text-zinc-400 mt-0.5">{{ $arsip->nomor_surat ?? '-' }}</div>
                                    </td>
                                    <td class="px-4 py-3.5 align-middle text-slate-700 dark:text-zinc-300">
                                        {{ $arsip->tanggal_surat ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3.5 align-middle text-center">
                                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-slate-100 text-slate-700 border border-slate-200 dark:bg-zinc-800 dark:text-zinc-200 dark:border-zinc-700">
                                            {{ $arsip->status ?? 'Tercatat' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 align-middle text-right">
                                        <form method="POST" action="{{ route('administrasi.arsip.status', $arsip->id) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="bg-slate-100 text-slate-800 border border-slate-200 dark:bg-[#18181f] dark:text-zinc-200 dark:border-zinc-700 text-xs font-bold px-3 py-1.5 rounded-xl hover:bg-slate-200 dark:hover:bg-zinc-800 transition cursor-pointer">
                                                Ubah Status
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-8 text-center text-slate-500 dark:text-zinc-400 text-sm">
                                        Belum ada arsip surat tercatat.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
