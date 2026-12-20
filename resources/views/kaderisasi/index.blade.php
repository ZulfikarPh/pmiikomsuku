<x-app-layout>
    @php
        $userLogin = auth()->user();
        $adminRayonId = $userLogin?->hasRole('admin_rayon') ? $userLogin->profilAnggota?->rayon_id : null;
        $panitiaIds = $penugasanPanitiaIds ?? [];
    @endphp

    <x-slot name="header">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <span class="inline-block text-[11px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 dark:bg-indigo-500/15 dark:text-indigo-300 dark:border-indigo-500/30 mb-1">
                    Pembinaan &amp; Pelatihan
                </span>
                <h2 class="font-extrabold text-lg sm:text-xl text-slate-900 dark:text-white leading-tight tracking-tight">
                    Agenda Kaderisasi &amp; Pelatihan PMII Komisariat Sunan Kudus
                </h2>
                <p class="text-xs text-slate-500 dark:text-zinc-400 mt-0.5">
                    Pengelolaan jadwal formal, informal, nonformal &bull; Sesi rundown, absensi QR/PIN + GPS opsional, rekap nilai &amp; ACC kelulusan.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($profilAnggota && in_array($profilAnggota->jenjang_terakhir, ['Mapaba', 'PKD', 'PKL', 'PKN'], true))
                    <a href="{{ route('kaderisasi.kta') }}"
                       class="bg-amber-400 text-zinc-950 text-xs font-extrabold px-4 py-2 rounded-xl hover:bg-amber-300 transition shadow-2xs">
                        Unduh KTA PDF
                    </a>
                @endif

                @hasanyrole('superadmin|admin_komisariat|admin_rayon')
                    <a href="{{ route('kaderisasi.create') }}"
                       class="bg-indigo-600 text-white text-xs font-bold px-4 py-2 rounded-xl hover:bg-indigo-500 transition">
                        + Buat Jadwal Kaderisasi
                    </a>
                @endhasanyrole
            </div>
        </div>
    </x-slot>

    <div class="py-6 sm:py-8 bg-slate-100 dark:bg-[#09090b] min-h-screen text-slate-800 dark:text-zinc-100 transition-colors">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            {{-- Notifikasi Session --}}
            @if (session('sukses') || session('success'))
                <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 dark:bg-emerald-500/10 dark:border-emerald-500/30 dark:text-emerald-300 text-sm font-medium">
                    {{ session('sukses') ?? session('success') }}
                </div>
            @endif

            @if (session('peringatan') || session('warning'))
                <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 dark:bg-amber-500/10 dark:border-amber-500/30 dark:text-amber-200 text-sm font-medium">
                    {{ session('peringatan') ?? session('warning') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 dark:bg-rose-500/10 dark:border-rose-500/30 dark:text-rose-300 text-sm">
                    <p class="font-bold mb-1">Terjadi kendala saat memproses permintaan:</p>
                    <ul class="list-disc list-inside space-y-0.5 text-xs">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Filter Jadwal --}}
            <form method="GET"
                  action="{{ route('kaderisasi.index') }}"
                  class="bg-white dark:bg-[#111115] p-5 rounded-2xl border border-slate-200/90 dark:border-zinc-800/90 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5 shadow-2xs dark:shadow-none">
                <select name="jenis"
                        class="rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 text-sm focus:border-indigo-500 focus:ring-indigo-500/30">
                    <option value="">Semua Jenis Kaderisasi</option>
                    @foreach (['Formal', 'Informal', 'Nonformal'] as $jenis)
                        <option value="{{ $jenis }}" @selected(request('jenis') === $jenis)>{{ $jenis }}</option>
                    @endforeach
                </select>

                <select name="jenjang"
                        class="rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 text-sm focus:border-indigo-500 focus:ring-indigo-500/30">
                    <option value="">Semua Jenjang</option>
                    @foreach (['Mapaba', 'PKD', 'PKL', 'PKN', 'Lainnya'] as $jenjang)
                        <option value="{{ $jenjang }}" @selected(request('jenjang') === $jenjang)>{{ $jenjang }}</option>
                    @endforeach
                </select>

                <select name="rayon_id"
                        class="rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 text-sm focus:border-indigo-500 focus:ring-indigo-500/30">
                    <option value="">Komisariat &amp; Semua Rayon</option>
                    <option value="komisariat" @selected(request('rayon_id') === 'komisariat')>Tingkat Komisariat</option>
                    @foreach ($daftarRayon as $rayon)
                        <option value="{{ $rayon->id }}" @selected((string) request('rayon_id') === (string) $rayon->id)>
                            {{ $rayon->nama_rayon }}
                        </option>
                    @endforeach
                </select>

                <div class="flex gap-2">
                    <button type="submit"
                            class="flex-1 bg-indigo-600 text-white text-xs font-bold px-4 py-2 rounded-xl hover:bg-indigo-500 transition cursor-pointer">
                        Filter
                    </button>
                    <a href="{{ route('kaderisasi.index') }}"
                       class="bg-slate-100 text-slate-700 border border-slate-200 dark:bg-[#18181f] dark:text-zinc-300 dark:border-zinc-700/80 text-xs font-bold px-3.5 py-2 rounded-xl hover:bg-slate-200 dark:hover:bg-zinc-800 transition flex items-center">
                        Reset
                    </a>
                </div>
            </form>

            {{-- Daftar Agenda Kaderisasi --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                @forelse ($kegiatanList as $kegiatan)
                    @php
                        $pendaftaran = $pendaftaranSaya->get($kegiatan->id);
                        $canKelolaJadwal = $userLogin && (
                            $userLogin->hasAnyRole(['superadmin', 'admin_komisariat'])
                            || ($userLogin->hasRole('admin_rayon') && $adminRayonId !== null && (int) $kegiatan->rayon_id === (int) $adminRayonId)
                        );
                        $canEvaluasi = $canKelolaJadwal || in_array($kegiatan->id, $panitiaIds, true);

                        $sesiItems = $kegiatan->sesi->isNotEmpty()
                            ? $kegiatan->sesi->map(fn ($s) => [
                                'kategori' => $s->kategori_sesi,
                                'judul' => $s->judul_sesi,
                                'durasi' => $s->durasi_menit,
                            ])->all()
                            : collect($kegiatan->daftar_sesi ?? [])->map(function ($item) {
                                if (is_array($item)) {
                                    return [
                                        'kategori' => $item['kategori_sesi'] ?? ($item['kategori'] ?? null),
                                        'judul' => $item['judul_sesi'] ?? ($item['judul'] ?? json_encode($item)),
                                        'durasi' => $item['durasi_menit'] ?? ($item['durasi'] ?? null),
                                    ];
                                }

                                return [
                                    'kategori' => null,
                                    'judul' => (string) $item,
                                    'durasi' => null,
                                ];
                            })->all();

                        $sesiTerbuka = $kegiatan->sesi->filter(fn ($s) => $s->status_absensi === 'Buka' || $s->buka_absensi);
                        $absenUserBySesi = $pendaftaran ? $pendaftaran->absensi->keyBy('sesi_id') : collect();
                        $pakaiGeofence = ! is_null($kegiatan->latitude) && ! is_null($kegiatan->longitude);
                        $pendaftaranTerbuka = $kegiatan->isPendaftaranTerbuka();
                    @endphp

                    <div class="bg-white dark:bg-[#111115] rounded-2xl p-6 border border-slate-200/90 dark:border-zinc-800/90 flex flex-col justify-between space-y-4 hover:border-slate-300 dark:hover:border-zinc-700 transition shadow-2xs dark:shadow-none">
                        <div>
                            {{-- Badge Kategori, Rayon & Status --}}
                            <div class="flex flex-wrap items-center gap-2 mb-3">
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 dark:bg-indigo-500/15 dark:text-indigo-300 dark:border-indigo-500/30">
                                    {{ $kegiatan->jenis_kaderisasi }} &bull; {{ $kegiatan->jenjang }}
                                </span>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200 dark:bg-amber-500/15 dark:text-amber-300 dark:border-amber-500/30">
                                    {{ $kegiatan->rayon?->nama_rayon ?? 'Komisariat Sunan Kudus' }}
                                </span>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $pendaftaranTerbuka ? 'bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30' : 'bg-slate-100 text-slate-600 border border-slate-200 dark:bg-zinc-800 dark:text-zinc-400 dark:border-zinc-700' }}">
                                    {{ $pendaftaranTerbuka ? 'Pendaftaran Dibuka' : 'Ditutup / Penuh' }}
                                </span>
                            </div>

                            {{-- Judul & Informasi Utama --}}
                            <h3 class="text-lg font-extrabold text-slate-900 dark:text-white leading-snug">
                                {{ $kegiatan->nama_kegiatan }}
                            </h3>
                            <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1.5">
                                Tanggal:
                                <strong class="text-slate-800 dark:text-zinc-200">{{ $kegiatan->tanggal_mulai?->format('d M Y') }}</strong>
                                s.d.
                                <strong class="text-slate-800 dark:text-zinc-200">{{ $kegiatan->tanggal_selesai?->format('d M Y') }}</strong>
                            </p>
                            <p class="text-xs text-slate-500 dark:text-zinc-400 mt-0.5">
                                Lokasi:
                                <strong class="text-slate-800 dark:text-zinc-200">{{ $kegiatan->lokasi ?: 'Menyusul' }}</strong>
                                &bull; Peserta terdaftar:
                                <strong class="text-indigo-600 dark:text-indigo-300">
                                    {{ $kegiatan->peserta_count }}{{ ! is_null($kegiatan->kuota) ? '/' . $kegiatan->kuota : '' }}
                                </strong>
                            </p>

                            @if ($kegiatan->panitiaPenugasan->isNotEmpty())
                                <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">
                                    Panitia tertugas:
                                    <strong class="text-slate-800 dark:text-zinc-200">
                                        {{ $kegiatan->panitiaPenugasan->map(fn ($p) => ($p->user?->name ?? 'Panitia') . ($p->jabatan_panitia ? " ({$p->jabatan_panitia})" : ''))->implode(', ') }}
                                    </strong>
                                </p>
                            @endif

                            {{-- Daftar Sesi Rundown --}}
                            @if (! empty($sesiItems))
                                <div class="mt-3.5 pt-3 border-t border-slate-200/80 dark:border-zinc-800/80">
                                    <p class="text-xs font-bold text-slate-700 dark:text-zinc-300 mb-1.5">
                                        Sesi Rundown ({{ count($sesiItems) }} sesi):
                                    </p>
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach ($sesiItems as $sesi)
                                            <span class="text-[11px] bg-slate-50 text-slate-700 border border-slate-200 dark:bg-[#18181f] dark:text-zinc-300 dark:border-zinc-800 px-2.5 py-0.5 rounded-md">
                                                @if (! empty($sesi['kategori']))
                                                    <span class="font-bold text-indigo-600 dark:text-indigo-400">[{{ $sesi['kategori'] }}]</span>
                                                @endif
                                                {{ $sesi['judul'] }}
                                                @if (! empty($sesi['durasi']))
                                                    <span class="text-slate-400 dark:text-zinc-500">({{ $sesi['durasi'] }}m)</span>
                                                @endif
                                            </span>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            {{-- Panel Absensi Mandiri QR / PIN + GPS Opsional --}}
                            @if ($pendaftaran && $sesiTerbuka->isNotEmpty())
                                <div class="mt-3.5 pt-3 border-t border-indigo-200 dark:border-indigo-500/20 bg-indigo-50/70 dark:bg-indigo-500/5 rounded-xl p-3.5 space-y-2.5">
                                    <div class="flex flex-wrap items-center justify-between gap-1">
                                        <p class="text-xs font-extrabold text-indigo-700 dark:text-indigo-300">
                                            Absensi Mandiri Sesi Dibuka:
                                        </p>
                                        @if ($pakaiGeofence)
                                            <span class="text-[11px] font-bold text-indigo-700 bg-indigo-100 border border-indigo-200 dark:text-indigo-300 dark:bg-indigo-500/15 dark:border-indigo-500/30 px-2 py-0.5 rounded-md">
                                                Info GPS: {{ $kegiatan->radius_meter ?? 150 }}m
                                            </span>
                                        @endif
                                    </div>

                                    @foreach ($sesiTerbuka as $sesiAktif)
                                        @php
                                            $absenSaya = $absenUserBySesi->get($sesiAktif->id);
                                            $sudahHadir = $absenSaya && in_array($absenSaya->status_kehadiran, ['Hadir', 'Terlambat'], true);
                                            $formId = "form-absen-{$kegiatan->id}-{$sesiAktif->id}";
                                            $readerId = "qr-reader-{$kegiatan->id}-{$sesiAktif->id}";
                                            $actionUrl = route('kaderisasi.sesi.checkin', $sesiAktif->id);
                                        @endphp

                                        <div class="bg-white dark:bg-[#18181f] border border-slate-200 dark:border-zinc-800 rounded-xl p-3 space-y-2">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <div class="text-xs">
                                                    <span class="font-bold text-slate-900 dark:text-white">
                                                        {{ $sesiAktif->urutan }}. {{ $sesiAktif->judul_sesi }}
                                                    </span>
                                                    <span class="block text-[11px] text-slate-500 dark:text-zinc-400 mt-0.5">
                                                        Status absen:
                                                        <strong class="text-slate-800 dark:text-zinc-200">
                                                            {{ $absenSaya->status_kehadiran ?? 'Belum Absen' }}
                                                        </strong>
                                                        @if ($absenSaya && ! is_null($absenSaya->jarak_meter))
                                                            &bull; Jarak:
                                                            <strong class="text-slate-800 dark:text-zinc-200">{{ $absenSaya->jarak_meter }}m</strong>
                                                        @endif
                                                    </span>
                                                </div>

                                                @if ($sudahHadir)
                                                    <span class="text-[11px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 dark:text-emerald-300 dark:bg-emerald-500/15 dark:border-emerald-500/30 px-2.5 py-1 rounded-lg">
                                                        {{ $absenSaya->status_kehadiran }} ({{ $absenSaya->metode_absen ?? 'Mandiri' }})
                                                    </span>
                                                @else
                                                    <form id="{{ $formId }}"
                                                          action="{{ $actionUrl }}"
                                                          method="POST"
                                                          class="flex flex-wrap items-center gap-1.5">
                                                        @csrf
                                                        <input type="hidden" name="qr_token" value="">
                                                        <input type="hidden" name="latitude" value="">
                                                        <input type="hidden" name="longitude" value="">

                                                        <input type="text"
                                                               name="kode_sesi"
                                                               placeholder="PIN Sesi"
                                                               maxlength="20"
                                                               class="rounded-lg bg-slate-50 dark:bg-[#111115] border-slate-300 dark:border-zinc-700 text-slate-900 dark:text-zinc-100 text-xs px-2.5 py-1.5 w-28 font-mono uppercase">

                                                        <button type="button"
                                                                onclick="kirimAbsenPin('{{ $formId }}')"
                                                                class="bg-indigo-600 text-white text-xs font-bold px-3 py-1.5 rounded-lg hover:bg-indigo-500 transition cursor-pointer">
                                                            Kirim PIN
                                                        </button>

                                                        <button type="button"
                                                                onclick="bukaScannerQr('{{ $readerId }}', '{{ $formId }}')"
                                                                class="bg-amber-400 text-zinc-950 text-xs font-extrabold px-3 py-1.5 rounded-lg hover:bg-amber-300 transition cursor-pointer">
                                                            Scan QR
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>

                                            @if (! $sudahHadir)
                                                <div id="{{ $readerId }}"
                                                     class="hidden rounded-lg overflow-hidden border border-slate-300 dark:border-zinc-700"></div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        {{-- Footer Aksi Peserta, Pengelola & Evaluator --}}
                        <div class="pt-4 border-t border-slate-200/80 dark:border-zinc-800/80 flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($pendaftaran)
                                    <span class="text-xs font-bold px-3 py-1.5 rounded-xl bg-slate-100 text-slate-800 border border-slate-200 dark:bg-[#18181f] dark:text-zinc-200 dark:border-zinc-800">
                                        Status: {{ $pendaftaran->status_kelulusan }} &bull; Hadir {{ $pendaftaran->persen_kehadiran ?? 0 }}%
                                    </span>

                                    @if (in_array($pendaftaran->status_kelulusan, ['Lulus / ACC', 'Lulus Bersyarat'], true))
                                        <a href="{{ route('kaderisasi.piagam', $pendaftaran->id) }}"
                                           class="bg-indigo-600 text-white text-xs font-bold px-3 py-1.5 rounded-xl hover:bg-indigo-500 transition">
                                            Unduh Piagam PDF
                                        </a>
                                    @endif
                                @elseif ($pendaftaranTerbuka)
                                    @if ($kegiatan->jenis_kaderisasi === 'Formal' && $kegiatan->jenjang === 'Mapaba')
                                        <a href="{{ route('publik.kaderisasi.show', $kegiatan->slug) }}"
                                           class="bg-amber-400 text-zinc-950 text-xs font-extrabold px-4 py-2 rounded-xl hover:bg-amber-300 transition">
                                            Form Pendaftaran
                                        </a>
                                    @else
                                        <form action="{{ route('kaderisasi.daftar', $kegiatan->id) }}" method="POST">
                                            @csrf
                                            <button type="submit"
                                                    class="bg-amber-400 text-zinc-950 text-xs font-extrabold px-4 py-2 rounded-xl hover:bg-amber-300 transition cursor-pointer">
                                                Daftar Kegiatan
                                            </button>
                                        </form>
                                    @endif
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                @if ($canKelolaJadwal)
                                    <a href="{{ route('kaderisasi.edit', $kegiatan->id) }}"
                                       class="bg-slate-100 text-slate-800 border border-slate-200 dark:bg-[#18181f] dark:text-zinc-200 dark:border-zinc-700/80 text-xs font-bold px-3 py-2 rounded-xl hover:bg-slate-200 dark:hover:bg-zinc-800 transition">
                                        Edit &amp; Panitia
                                    </a>
                                @endif

                                @if ($canEvaluasi)
                                    <a href="{{ route('kaderisasi.evaluasi.panel', $kegiatan->id) }}"
                                       class="bg-amber-400 text-zinc-950 text-xs font-extrabold px-3.5 py-2 rounded-xl hover:bg-amber-300 transition">
                                        Panel Absensi &amp; ACC
                                    </a>
                                    <a href="{{ route('kaderisasi.peserta', $kegiatan->id) }}"
                                       class="bg-indigo-600 text-white text-xs font-bold px-3.5 py-2 rounded-xl hover:bg-indigo-500 transition">
                                        Data Peserta
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-span-full bg-white dark:bg-[#111115] border border-dashed border-slate-300 dark:border-zinc-800 rounded-2xl p-10 text-center text-slate-500 dark:text-zinc-400 text-sm">
                        Belum ada agenda kegiatan kaderisasi yang sesuai dengan filter.
                    </div>
                @endforelse
            </div>

            <div>
                {{ $kegiatanList->links() }}
            </div>
        </div>
    </div>

    <script src="https://unpkg.com/html5-qrcode" defer></script>
    <script>
        const activeScanners = {};

        function ekstrakTokenQr(rawText) {
            const trimmed = (rawText || '').trim();
            try {
                const url = new URL(trimmed);
                return (url.searchParams.get('qr_token') || url.searchParams.get('token') || trimmed).trim();
            } catch (_) {
                return trimmed;
            }
        }

        function submitFormSekali(form) {
            if (!form || form.dataset.submitting === '1') return;
            form.dataset.submitting = '1';
            form.querySelectorAll('button').forEach((btn) => {
                btn.disabled = true;
                btn.classList.add('opacity-60', 'cursor-not-allowed');
            });
            form.submit();
        }

        function ambilGpsOpsionalLaluSubmit(form) {
            const latInput = form.querySelector('input[name="latitude"]');
            const lngInput = form.querySelector('input[name="longitude"]');

            if (!navigator.geolocation) {
                submitFormSekali(form);
                return;
            }

            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    if (latInput) latInput.value = pos.coords.latitude.toFixed(7);
                    if (lngInput) lngInput.value = pos.coords.longitude.toFixed(7);
                    submitFormSekali(form);
                },
                () => {
                    // GPS opsional: tetap lanjut kirim meski ditolak atau tidak tersedia
                    submitFormSekali(form);
                },
                { enableHighAccuracy: false, timeout: 5000, maximumAge: 60000 }
            );
        }

        function kirimAbsenPin(formId) {
            const form = document.getElementById(formId);
            if (!form) return;

            const pinInput = form.querySelector('input[name="kode_sesi"]');
            const tokenInput = form.querySelector('input[name="qr_token"]');
            if (tokenInput) tokenInput.value = '';

            if (!pinInput || pinInput.value.trim() === '') {
                alert('Masukkan PIN sesi atau gunakan tombol Scan QR.');
                pinInput?.focus();
                return;
            }

            ambilGpsOpsionalLaluSubmit(form);
        }

        function hentikanScanner(readerId) {
            const readerEl = document.getElementById(readerId);
            const scanner = activeScanners[readerId];

            if (!scanner) {
                if (readerEl) {
                    readerEl.innerHTML = '';
                    readerEl.classList.add('hidden');
                }
                return Promise.resolve();
            }

            delete activeScanners[readerId];
            return scanner.stop()
                .catch(() => {})
                .finally(() => {
                    if (typeof scanner.clear === 'function') {
                        try { scanner.clear(); } catch (_) {}
                    }
                    if (readerEl) {
                        readerEl.innerHTML = '';
                        readerEl.classList.add('hidden');
                    }
                });
        }

        function bukaScannerQr(readerId, formId) {
            if (typeof Html5Qrcode === 'undefined') {
                alert('Scanner QR sedang dimuat, coba sesaat lagi atau masukkan PIN sesi.');
                return;
            }

            const readerEl = document.getElementById(readerId);
            const form = document.getElementById(formId);
            if (!readerEl || !form) return;

            if (activeScanners[readerId]) {
                hentikanScanner(readerId);
                return;
            }

            readerEl.classList.remove('hidden');
            const scanner = new Html5Qrcode(readerId);
            activeScanners[readerId] = scanner;

            scanner.start(
                { facingMode: 'environment' },
                { fps: 10, qrbox: { width: 200, height: 200 } },
                (decodedText) => {
                    hentikanScanner(readerId).then(() => {
                        const tokenInput = form.querySelector('input[name="qr_token"]');
                        const pinInput = form.querySelector('input[name="kode_sesi"]');
                        if (tokenInput) tokenInput.value = ekstrakTokenQr(decodedText);
                        if (pinInput) pinInput.value = '';

                        ambilGpsOpsionalLaluSubmit(form);
                    });
                }
            ).catch((err) => {
                hentikanScanner(readerId);
                alert('Tidak dapat mengakses kamera: ' + err + '. Anda tetap bisa absen menggunakan PIN Sesi.');
            });
        }

        window.addEventListener('beforeunload', () => {
            Object.keys(activeScanners).forEach((id) => hentikanScanner(id));
        });
    </script>
</x-app-layout>
