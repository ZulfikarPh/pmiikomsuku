<x-app-layout>
    @php
        $rawKomponen = $kegiatan->komponen_penilaian;
        $komponenPenilaian = [];

        if (is_array($rawKomponen) && ! empty($rawKomponen)) {
            if (array_is_list($rawKomponen)) {
                $bobotRata = round(100 / count($rawKomponen), 2);
                foreach ($rawKomponen as $idx => $item) {
                    $label = is_array($item) ? ($item['nama'] ?? 'Komponen ' . ($idx + 1)) : (string) $item;
                    $bobot = is_array($item) && isset($item['bobot']) ? (float) $item['bobot'] : $bobotRata;
                    $komponenPenilaian[\Illuminate\Support\Str::slug($label, '_')] = [
                        'label' => $label,
                        'bobot' => $bobot,
                    ];
                }
            } else {
                foreach ($rawKomponen as $key => $bobot) {
                    $komponenPenilaian[(string) $key] = [
                        'label' => ucfirst(str_replace('_', ' ', (string) $key)),
                        'bobot' => (float) $bobot,
                    ];
                }
            }
        } else {
            $komponenPenilaian = [
                'screening' => ['label' => 'Screening', 'bobot' => 20],
                'forum' => ['label' => 'Forum', 'bobot' => 30],
                'tugas' => ['label' => 'Tugas', 'bobot' => 25],
                'review' => ['label' => 'Review', 'bobot' => 25],
            ];
        }

        $totalPeserta = $kegiatan->peserta->count();
        $pesertaLulus = $kegiatan->peserta->whereIn('status_kelulusan', ['Lulus / ACC', 'Lulus Bersyarat'])->count();
        $sesiAktif = $kegiatan->sesi->first(fn ($s) => $s->status_absensi === 'Buka' || $s->buka_absensi);
    @endphp

    <x-slot name="header">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500 dark:text-zinc-400">
                    <a href="{{ route('kaderisasi.index') }}" class="hover:text-indigo-600 dark:hover:text-indigo-400 font-semibold transition">
                        ← Daftar Kaderisasi
                    </a>
                    <span>&bull;</span>
                    <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 dark:bg-indigo-500/15 dark:text-indigo-300 dark:border-indigo-500/30 font-bold">
                        {{ $kegiatan->jenis_kaderisasi }} &bull; {{ $kegiatan->jenjang }}
                    </span>
                </div>

                <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900 dark:text-white mt-1.5 tracking-tight">
                    Panel Operasional &amp; Evaluasi: {{ $kegiatan->nama_kegiatan }}
                </h2>

                <p class="text-xs sm:text-sm text-slate-600 dark:text-zinc-400 mt-0.5">
                    {{ $kegiatan->rayon?->nama_rayon ?? 'Komisariat Sunan Kudus' }}
                    &bull; {{ $kegiatan->tanggal_mulai?->translatedFormat('d M Y') }} – {{ $kegiatan->tanggal_selesai?->translatedFormat('d M Y') }}
                    &bull; Syarat Kehadiran Min. <strong class="text-slate-900 dark:text-zinc-200">{{ $kegiatan->min_persen_kehadiran }}%</strong>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('publik.kaderisasi.show', $kegiatan->slug) }}"
                   target="_blank"
                   class="px-3.5 py-2 rounded-xl text-xs font-bold bg-white dark:bg-[#18181f] border border-slate-300 dark:border-zinc-700/80 text-slate-700 dark:text-zinc-200 hover:bg-slate-50 dark:hover:bg-zinc-800 transition">
                    Lihat Halaman Publik &#8599;
                </a>

                @can('kelola', $kegiatan)
                    <a href="{{ route('kaderisasi.edit', $kegiatan) }}"
                       class="px-3.5 py-2 rounded-xl text-xs font-bold bg-indigo-600 text-white hover:bg-indigo-500 transition">
                        Pengaturan Agenda
                    </a>
                @endcan
            </div>
        </div>
    </x-slot>

    <div x-data="panelEvaluasiApp()" class="py-6 sm:py-8 bg-slate-100 dark:bg-[#09090b] min-h-screen text-slate-800 dark:text-zinc-100 transition-colors">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            {{-- Notifikasi Sukses, Peringatan & Error --}}
            @if (session('success') || session('sukses'))
                <div class="rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 dark:bg-emerald-500/10 dark:border-emerald-500/30 dark:text-emerald-300 px-4 py-3 text-sm font-medium">
                    {{ session('success') ?? session('sukses') }}
                </div>
            @endif

            @if (session('peringatan'))
                <div class="rounded-xl bg-amber-50 border border-amber-200 text-amber-800 dark:bg-amber-500/10 dark:border-amber-500/30 dark:text-amber-200 px-4 py-3 text-sm font-medium">
                    {{ session('peringatan') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-xl bg-rose-50 border border-rose-200 text-rose-800 dark:bg-rose-500/10 dark:border-rose-500/30 dark:text-rose-300 px-4 py-3 text-sm">
                    <p class="font-bold mb-1">Terjadi kesalahan validasi:</p>
                    <ul class="list-disc list-inside space-y-0.5 text-xs">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Ringkasan Statistik Cepat --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white dark:bg-[#111115] rounded-2xl border border-slate-200/90 dark:border-zinc-800/90 p-4 shadow-2xs dark:shadow-none">
                    <p class="text-xs font-medium text-slate-500 dark:text-zinc-400">Total Peserta Terdaftar</p>
                    <p class="text-2xl font-extrabold text-slate-900 dark:text-white mt-1">
                        {{ $totalPeserta }} <span class="text-xs font-normal text-slate-500 dark:text-zinc-400">peserta</span>
                    </p>
                </div>

                <div class="bg-white dark:bg-[#111115] rounded-2xl border border-slate-200/90 dark:border-zinc-800/90 p-4 shadow-2xs dark:shadow-none">
                    <p class="text-xs font-medium text-slate-500 dark:text-zinc-400">Total Sesi Kurikulum</p>
                    <p class="text-2xl font-extrabold text-indigo-600 dark:text-indigo-400 mt-1">
                        {{ $kegiatan->sesi->count() }} <span class="text-xs font-normal text-slate-500 dark:text-zinc-400">sesi</span>
                    </p>
                </div>

                <div class="bg-white dark:bg-[#111115] rounded-2xl border border-slate-200/90 dark:border-zinc-800/90 p-4 shadow-2xs dark:shadow-none">
                    <p class="text-xs font-medium text-slate-500 dark:text-zinc-400">Sesi Absensi Aktif</p>
                    @if ($sesiAktif)
                        <p class="text-base font-extrabold text-emerald-700 dark:text-emerald-400 mt-1 truncate">
                            Sesi {{ $sesiAktif->urutan }} &bull; PIN: <span class="font-mono">{{ $sesiAktif->kode_sesi }}</span>
                        </p>
                    @else
                        <p class="text-base font-semibold text-slate-400 dark:text-zinc-500 mt-1">Tidak ada yang dibuka</p>
                    @endif
                </div>

                <div class="bg-white dark:bg-[#111115] rounded-2xl border border-slate-200/90 dark:border-zinc-800/90 p-4 shadow-2xs dark:shadow-none">
                    <p class="text-xs font-medium text-slate-500 dark:text-zinc-400">Kader Dinyatakan Lulus</p>
                    <p class="text-2xl font-extrabold text-amber-600 dark:text-amber-400 mt-1">
                        {{ $pesertaLulus }} <span class="text-xs font-normal text-slate-500 dark:text-zinc-400">/ {{ $totalPeserta }}</span>
                    </p>
                </div>
            </div>

            {{-- Navigasi Tab Utama --}}
            <div class="bg-white dark:bg-[#111115] rounded-2xl border border-slate-200/90 dark:border-zinc-800/90 p-1.5 shadow-2xs dark:shadow-none inline-flex flex-wrap gap-1">
                <button type="button"
                        @click="activeTab = 'sesi'"
                        :class="activeTab === 'sesi'
                            ? 'bg-indigo-600 text-white shadow-2xs'
                            : 'text-slate-600 dark:text-zinc-400 hover:bg-slate-100 dark:hover:bg-zinc-800/60 hover:text-slate-900 dark:hover:text-white'"
                        class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition cursor-pointer">
                    1. Kontrol Absensi Sesi (QR / PIN)
                </button>

                <button type="button"
                        @click="activeTab = 'matriks'"
                        :class="activeTab === 'matriks'
                            ? 'bg-indigo-600 text-white shadow-2xs'
                            : 'text-slate-600 dark:text-zinc-400 hover:bg-slate-100 dark:hover:bg-zinc-800/60 hover:text-slate-900 dark:hover:text-white'"
                        class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition cursor-pointer">
                    2. Input Cepat Kehadiran Peserta
                </button>

                <button type="button"
                        @click="activeTab = 'evaluasi'"
                        :class="activeTab === 'evaluasi'
                            ? 'bg-indigo-600 text-white shadow-2xs'
                            : 'text-slate-600 dark:text-zinc-400 hover:bg-slate-100 dark:hover:bg-zinc-800/60 hover:text-slate-900 dark:hover:text-white'"
                        class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition cursor-pointer">
                    3. Penilaian, RTL &amp; Keputusan Kelulusan
                </button>
            </div>

            {{-- ===================================================================== --}}
            {{-- TAB 1: KONTROL ABSENSI SESI (QR / PIN DINAMIS)                         --}}
            {{-- ===================================================================== --}}
            <section x-show="activeTab === 'sesi'" class="space-y-4">
                <div class="bg-white dark:bg-[#111115] rounded-2xl border border-slate-200/90 dark:border-zinc-800/90 shadow-2xs dark:shadow-none overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-200/80 dark:border-zinc-800/80 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-base font-bold text-slate-900 dark:text-white">Kontrol Sesi &amp; PIN / QR Absensi</h3>
                            <p class="text-xs text-slate-500 dark:text-zinc-400">
                                Buka absensi saat materi dimulai. Peserta cukup memasukkan PIN atau scan QR dari proyektor tanpa perlu GPS wajib.
                            </p>
                        </div>
                    </div>

                    <div class="divide-y divide-slate-200/80 dark:divide-zinc-800/80">
                        @forelse ($kegiatan->sesi as $sesi)
                            @php
                                $sedangBuka = $sesi->status_absensi === 'Buka' || $sesi->buka_absensi;
                                $qrPayload = route('publik.kaderisasi.show', $kegiatan->slug) . '?qr_token=' . $sesi->qr_token;
                            @endphp
                            <div class="p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4 hover:bg-slate-50/60 dark:hover:bg-zinc-900/40 transition">
                                <div class="space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="px-2.5 py-0.5 rounded-md text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 dark:bg-indigo-500/15 dark:text-indigo-300 dark:border-indigo-500/30">
                                            Sesi {{ $sesi->urutan }}
                                        </span>
                                        <span class="text-xs font-medium text-slate-500 dark:text-zinc-400">{{ $sesi->kategori_sesi }}</span>
                                        @if ($sesi->wajib_hadir)
                                            <span class="px-2 py-0.5 rounded text-[11px] font-semibold bg-slate-100 text-slate-700 border border-slate-200 dark:bg-[#18181f] dark:text-zinc-300 dark:border-zinc-700">
                                                Wajib Hadir
                                            </span>
                                        @endif
                                        @if ($sedangBuka)
                                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30">
                                                &#9679; Absensi Dibuka
                                            </span>
                                        @else
                                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-600 border border-slate-200 dark:bg-[#18181f] dark:text-zinc-400 dark:border-zinc-800">
                                                Ditutup
                                            </span>
                                        @endif
                                    </div>

                                    <h4 class="text-base font-extrabold text-slate-900 dark:text-white">{{ $sesi->judul_sesi }}</h4>
                                    <p class="text-xs text-slate-500 dark:text-zinc-400">
                                        Pemateri: <strong class="text-slate-700 dark:text-zinc-200">{{ $sesi->pemateri ?: '-' }}</strong>
                                        &bull; Durasi: {{ $sesi->durasi_menit }} menit
                                        &bull; Hadir tercatat: <strong class="text-slate-700 dark:text-zinc-200">{{ $sesi->total_hadir ?? 0 }}/{{ $totalPeserta }}</strong>
                                    </p>

                                    @if ($sedangBuka)
                                        <div class="mt-2.5 inline-flex flex-wrap items-center gap-3 bg-amber-50 dark:bg-amber-500/10 border border-amber-300 dark:border-amber-500/30 rounded-xl px-3.5 py-2">
                                            <div>
                                                <span class="text-[11px] uppercase tracking-wider text-amber-800 dark:text-amber-300 block font-bold">
                                                    PIN Sesi Aktif
                                                </span>
                                                <span class="text-lg font-mono font-extrabold tracking-widest text-slate-900 dark:text-white">
                                                    {{ $sesi->kode_sesi }}
                                                </span>
                                            </div>
                                            <button type="button"
                                                    @click="openProjector(@js([
                                                        'urutan' => $sesi->urutan,
                                                        'judul' => $sesi->judul_sesi,
                                                        'kode' => $sesi->kode_sesi,
                                                        'token' => $sesi->qr_token,
                                                        'qrUrl' => 'https://api.qrserver.com/v1/create-qr-code/?size=280x280&data=' . urlencode($qrPayload),
                                                        'toleransi' => $sesi->toleransi_menit,
                                                    ]))"
                                                    class="px-3 py-1.5 rounded-lg text-xs font-extrabold bg-amber-400 text-zinc-950 hover:bg-amber-300 transition cursor-pointer">
                                                Tampilkan Layar QR / PIN
                                            </button>
                                        </div>
                                    @endif
                                </div>

                                <div class="flex flex-wrap items-center gap-2 shrink-0">
                                    @if (! $sedangBuka)
                                        <form method="POST" action="{{ route('kaderisasi.evaluasi.sesi.buka', $sesi) }}" class="flex items-center gap-2">
                                            @csrf
                                            <label class="text-xs text-slate-600 dark:text-zinc-400 flex items-center gap-1.5">
                                                Toleransi:
                                                <input type="number"
                                                       name="toleransi_menit"
                                                       value="{{ $sesi->toleransi_menit ?? 15 }}"
                                                       min="0"
                                                       max="180"
                                                       class="w-16 rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-300 dark:border-zinc-700 text-slate-900 dark:text-zinc-100 text-xs py-1.5">
                                                mnt
                                            </label>
                                            <button type="submit"
                                                    class="px-4 py-2 rounded-xl text-xs font-bold bg-emerald-600 text-white hover:bg-emerald-500 transition cursor-pointer">
                                                Buka Absensi
                                            </button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('kaderisasi.evaluasi.sesi.rotasi', $sesi) }}">
                                            @csrf
                                            <button type="submit"
                                                    class="px-3.5 py-2 rounded-xl text-xs font-extrabold bg-amber-400 text-zinc-950 hover:bg-amber-300 transition cursor-pointer">
                                                Rotasi PIN / QR
                                            </button>
                                        </form>

                                        <form method="POST" action="{{ route('kaderisasi.evaluasi.sesi.tutup', $sesi) }}">
                                            @csrf
                                            <button type="submit"
                                                    class="px-3.5 py-2 rounded-xl text-xs font-bold bg-rose-600 text-white hover:bg-rose-500 transition cursor-pointer">
                                                Tutup Absensi
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="p-8 text-center text-sm text-slate-500 dark:text-zinc-400">
                                Belum ada sesi pada kegiatan ini.
                            </div>
                        @endforelse
                    </div>
                </div>
            </section>

            {{-- ===================================================================== --}}
            {{-- TAB 2: MATRIKS INPUT CEPAT KEHADIRAN OLEH PANITIA                      --}}
            {{-- ===================================================================== --}}
            <section x-show="activeTab === 'matriks'" x-cloak class="bg-white dark:bg-[#111115] rounded-2xl border border-slate-200/90 dark:border-zinc-800/90 shadow-2xs dark:shadow-none overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200/80 dark:border-zinc-800/80 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-base font-bold text-slate-900 dark:text-white">Input Cepat Kehadiran Peserta per Sesi</h3>
                        <p class="text-xs text-slate-500 dark:text-zinc-400">
                            Catat kehadiran peserta yang terkendala perangkat/baterai atau perbarui status izin/sakit/alpa secara langsung.
                        </p>
                    </div>
                    <input type="text"
                           x-model="searchQuery"
                           placeholder="Cari nama / NIM peserta..."
                           class="w-full sm:w-64 rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-300 dark:border-zinc-700 text-slate-900 dark:text-zinc-100 text-xs focus:border-indigo-500 focus:ring-indigo-500/30">
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-zinc-800 text-xs">
                        <thead class="bg-slate-50 dark:bg-[#18181f] text-slate-600 dark:text-zinc-300 uppercase tracking-wider">
                            <tr>
                                <th class="px-4 py-3 text-left font-bold sticky left-0 bg-slate-50 dark:bg-[#18181f] z-10 border-r border-slate-200/70 dark:border-zinc-800">
                                    Peserta
                                </th>
                                <th class="px-3 py-3 text-center font-bold">Rekap</th>
                                @foreach ($kegiatan->sesi as $sesi)
                                    <th class="px-3 py-3 text-center font-bold min-w-[135px]">
                                        Sesi {{ $sesi->urutan }}
                                        <span class="block font-normal normal-case text-[11px] text-slate-500 dark:text-zinc-400 truncate max-w-[125px] mx-auto" title="{{ $sesi->judul_sesi }}">
                                            {{ $sesi->judul_sesi }}
                                        </span>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200/70 dark:divide-zinc-800/70 bg-white dark:bg-[#111115]">
                            @forelse ($kegiatan->peserta as $peserta)
                                @php
                                    $absenMap = $peserta->absensi->keyBy('sesi_id');
                                    $namaSearch = strtolower(($peserta->user?->name ?? '') . ' ' . ($peserta->user?->profilAnggota?->nim ?? ''));
                                @endphp
                                <tr x-show="matchesSearch(@js($namaSearch))" class="hover:bg-slate-50/80 dark:hover:bg-zinc-900/40 transition">
                                    <td class="px-4 py-3 sticky left-0 bg-white dark:bg-[#111115] z-10 border-r border-slate-200/70 dark:border-zinc-800">
                                        <p class="font-bold text-slate-900 dark:text-white">{{ $peserta->user?->name ?? 'Peserta' }}</p>
                                        <p class="text-[11px] text-slate-500 dark:text-zinc-400">
                                            {{ $peserta->user?->profilAnggota?->nim ?? '-' }} &bull; {{ $peserta->rayonTujuan?->nama_rayon ?? '-' }}
                                        </p>
                                    </td>

                                    <td class="px-3 py-3 text-center whitespace-nowrap">
                                        <span class="px-2 py-1 rounded-full font-bold
                                            {{ (float) $peserta->persen_kehadiran >= (float) $kegiatan->min_persen_kehadiran
                                                ? 'bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30'
                                                : 'bg-amber-50 text-amber-700 border border-amber-200 dark:bg-amber-500/15 dark:text-amber-300 dark:border-amber-500/30' }}">
                                            {{ number_format((float) $peserta->persen_kehadiran, 0) }}%
                                        </span>
                                        <span class="block text-[10px] text-slate-500 dark:text-zinc-400 mt-0.5">
                                            ({{ $peserta->jumlah_sesi_hadir }}/{{ $peserta->total_sesi_wajib }})
                                        </span>
                                    </td>

                                    @foreach ($kegiatan->sesi as $sesi)
                                        @php
                                            $statusSaatIni = $absenMap->get($sesi->id)?->status_kehadiran ?? 'Alpa';
                                        @endphp
                                        <td class="px-2.5 py-2.5 text-center">
                                            <form method="POST" action="{{ route('kaderisasi.evaluasi.sesi.absen_manual', [$sesi, $peserta]) }}">
                                                @csrf
                                                <select name="status_kehadiran"
                                                        onchange="if (!this.dataset.busy) { this.dataset.busy = '1'; this.disabled = true; this.form.submit(); }"
                                                        class="w-full rounded-xl text-xs py-1.5 px-2 font-semibold cursor-pointer
                                                            {{ in_array($statusSaatIni, ['Hadir', 'Terlambat'], true)
                                                                ? 'bg-emerald-50 text-emerald-800 border-emerald-300 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30'
                                                                : ($statusSaatIni === 'Alpa'
                                                                    ? 'bg-slate-50 text-slate-700 border-slate-300 dark:bg-[#18181f] dark:text-zinc-300 dark:border-zinc-700'
                                                                    : 'bg-amber-50 text-amber-800 border-amber-300 dark:bg-amber-500/15 dark:text-amber-300 dark:border-amber-500/30') }}">
                                                    @foreach (['Hadir', 'Terlambat', 'Izin', 'Sakit', 'Alpa'] as $opsiStatus)
                                                        <option value="{{ $opsiStatus }}" @selected($statusSaatIni === $opsiStatus)>
                                                            {{ $opsiStatus }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </form>
                                        </td>
                                    @endforeach
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ 2 + $kegiatan->sesi->count() }}" class="px-6 py-8 text-center text-slate-500 dark:text-zinc-400">
                                        Belum ada peserta terdaftar.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- ===================================================================== --}}
            {{-- TAB 3: PENILAIAN, RTL & KEPUTUSAN KELULUSAN                           --}}
            {{-- ===================================================================== --}}
            <section x-show="activeTab === 'evaluasi'" x-cloak class="space-y-4">
                <div class="bg-white dark:bg-[#111115] rounded-2xl border border-slate-200/90 dark:border-zinc-800/90 px-6 py-4 shadow-2xs dark:shadow-none flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-base font-bold text-slate-900 dark:text-white">Evaluasi Peserta, RTL &amp; Pengesahan Kelulusan</h3>
                        <div class="flex flex-wrap items-center gap-1.5 mt-1 text-xs text-slate-500 dark:text-zinc-400">
                            <span>Bobot Penilaian:</span>
                            @foreach ($komponenPenilaian as $infoKomp)
                                <span class="inline-block bg-slate-100 dark:bg-[#18181f] text-slate-700 dark:text-zinc-300 border border-slate-200 dark:border-zinc-800 px-2 py-0.5 rounded font-medium">
                                    {{ $infoKomp['label'] }} ({{ $infoKomp['bobot'] }}%)
                                </span>
                            @endforeach
                        </div>
                    </div>

                    <input type="text"
                           x-model="searchQuery"
                           placeholder="Filter nama / kelompok / NIM..."
                           class="w-full sm:w-64 rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-300 dark:border-zinc-700 text-slate-900 dark:text-zinc-100 text-xs focus:border-indigo-500 focus:ring-indigo-500/30">
                </div>

                @forelse ($kegiatan->peserta as $peserta)
                    @php
                        $memenuhiKehadiran = (float) $peserta->persen_kehadiran >= (float) $kegiatan->min_persen_kehadiran;
                        $nilaiMap = is_array($peserta->nilai_peserta) ? $peserta->nilai_peserta : [];
                        $searchEval = strtolower(
                            ($peserta->user?->name ?? '') . ' ' .
                            ($peserta->kelompok ?? '') . ' ' .
                            ($peserta->user?->profilAnggota?->nim ?? '')
                        );
                    @endphp

                    <article x-show="matchesSearch(@js($searchEval))"
                             class="bg-white dark:bg-[#111115] rounded-2xl border border-slate-200/90 dark:border-zinc-800/90 p-5 sm:p-6 shadow-2xs dark:shadow-none space-y-4">
                        {{-- Header Identitas Peserta --}}
                        <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200/80 dark:border-zinc-800/80 pb-4">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h4 class="text-base font-extrabold text-slate-900 dark:text-white">
                                        {{ $peserta->user?->name ?? 'Peserta' }}
                                    </h4>
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200 dark:bg-indigo-500/15 dark:text-indigo-300 dark:border-indigo-500/30">
                                        {{ $peserta->status_pendaftaran }}
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold
                                        {{ $peserta->status_kelulusan === 'Lulus / ACC'
                                            ? 'bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30'
                                            : ($peserta->status_kelulusan === 'Tidak Lulus'
                                                ? 'bg-rose-50 text-rose-700 border border-rose-200 dark:bg-rose-500/15 dark:text-rose-300 dark:border-rose-500/30'
                                                : 'bg-amber-50 text-amber-700 border border-amber-200 dark:bg-amber-500/15 dark:text-amber-300 dark:border-amber-500/30') }}">
                                        {{ $peserta->status_kelulusan }}
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">
                                    NIM: <strong class="text-slate-700 dark:text-zinc-200">{{ $peserta->user?->profilAnggota?->nim ?? '-' }}</strong>
                                    &bull; Prodi: {{ $peserta->user?->profilAnggota?->programStudi?->nama_prodi ?? '-' }}
                                    &bull; Rayon Tujuan: <strong class="text-slate-700 dark:text-zinc-200">{{ $peserta->rayonTujuan?->nama_rayon ?? '-' }}</strong>
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2.5 text-xs">
                                <div class="px-3 py-1.5 rounded-xl border {{ $memenuhiKehadiran
                                    ? 'bg-emerald-50 border-emerald-200 text-emerald-800 dark:bg-emerald-500/10 dark:border-emerald-500/30 dark:text-emerald-300'
                                    : 'bg-rose-50 border-rose-200 text-rose-800 dark:bg-rose-500/10 dark:border-rose-500/30 dark:text-rose-300' }}">
                                    Kehadiran: <strong>{{ $peserta->persen_kehadiran }}%</strong>
                                    ({{ $peserta->jumlah_sesi_hadir }}/{{ $peserta->total_sesi_wajib }})
                                </div>

                                <div class="px-3 py-1.5 rounded-xl bg-slate-100 dark:bg-[#18181f] text-slate-800 dark:text-zinc-200 border border-slate-200 dark:border-zinc-800">
                                    Nilai Akhir: <strong>{{ $peserta->nilai_akhir !== null ? number_format((float) $peserta->nilai_akhir, 2) : '-' }}</strong>
                                </div>

                                @if ($peserta->nomor_piagam)
                                    <a href="{{ route('kaderisasi.piagam', $peserta) }}"
                                       class="px-3 py-1.5 rounded-xl bg-amber-400 text-zinc-950 font-extrabold hover:bg-amber-300 transition">
                                        Piagam: {{ $peserta->nomor_piagam }}
                                    </a>
                                @endif
                            </div>
                        </div>

                        {{-- Form Simpan Evaluasi & Nilai --}}
                        <form method="POST" action="{{ route('kaderisasi.evaluasi.peserta.simpan', $peserta) }}" class="space-y-4">
                            @csrf
                            @method('PUT')

                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 dark:text-zinc-400 mb-1">Status Pendaftaran</label>
                                    <select name="status_pendaftaran"
                                            class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-300 dark:border-zinc-700 text-slate-900 dark:text-zinc-100 text-xs focus:border-indigo-500 focus:ring-indigo-500/30">
                                        @foreach (['Menunggu', 'Terverifikasi', 'Lolos Screening', 'Aktif', 'Ditolak'] as $stDaftar)
                                            <option value="{{ $stDaftar }}" @selected($peserta->status_pendaftaran === $stDaftar)>
                                                {{ $stDaftar }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 dark:text-zinc-400 mb-1">Kelompok / Kelas</label>
                                    <input type="text"
                                           name="kelompok"
                                           value="{{ $peserta->kelompok }}"
                                           placeholder="Contoh: Kelompok 1"
                                           class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-300 dark:border-zinc-700 text-slate-900 dark:text-zinc-100 text-xs focus:border-indigo-500 focus:ring-indigo-500/30">
                                </div>

                                @foreach ($komponenPenilaian as $keyKomponen => $infoKomp)
                                    <div>
                                        <label class="block text-[11px] font-semibold text-slate-600 dark:text-zinc-400 mb-1">
                                            Nilai {{ $infoKomp['label'] }} ({{ $infoKomp['bobot'] }}%)
                                        </label>
                                        <input type="number"
                                               step="0.01"
                                               min="0"
                                               max="100"
                                               name="nilai_peserta[{{ $keyKomponen }}]"
                                               value="{{ $nilaiMap[$keyKomponen] ?? 0 }}"
                                               class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-300 dark:border-zinc-700 text-slate-900 dark:text-zinc-100 text-xs focus:border-indigo-500 focus:ring-indigo-500/30">
                                    </div>
                                @endforeach
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 dark:text-zinc-400 mb-1">Catatan Evaluasi Forum / Screening</label>
                                    <textarea name="catatan_evaluasi"
                                              rows="2"
                                              class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-300 dark:border-zinc-700 text-slate-900 dark:text-zinc-100 text-xs focus:border-indigo-500 focus:ring-indigo-500/30"
                                              placeholder="Catatan perkembangan peserta selama forum...">{{ $peserta->catatan_evaluasi }}</textarea>
                                </div>

                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 dark:text-zinc-400 mb-1">Rencana Tindak Lanjut (RTL)</label>
                                    <textarea name="rtl"
                                              rows="2"
                                              class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-300 dark:border-zinc-700 text-slate-900 dark:text-zinc-100 text-xs focus:border-indigo-500 focus:ring-indigo-500/30"
                                              placeholder="Komitmen pendampingan / penugasan pasca-kaderisasi...">{{ $peserta->rtl }}</textarea>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                                <button type="submit"
                                        class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-800 dark:bg-zinc-200 text-white dark:text-zinc-950 hover:bg-slate-700 dark:hover:bg-white transition cursor-pointer">
                                    Simpan Nilai &amp; Evaluasi
                                </button>
                            </div>
                        </form>

                        {{-- Form Pengesahan Kelulusan --}}
                        @can('kelola', $kegiatan)
                            <form method="POST"
                                  action="{{ route('kaderisasi.evaluasi.peserta.kelulusan', $peserta) }}"
                                  class="pt-3 border-t border-dashed border-slate-200 dark:border-zinc-800 flex flex-wrap items-center justify-between gap-3">
                                @csrf
                                <div class="text-xs text-slate-600 dark:text-zinc-400">
                                    <span class="font-bold text-slate-800 dark:text-zinc-200">Pengesahan Kelulusan:</span>
                                    @if (! $memenuhiKehadiran)
                                        <span class="text-rose-600 dark:text-rose-400 font-medium">
                                            Kehadiran belum mencapai minimal {{ $kegiatan->min_persen_kehadiran }}%.
                                        </span>
                                    @else
                                        <span class="text-emerald-700 dark:text-emerald-400">
                                            Memenuhi syarat kehadiran. Lulus Mapaba otomatis menerbitkan NIA &amp; mengaktifkan role Anggota.
                                        </span>
                                    @endif
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    <select name="status_kelulusan"
                                            class="rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-300 dark:border-zinc-700 text-slate-900 dark:text-zinc-100 text-xs font-semibold focus:border-indigo-500 focus:ring-indigo-500/30">
                                        @foreach (['Lulus / ACC', 'Lulus Bersyarat', 'Tidak Lulus', 'Menunggu'] as $opsiLulus)
                                            <option value="{{ $opsiLulus }}" @selected($peserta->status_kelulusan === $opsiLulus)>
                                                {{ $opsiLulus }}
                                            </option>
                                        @endforeach
                                    </select>

                                    <button type="submit"
                                            class="px-4 py-2 rounded-xl text-xs font-bold bg-indigo-600 text-white hover:bg-indigo-500 transition cursor-pointer">
                                        Tetapkan Kelulusan
                                    </button>
                                </div>
                            </form>
                        @endcan
                    </article>
                @empty
                    <div class="bg-white dark:bg-[#111115] rounded-2xl border border-slate-200/90 dark:border-zinc-800/90 p-8 text-center text-sm text-slate-500 dark:text-zinc-400">
                        Belum ada peserta yang terdaftar pada kegiatan ini.
                    </div>
                @endforelse
            </section>
        </div>

        {{-- Modal Layar Proyektor QR & PIN Sesi --}}
        <div x-show="projectorModal.open"
             x-cloak
             class="fixed inset-0 z-50 bg-black/80 backdrop-blur-xs flex items-center justify-center p-4">
            <div @click.away="projectorModal.open = false"
                 class="bg-white dark:bg-[#111115] rounded-3xl max-w-md w-full p-6 sm:p-8 text-center shadow-2xl border border-slate-200 dark:border-zinc-800">
                <p class="text-xs font-extrabold uppercase tracking-widest text-indigo-600 dark:text-indigo-400">
                    Absensi Sesi <span x-text="projectorModal.urutan"></span>
                </p>
                <h3 class="text-lg font-extrabold text-slate-900 dark:text-white mt-1" x-text="projectorModal.judul"></h3>

                <div class="my-5 flex justify-center">
                    <img :src="projectorModal.qrUrl"
                         alt="QR Code Absensi Sesi"
                         class="w-56 h-56 rounded-2xl border-4 border-indigo-600 dark:border-indigo-400 p-2 bg-white shadow">
                </div>

                <div class="bg-amber-50 dark:bg-amber-500/10 border-2 border-amber-400 dark:border-amber-500/40 rounded-2xl py-3 px-4">
                    <p class="text-xs font-bold text-amber-800 dark:text-amber-300 uppercase tracking-wider">
                        Atau Masukkan Kode PIN Sesi
                    </p>
                    <p class="text-3xl sm:text-4xl font-mono font-black tracking-widest text-slate-900 dark:text-white mt-1"
                       x-text="projectorModal.kode"></p>
                </div>

                <p class="text-xs text-slate-500 dark:text-zinc-400 mt-3">
                    Batas toleransi tepat waktu: <strong class="text-slate-800 dark:text-zinc-200" x-text="projectorModal.toleransi"></strong> menit sejak sesi dibuka.
                </p>

                <button type="button"
                        @click="projectorModal.open = false"
                        class="mt-5 w-full py-2.5 rounded-xl text-sm font-bold bg-slate-900 dark:bg-zinc-200 text-white dark:text-zinc-950 hover:bg-slate-800 dark:hover:bg-white transition cursor-pointer">
                    Tutup Layar Proyektor
                </button>
            </div>
        </div>
    </div>

    <script>
        function panelEvaluasiApp() {
            return {
                activeTab: 'sesi',
                searchQuery: '',
                projectorModal: {
                    open: false,
                    urutan: '',
                    judul: '',
                    kode: '',
                    token: '',
                    qrUrl: '',
                    toleransi: 15,
                },
                matchesSearch(text) {
                    if (!this.searchQuery.trim()) return true;
                    return text.includes(this.searchQuery.trim().toLowerCase());
                },
                openProjector(data) {
                    this.projectorModal = {
                        open: true,
                        ...data,
                    };
                }
            };
        }
    </script>
</x-app-layout>
