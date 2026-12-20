<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <span class="inline-block text-[11px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 dark:bg-indigo-500/15 dark:text-indigo-300 dark:border-indigo-500/30 mb-1">
                    Evaluasi &amp; Kelulusan
                </span>
                <h2 class="font-extrabold text-lg sm:text-xl text-slate-900 dark:text-white leading-tight tracking-tight">
                    Kelola Peserta &amp; Evaluasi
                </h2>
                <p class="text-xs text-slate-500 dark:text-zinc-400 mt-0.5">
                    {{ $kegiatan->nama_kegiatan }} &bull; {{ $kegiatan->jenis_kaderisasi }} ({{ $kegiatan->jenjang }})
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('kaderisasi.index') }}" class="bg-slate-100 text-slate-800 border border-slate-200 dark:bg-[#18181f] dark:text-zinc-200 dark:border-zinc-700/80 text-xs sm:text-sm font-semibold px-4 py-2 rounded-xl hover:bg-slate-200 dark:hover:bg-zinc-800 transition">
                    Kembali ke Agenda
                </a>
                @if ($bolehKelolaJadwal)
                    <a href="{{ route('kaderisasi.edit', $kegiatan) }}" class="bg-indigo-600 text-white text-xs sm:text-sm font-semibold px-4 py-2 rounded-xl hover:bg-indigo-500 transition">
                        Edit Agenda &amp; Panitia
                    </a>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="py-6 sm:py-10 bg-slate-100 dark:bg-[#09090b] min-h-screen text-slate-800 dark:text-zinc-100 transition-colors">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if (session('sukses'))
                <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 dark:bg-emerald-500/10 dark:border-emerald-500/30 dark:text-emerald-300 text-sm font-medium">
                    {{ session('sukses') }}
                </div>
            @endif

            @if (session('peringatan'))
                <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 dark:bg-amber-400/10 dark:border-amber-400/30 dark:text-amber-300 text-sm font-medium">
                    {{ session('peringatan') }}
                </div>
            @endif

            <!-- Kontrol Buka/Tutup Sesi Absensi -->
            @if ($kegiatan->sesi->isNotEmpty())
                <div class="bg-white dark:bg-[#111115] rounded-2xl p-6 shadow-2xs dark:shadow-none border border-slate-200/90 dark:border-zinc-800/90 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="font-bold text-base text-slate-900 dark:text-white">Kontrol Sesi Absensi (QR &amp; PIN)</h3>
                            <p class="text-xs text-slate-500 dark:text-zinc-400">
                                Buka sesi untuk mengaktifkan QR Code &amp; PIN 6-digit.
                                @if (! is_null($kegiatan->latitude) && ! is_null($kegiatan->longitude))
                                    Geofencing aktif: radius <strong class="text-slate-800 dark:text-zinc-200">{{ $kegiatan->radius_meter ?? 150 }}m</strong>.
                                @endif
                            </p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach ($kegiatan->sesi as $sesi)
                            <div class="border rounded-xl p-4 flex flex-col justify-between gap-3 {{ $sesi->status_absensi === 'Buka' ? 'bg-emerald-50/50 border-emerald-200 dark:bg-emerald-500/10 dark:border-emerald-500/30' : 'bg-slate-50/70 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800' }}">
                                <form method="POST" action="{{ route('kaderisasi.sesi.toggle', [$kegiatan, $sesi]) }}" class="flex flex-wrap items-start justify-between gap-2">
                                    @csrf
                                    <div class="min-w-0 flex-1">
                                        <div class="text-xs font-bold text-slate-900 dark:text-white">
                                            {{ $sesi->urutan }}. {{ $sesi->judul_sesi }}
                                        </div>
                                        <div class="text-[11px] text-slate-500 dark:text-zinc-400 mt-0.5">
                                            {{ $sesi->kategori_sesi }} &bull; Status:
                                            <strong class="{{ $sesi->status_absensi === 'Buka' ? 'text-emerald-700 dark:text-emerald-300' : 'text-slate-700 dark:text-zinc-300' }}">
                                                {{ $sesi->status_absensi }}
                                            </strong>
                                            &bull; Toleransi: <strong class="text-slate-700 dark:text-zinc-300">{{ $sesi->toleransi_menit ?? 15 }}m</strong>
                                        </div>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-1.5">
                                        @if ($sesi->status_absensi !== 'Buka')
                                            <input type="text" name="kode_sesi" value="{{ $sesi->kode_sesi }}" placeholder="PIN (opsional)" maxlength="20" class="rounded-lg bg-white dark:bg-[#111115] border-slate-200 dark:border-zinc-700 text-slate-900 dark:text-zinc-100 text-xs px-2 py-1.5 w-24 uppercase">
                                            <input type="number" name="toleransi_menit" value="{{ $sesi->toleransi_menit ?? 15 }}" min="0" max="120" title="Toleransi terlambat (menit)" class="rounded-lg bg-white dark:bg-[#111115] border-slate-200 dark:border-zinc-700 text-slate-900 dark:text-zinc-100 text-xs px-2 py-1.5 w-16 text-center">
                                        @endif
                                        <button type="submit" class="text-xs font-semibold px-3 py-1.5 rounded-lg transition cursor-pointer {{ $sesi->status_absensi === 'Buka' ? 'bg-rose-50 text-rose-700 border border-rose-200 dark:bg-rose-500/15 dark:text-rose-300 dark:border-rose-500/30 hover:bg-rose-100 dark:hover:bg-rose-500/25' : 'bg-emerald-600 text-white hover:bg-emerald-500' }}">
                                            {{ $sesi->status_absensi === 'Buka' ? 'Tutup' : 'Buka' }}
                                        </button>
                                    </div>
                                </form>

                                @if ($sesi->status_absensi === 'Buka')
                                    <div class="pt-3 border-t border-slate-200/80 dark:border-zinc-700/80 flex items-center justify-between gap-3">
                                        <div class="text-xs space-y-1">
                                            <div class="text-slate-600 dark:text-zinc-400">PIN Absensi Sesi:</div>
                                            <div class="font-mono font-bold text-base tracking-widest text-indigo-900 dark:text-amber-300 bg-white dark:bg-[#111115] border border-indigo-200 dark:border-zinc-700 rounded-lg px-3 py-1 inline-block">
                                                {{ $sesi->kode_sesi }}
                                            </div>
                                            @if ($sesi->dibuka_pada)
                                                <div class="text-[11px] text-slate-500 dark:text-zinc-400">
                                                    Dibuka: {{ $sesi->dibuka_pada->format('H:i') }} &bull; Batas tepat waktu:
                                                    <strong class="text-slate-800 dark:text-zinc-200">{{ $sesi->dibuka_pada->copy()->addMinutes((int) ($sesi->toleransi_menit ?? 15))->format('H:i') }}</strong>
                                                </div>
                                            @endif
                                        </div>
                                        <div class="bg-white p-2 rounded-lg border border-slate-200 shrink-0">
                                            <div id="qr-sesi-{{ $sesi->id }}" data-qr-token="{{ $sesi->qr_token }}"></div>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- Form Evaluasi, Absensi & ACC Peserta -->
            <form method="POST" action="{{ route('kaderisasi.evaluasi', $kegiatan) }}" class="space-y-6">
                @csrf
                @method('PUT')

                <div class="bg-white dark:bg-[#111115] rounded-2xl shadow-2xs dark:shadow-none border border-slate-200/90 dark:border-zinc-800/90 overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-200/80 dark:border-zinc-800/80 flex items-center justify-between">
                        <h3 class="font-bold text-base text-slate-900 dark:text-white">
                            Daftar Peserta ({{ $kegiatan->peserta->count() }})
                        </h3>
                        <span class="text-xs text-slate-500 dark:text-zinc-400">
                            Minimal Kehadiran: <strong class="text-slate-800 dark:text-zinc-200">{{ $kegiatan->min_persen_kehadiran ?? 80 }}%</strong>
                        </span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-slate-50 dark:bg-[#16161d] text-slate-500 dark:text-zinc-400 text-xs uppercase border-b border-slate-200/90 dark:border-zinc-800/90">
                                <tr>
                                    <th class="px-4 py-3 text-left">Nama Peserta</th>
                                    <th class="px-4 py-3 text-left">Rayon</th>
                                    <th class="px-4 py-3 text-center">Kehadiran</th>
                                    <th class="px-4 py-3 text-left">Kelompok</th>
                                    <th class="px-4 py-3 text-left">Status Kelulusan</th>
                                    <th class="px-4 py-3 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200/70 dark:divide-zinc-800/70">
                                @forelse ($kegiatan->peserta as $peserta)
                                    @php
                                        $isFocused = $selectedPeserta && (int) $selectedPeserta->id === (int) $peserta->id;
                                    @endphp
                                    <tr class="{{ $isFocused ? 'bg-amber-50/80 dark:bg-amber-400/10' : 'hover:bg-slate-50 dark:hover:bg-[#18181f]/70' }} transition">
                                        <td class="px-4 py-3">
                                            <div class="font-semibold text-slate-900 dark:text-white">{{ $peserta->user?->name }}</div>
                                            <div class="text-xs text-slate-500 dark:text-zinc-400">
                                                Jenjang profil: {{ $peserta->user?->profilAnggota?->jenjang_terakhir ?? 'Belum Mapaba' }}
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 text-xs text-slate-700 dark:text-zinc-300">
                                            {{ $peserta->user?->profilAnggota?->rayon?->nama_rayon ?? '-' }}
                                        </td>
                                        <td class="px-4 py-3 text-center text-xs font-bold text-indigo-700 dark:text-indigo-300">
                                            {{ $peserta->persen_kehadiran ?? 0 }}%
                                        </td>
                                        <td class="px-4 py-3">
                                            <input type="text" name="peserta[{{ $peserta->id }}][kelompok]" value="{{ old("peserta.{$peserta->id}.kelompok", $peserta->kelompok) }}" placeholder="Kelompok" class="rounded-lg bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-700 text-slate-900 dark:text-zinc-100 text-xs w-36">
                                        </td>
                                        <td class="px-4 py-3">
                                            @if ($bolehAcc)
                                                <select name="peserta[{{ $peserta->id }}][status_kelulusan]" class="rounded-lg bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-700 text-slate-900 dark:text-zinc-100 text-xs">
                                                    @foreach (['Menunggu', 'Lulus / ACC', 'Lulus Bersyarat', 'Tidak Lulus'] as $st)
                                                        <option value="{{ $st }}" @selected(old("peserta.{$peserta->id}.status_kelulusan", $peserta->status_kelulusan) === $st)>{{ $st }}</option>
                                                    @endforeach
                                                </select>
                                            @else
                                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-800 dark:bg-zinc-800 dark:text-zinc-200">
                                                    {{ $peserta->status_kelulusan }}
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-center">
                                            <a href="{{ route('kaderisasi.peserta', [$kegiatan, 'evaluasi_id' => $peserta->id]) }}#form-evaluasi" class="inline-block bg-indigo-600 text-white text-xs font-semibold px-3 py-1.5 rounded-lg hover:bg-indigo-500 transition">
                                                Evaluasi
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-4 py-8 text-center text-slate-500 dark:text-zinc-400 text-xs">
                                            Belum ada peserta terdaftar pada kegiatan ini.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Detail Evaluasi, Koreksi Absensi & RTL -->
                @if ($kegiatan->peserta->isNotEmpty())
                    @php
                        $daftarEvaluasi = $selectedPeserta ? collect([$selectedPeserta]) : $kegiatan->peserta;
                        $komponenList = is_array($kegiatan->komponen_penilaian) ? $kegiatan->komponen_penilaian : [];
                    @endphp

                    <div id="form-evaluasi" class="bg-white dark:bg-[#111115] rounded-2xl p-6 shadow-2xs dark:shadow-none border border-slate-200/90 dark:border-zinc-800/90 space-y-5">
                        <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-200/80 dark:border-zinc-800/80">
                            <h3 class="font-bold text-base text-slate-900 dark:text-white">
                                Detail Evaluasi, Absensi Sesi &amp; RTL
                                @if ($selectedPeserta)
                                    <span class="text-indigo-600 dark:text-indigo-400">&mdash; {{ $selectedPeserta->user?->name }}</span>
                                @endif
                            </h3>
                            @if ($selectedPeserta)
                                <a href="{{ route('kaderisasi.peserta', $kegiatan) }}" class="text-xs font-semibold text-indigo-600 dark:text-indigo-400 hover:underline">
                                    Tampilkan Semua Peserta
                                </a>
                            @endif
                        </div>

                        @foreach ($daftarEvaluasi as $peserta)
                            @php
                                $absenBySesi = $peserta->absensi->keyBy('sesi_id');
                                $nilaiMap = is_array($peserta->nilai_peserta) ? $peserta->nilai_peserta : [];
                            @endphp

                            <div class="border border-slate-200/90 dark:border-zinc-800/90 bg-slate-50/40 dark:bg-[#16161d]/60 rounded-xl p-4 space-y-4">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <h4 class="font-bold text-sm text-slate-900 dark:text-white">{{ $peserta->user?->name }}</h4>
                                        <p class="text-xs text-slate-500 dark:text-zinc-400">
                                            {{ $peserta->user?->profilAnggota?->rayon?->nama_rayon ?? 'Tanpa Rayon' }} &bull;
                                            Status: <strong class="text-slate-800 dark:text-zinc-200">{{ $peserta->status_kelulusan }}</strong>
                                        </p>
                                    </div>
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 dark:bg-indigo-500/15 dark:text-indigo-300 dark:border-indigo-500/30">
                                        Kehadiran: {{ $peserta->persen_kehadiran ?? 0 }}%
                                    </span>
                                </div>

                                <!-- Nilai per Komponen -->
                                @if (! empty($komponenList))
                                    <div>
                                        <p class="text-xs font-semibold text-slate-700 dark:text-zinc-300 mb-2">Penilaian Komponen:</p>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                                            @foreach ($komponenList as $komp)
                                                @php
                                                    if (is_array($komp)) {
                                                        $key = (string) ($komp['key'] ?? \Illuminate\Support\Str::slug($komp['label'] ?? 'komponen'));
                                                        $label = (string) ($komp['label'] ?? $key);
                                                        $bobot = $komp['bobot'] ?? null;
                                                    } else {
                                                        $key = (string) $komp;
                                                        $label = (string) $komp;
                                                        $bobot = null;
                                                    }

                                                    $nilaiDefault = $nilaiMap[$key] ?? ($nilaiMap[$label] ?? 0);
                                                    $nilaiDefault = is_numeric($nilaiDefault) ? (float) $nilaiDefault : 0;
                                                @endphp
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-700 dark:text-zinc-300 mb-1">
                                                        {{ $label }}
                                                        @if (! is_null($bobot))
                                                            <span class="text-slate-400 dark:text-zinc-500">({{ $bobot }}%)</span>
                                                        @endif
                                                    </label>
                                                    <input type="number" step="0.5" min="0" max="100"
                                                        name="peserta[{{ $peserta->id }}][nilai][{{ $key }}]"
                                                        value="{{ old("peserta.{$peserta->id}.nilai.{$key}", $nilaiDefault) }}"
                                                        class="w-full rounded-lg bg-white dark:bg-[#18181f] border-slate-200 dark:border-zinc-700 text-slate-900 dark:text-zinc-100 text-xs">
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                <!-- Koreksi Manual Absensi Sesi -->
                                @if ($kegiatan->sesi->isNotEmpty())
                                    <div>
                                        <p class="text-xs font-semibold text-slate-700 dark:text-zinc-300 mb-2">Status Absensi per Sesi:</p>
                                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                                            @foreach ($kegiatan->sesi as $sesi)
                                                @php
                                                    $stAbsen = $absenBySesi->get($sesi->id)?->status_kehadiran ?? 'Belum Absen';
                                                @endphp
                                                <div class="bg-white dark:bg-[#18181f] border border-slate-200 dark:border-zinc-800 rounded-lg p-2.5">
                                                    <label class="block text-xs font-medium text-slate-700 dark:text-zinc-300 mb-1 truncate" title="{{ $sesi->judul_sesi }}">
                                                        {{ $sesi->urutan }}. {{ $sesi->judul_sesi }}
                                                    </label>
                                                    <select name="peserta[{{ $peserta->id }}][status_sesi][{{ $sesi->id }}]" class="w-full rounded-lg bg-slate-50 dark:bg-[#111115] border-slate-200 dark:border-zinc-700 text-slate-900 dark:text-zinc-100 text-xs">
                                                        @foreach (['Belum Absen', 'Hadir', 'Terlambat', 'Izin', 'Sakit', 'Alpa'] as $opsi)
                                                            <option value="{{ $opsi }}" @selected(old("peserta.{$peserta->id}.status_sesi.{$sesi->id}", $stAbsen) === $opsi)>{{ $opsi }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                <!-- Catatan Evaluasi & RTL -->
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 dark:text-zinc-300 mb-1">Catatan Evaluasi</label>
                                        <textarea name="peserta[{{ $peserta->id }}][catatan_evaluasi]" rows="2" class="w-full rounded-lg bg-white dark:bg-[#18181f] border-slate-200 dark:border-zinc-700 text-slate-900 dark:text-zinc-100 text-xs">{{ old("peserta.{$peserta->id}.catatan_evaluasi", $peserta->catatan_evaluasi) }}</textarea>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 dark:text-zinc-300 mb-1">Rencana Tindak Lanjut (RTL)</label>
                                        <textarea name="peserta[{{ $peserta->id }}][rtl]" rows="2" class="w-full rounded-lg bg-white dark:bg-[#18181f] border-slate-200 dark:border-zinc-700 text-slate-900 dark:text-zinc-100 text-xs">{{ old("peserta.{$peserta->id}.rtl", $peserta->rtl) }}</textarea>
                                    </div>
                                </div>
                            </div>
                        @endforeach

                        <div class="pt-3 border-t border-slate-200/80 dark:border-zinc-800/80 flex justify-end gap-2">
                            <button type="submit" class="bg-indigo-600 text-white text-sm font-semibold px-5 py-2 rounded-xl hover:bg-indigo-500 transition cursor-pointer">
                                Simpan Evaluasi &amp; Absensi
                            </button>
                        </div>
                    </div>
                @endif
            </form>
        </div>
    </div>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" defer></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const renderQr = () => {
                if (typeof QRCode === 'undefined') {
                    setTimeout(renderQr, 150);
                    return;
                }
                document.querySelectorAll('[data-qr-token]').forEach((el) => {
                    const token = el.getAttribute('data-qr-token');
                    if (token && el.childElementCount === 0) {
                        new QRCode(el, {
                            text: token,
                            width: 96,
                            height: 96,
                            correctLevel: QRCode.CorrectLevel.M
                        });
                    }
                });
            };
            renderQr();
        });
    </script>
</x-app-layout>
