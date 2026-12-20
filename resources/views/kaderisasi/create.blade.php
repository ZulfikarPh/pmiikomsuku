<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <span class="inline-block text-[11px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 dark:bg-indigo-500/15 dark:text-indigo-300 dark:border-indigo-500/30 mb-1">
                    Jadwal Kaderisasi
                </span>
                <h2 class="font-extrabold text-lg sm:text-xl text-slate-900 dark:text-white leading-tight tracking-tight">
                    Tambah Agenda Kaderisasi
                </h2>
                <p class="text-xs text-slate-500 dark:text-zinc-400 mt-0.5">
                    Pilih materi kurikulum PO via tabel checklist, tambah materi khusus, dan atur titik GPS absensi.
                </p>
            </div>
            <a href="{{ route('kaderisasi.index') }}" class="bg-slate-100 text-slate-800 border border-slate-200 dark:bg-[#18181f] dark:text-zinc-200 dark:border-zinc-700/80 text-xs sm:text-sm font-semibold px-4 py-2 rounded-xl hover:bg-slate-200 dark:hover:bg-zinc-800 transition self-start sm:self-auto">
                Kembali
            </a>
        </div>
    </x-slot>

    <div class="py-6 sm:py-10 bg-slate-100 dark:bg-[#09090b] min-h-screen text-slate-800 dark:text-zinc-100 transition-colors">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if ($errors->any())
                <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 dark:bg-rose-500/10 dark:border-rose-500/30 dark:text-rose-300 text-sm">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('kaderisasi.store') }}" class="bg-white dark:bg-[#111115] rounded-2xl p-6 shadow-2xs dark:shadow-none border border-slate-200/90 dark:border-zinc-800/90 space-y-6">
                @csrf

                <!-- Informasi Dasar Kegiatan -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 dark:text-zinc-300 mb-1">Nama Kegiatan</label>
                        <input type="text" name="nama_kegiatan" value="{{ old('nama_kegiatan') }}" class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 text-sm focus:border-indigo-500 focus:ring-indigo-500/30" required>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-zinc-300 mb-1">Penyelenggara (Rayon / Komisariat)</label>
                        @if ($rayonUser)
                            <input type="hidden" name="rayon_id" value="{{ $rayonUser }}">
                            <input type="text" class="w-full rounded-xl border-slate-200 dark:border-zinc-800 bg-slate-100 dark:bg-[#16161d] text-slate-600 dark:text-zinc-400 text-sm cursor-not-allowed" value="{{ $daftarRayon->firstWhere('id', $rayonUser)?->nama_rayon ?? 'Rayon Anda' }}" disabled>
                        @else
                            <select name="rayon_id" class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 text-sm focus:border-indigo-500 focus:ring-indigo-500/30">
                                <option value="">Tingkat Komisariat (Lintas Rayon)</option>
                                @foreach ($daftarRayon as $rayon)
                                    <option value="{{ $rayon->id }}" @selected((string) old('rayon_id') === (string) $rayon->id)>{{ $rayon->nama_rayon }}</option>
                                @endforeach
                            </select>
                        @endif
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-zinc-300 mb-1">Jenis Kaderisasi</label>
                        <select id="jenisKaderisasi" name="jenis_kaderisasi" class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 text-sm focus:border-indigo-500 focus:ring-indigo-500/30" required>
                            @foreach (['Formal', 'Informal', 'Nonformal'] as $jenis)
                                <option value="{{ $jenis }}" @selected(old('jenis_kaderisasi', 'Formal') === $jenis)>{{ $jenis }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-zinc-300 mb-1">Jenjang</label>
                        <select id="jenjangKaderisasi" name="jenjang" class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 text-sm focus:border-indigo-500 focus:ring-indigo-500/30" required>
                            @foreach (['Mapaba', 'PKD', 'PKL', 'PKN', 'Lainnya'] as $jenjang)
                                <option value="{{ $jenjang }}" @selected(old('jenjang', 'Mapaba') === $jenjang)>{{ $jenjang }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-zinc-300 mb-1">Minimal Kehadiran (%)</label>
                        <input type="number" name="min_persen_kehadiran" min="0" max="100" value="{{ old('min_persen_kehadiran', 80) }}" class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 text-sm focus:border-indigo-500 focus:ring-indigo-500/30">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-zinc-300 mb-1">Tanggal Mulai</label>
                        <input type="date" name="tanggal_mulai" value="{{ old('tanggal_mulai') }}" class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 text-sm focus:border-indigo-500 focus:ring-indigo-500/30" required>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-zinc-300 mb-1">Tanggal Selesai</label>
                        <input type="date" name="tanggal_selesai" value="{{ old('tanggal_selesai') }}" class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 text-sm focus:border-indigo-500 focus:ring-indigo-500/30" required>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-zinc-300 mb-1">Status Kegiatan</label>
                        <select name="status_kegiatan" class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 text-sm focus:border-indigo-500 focus:ring-indigo-500/30">
                            @foreach (['Draft', 'Aktif', 'Berlangsung', 'Selesai', 'Diarsipkan'] as $st)
                                <option value="{{ $st }}" @selected(old('status_kegiatan', 'Aktif') === $st)>{{ $st }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Lokasi & Geofencing GPS Absensi -->
                <div class="p-4 rounded-xl bg-indigo-50/70 dark:bg-indigo-500/10 border border-indigo-200/90 dark:border-indigo-500/30 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-xs font-bold text-indigo-900 dark:text-indigo-300 uppercase">Lokasi &amp; Geofencing GPS Absensi</h3>
                            <p class="text-[11px] text-slate-600 dark:text-zinc-400">Jika koordinat diisi, peserta wajib berada dalam radius lokasi saat scan QR / input PIN.</p>
                        </div>
                        <button type="button" id="btnAmbilLokasi" class="bg-indigo-600 text-white text-xs font-semibold px-3 py-1.5 rounded-lg hover:bg-indigo-500 transition cursor-pointer">
                            Ambil Koordinat Lokasi Saat Ini
                        </button>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                        <div class="md:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 dark:text-zinc-300 mb-1">Lokasi Kegiatan</label>
                            <input type="text" name="lokasi" value="{{ old('lokasi') }}" class="w-full rounded-xl border-slate-200 dark:border-zinc-800 text-sm bg-white dark:bg-[#18181f] text-slate-900 dark:text-zinc-100" required>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-zinc-300 mb-1">Latitude</label>
                            <input type="text" id="inputLat" name="latitude" value="{{ old('latitude') }}" placeholder="-6.8048123" class="w-full rounded-xl border-slate-200 dark:border-zinc-800 text-sm bg-white dark:bg-[#18181f] text-slate-900 dark:text-zinc-100 font-mono">
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-zinc-300 mb-1">Longitude</label>
                                <input type="text" id="inputLng" name="longitude" value="{{ old('longitude') }}" placeholder="110.8405123" class="w-full rounded-xl border-slate-200 dark:border-zinc-800 text-sm bg-white dark:bg-[#18181f] text-slate-900 dark:text-zinc-100 font-mono">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-zinc-300 mb-1">Radius (m)</label>
                                <input type="number" name="radius_meter" min="20" max="5000" value="{{ old('radius_meter', 150) }}" class="w-full rounded-xl border-slate-200 dark:border-zinc-800 text-sm bg-white dark:bg-[#18181f] text-slate-900 dark:text-zinc-100">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tabel Checklist Materi Kurikulum PO -->
                <div class="space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Checklist Materi Kurikulum PO</h3>
                            <p class="text-xs text-slate-500 dark:text-zinc-400">Centang materi yang dipakai, lalu tambahkan materi khusus/tambahan jika ada.</p>
                        </div>
                        <button type="button" id="btnToggleSemuaMateri" class="text-xs font-semibold text-indigo-600 dark:text-indigo-400 hover:underline cursor-pointer">
                            Centang / Hapus Semua
                        </button>
                    </div>

                    <div class="overflow-x-auto border border-slate-200/90 dark:border-zinc-800/90 rounded-xl">
                        <table class="min-w-full text-sm">
                            <thead class="bg-slate-50 dark:bg-[#16161d] text-slate-500 dark:text-zinc-400 text-xs uppercase border-b border-slate-200/90 dark:border-zinc-800/90">
                                <tr>
                                    <th class="px-4 py-2.5 text-center w-14">Pilih</th>
                                    <th class="px-4 py-2.5 text-left w-36">Kategori</th>
                                    <th class="px-4 py-2.5 text-left">Judul Materi / Sesi</th>
                                    <th class="px-4 py-2.5 text-center w-32">Durasi (Menit)</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyMateriPO" class="divide-y divide-slate-200/70 dark:divide-zinc-800/70"></tbody>
                        </table>
                    </div>

                    <!-- Materi Khusus / Tambahan (Ketik) -->
                    <div class="pt-2 space-y-2">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-bold text-slate-700 dark:text-zinc-300">Materi Khusus / Tambahan</label>
                            <button type="button" id="btnTambahMateriKhusus" class="bg-amber-400 text-zinc-950 text-xs font-bold px-3 py-1 rounded-lg hover:bg-amber-300 transition cursor-pointer">
                                + Tambah Baris Materi Khusus
                            </button>
                        </div>
                        <div id="containerMateriTambahan" class="space-y-2">
                            <input type="text" name="materi_tambahan[]" placeholder="Ketik judul materi khusus / tambahan (opsional)..." class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 placeholder-slate-400 dark:placeholder-zinc-500 text-sm">
                        </div>
                    </div>
                </div>

                <!-- Komponen Penilaian -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-zinc-300 mb-1">Komponen Penilaian (1 baris = 1 komponen, kosongkan untuk default)</label>
                    <textarea name="komponen_teks" rows="3" class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 placeholder-slate-400 dark:placeholder-zinc-500 text-sm" placeholder="Kosongkan untuk memakai komponen penilaian default">{{ old('komponen_teks') }}</textarea>
                </div>

                <div class="flex items-center gap-2 pt-1">
                    <input type="checkbox" name="buka_pendaftaran" value="1" id="bukaPendaftaran" class="rounded bg-white dark:bg-[#18181f] border-slate-300 dark:border-zinc-700 text-indigo-600 focus:ring-indigo-500/30" @checked(old('buka_pendaftaran', true))>
                    <label for="bukaPendaftaran" class="text-xs font-medium text-slate-700 dark:text-zinc-300">Buka pendaftaran peserta</label>
                </div>

                <div class="pt-4 border-t border-slate-200/80 dark:border-zinc-800/80 flex justify-end gap-2">
                    <a href="{{ route('kaderisasi.index') }}" class="bg-slate-100 text-slate-700 border border-slate-200 dark:bg-[#18181f] dark:text-zinc-300 dark:border-zinc-700 text-sm font-medium px-4 py-2 rounded-xl hover:bg-slate-200 dark:hover:bg-zinc-800 transition">
                        Batal
                    </a>
                    <button type="submit" class="bg-indigo-600 text-white text-sm font-semibold px-5 py-2 rounded-xl hover:bg-indigo-500 transition cursor-pointer">
                        Simpan Agenda
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const katalog = @json($katalogMateri ?? []);
            const jenisEl = document.getElementById('jenisKaderisasi');
            const jenjangEl = document.getElementById('jenjangKaderisasi');
            const tbody = document.getElementById('tbodyMateriPO');

            function renderTabelMateri() {
                const key = `${jenisEl.value}|${jenjangEl.value}`;
                const daftar = katalog[key] || katalog[`${jenisEl.value}|Lainnya`] || [];
                tbody.innerHTML = '';

                daftar.forEach((item, idx) => {
                    const tr = document.createElement('tr');
                    tr.className = 'hover:bg-slate-50 dark:hover:bg-[#18181f]/70 transition';
                    tr.innerHTML = `
                        <td class="px-4 py-2.5 text-center">
                            <input type="checkbox" name="materi_dipilih[${idx}][aktif]" value="1" checked class="chk-materi rounded bg-white dark:bg-[#18181f] border-slate-300 dark:border-zinc-700 text-indigo-600">
                        </td>
                        <td class="px-4 py-2.5 text-xs font-semibold text-indigo-700 dark:text-indigo-300">
                            <input type="hidden" name="materi_dipilih[${idx}][kategori_sesi]" value="${item.kategori_sesi || 'Materi Pokok'}">
                            ${item.kategori_sesi || 'Materi Pokok'}
                        </td>
                        <td class="px-4 py-2.5">
                            <input type="text" name="materi_dipilih[${idx}][judul_sesi]" value="${item.judul_sesi}" class="w-full rounded-lg bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 text-xs">
                        </td>
                        <td class="px-4 py-2.5 text-center">
                            <input type="number" name="materi_dipilih[${idx}][durasi_menit]" value="${item.durasi_menit || 120}" min="15" max="600" class="w-20 rounded-lg bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 text-xs text-center">
                        </td>
                    `;
                    tbody.appendChild(tr);
                });
            }

            jenisEl.addEventListener('change', renderTabelMateri);
            jenjangEl.addEventListener('change', renderTabelMateri);
            renderTabelMateri();

            document.getElementById('btnToggleSemuaMateri').addEventListener('click', () => {
                const checkboxes = document.querySelectorAll('.chk-materi');
                const adaYangKosong = Array.from(checkboxes).some(c => !c.checked);
                checkboxes.forEach(c => c.checked = adaYangKosong);
            });

            document.getElementById('btnTambahMateriKhusus').addEventListener('click', () => {
                const container = document.getElementById('containerMateriTambahan');
                const input = document.createElement('input');
                input.type = 'text';
                input.name = 'materi_tambahan[]';
                input.placeholder = 'Ketik judul materi khusus / tambahan...';
                input.className = 'w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 placeholder-slate-400 dark:placeholder-zinc-500 text-sm';
                container.appendChild(input);
            });

            document.getElementById('btnAmbilLokasi').addEventListener('click', () => {
                if (!navigator.geolocation) {
                    alert('Browser tidak mendukung GPS/Geolocation.');
                    return;
                }
                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        document.getElementById('inputLat').value = pos.coords.latitude.toFixed(7);
                        document.getElementById('inputLng').value = pos.coords.longitude.toFixed(7);
                    },
                    (err) => alert('Gagal mengambil lokasi GPS: ' + err.message),
                    { enableHighAccuracy: true, timeout: 10000 }
                );
            });
        });
    </script>
</x-app-layout>
