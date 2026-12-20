<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $kegiatan->nama_kegiatan }} — PMII Komisariat Sunan Kudus</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-800 antialiased">
    @php
        $pendaftaranBuka = $kegiatan->isPendaftaranTerbuka();
        $isGuestMapaba = ! auth()->check() && $kegiatan->jenis_kaderisasi === 'Formal' && $kegiatan->jenjang === 'Mapaba';
        $sesiTerbuka = $kegiatan->sesi->filter(fn ($s) => $s->status_absensi === 'Buka' || $s->buka_absensi);
        $absenBySesiId = $pesertaSaya?->absensi?->keyBy('sesi_id') ?? collect();
    @endphp

    <header class="bg-blue-950 text-white border-b border-amber-400/30">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6 flex flex-wrap items-center justify-between gap-4">
            <div>
                <a href="{{ route('publik.kaderisasi.index') }}" class="text-xs font-semibold text-amber-300 hover:underline">
                    ← Kembali ke Daftar Agenda Kaderisasi
                </a>
                <h1 class="text-2xl sm:text-3xl font-bold mt-1">{{ $kegiatan->nama_kegiatan }}</h1>
                <p class="text-sm text-blue-100 mt-1">
                    {{ $kegiatan->jenis_kaderisasi }} • Jenjang {{ $kegiatan->jenjang }}
                    @if ($kegiatan->rayon)
                        • {{ $kegiatan->rayon->nama_rayon }}
                    @else
                        • Komisariat Sunan Kudus
                    @endif
                </p>
            </div>
            <div class="flex items-center gap-3">
                @auth
                    <a href="{{ route('dashboard') }}" class="px-4 py-2 rounded-lg text-sm font-semibold bg-amber-400 text-blue-950 hover:bg-amber-300 transition">
                        Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}" class="px-4 py-2 rounded-lg text-sm font-semibold bg-amber-400 text-blue-950 hover:bg-amber-300 transition">
                        Masuk Akun
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <main class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        @if (session('success'))
            <div class="mb-6 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm font-medium text-emerald-900">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-6 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800">
                <p class="font-semibold mb-1">Periksa kembali isian formulir:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">
            {{-- Kolom Kiri: Informasi Kegiatan & Rangkaian Sesi / Check-in Mandiri --}}
            <div class="lg:col-span-2 space-y-6">
                <section class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
                    <h2 class="text-lg font-bold text-slate-900 mb-3">Informasi Kegiatan</h2>
                    @if ($kegiatan->deskripsi)
                        <p class="text-sm text-slate-600 leading-relaxed whitespace-pre-line mb-5">
                            {{ $kegiatan->deskripsi }}
                        </p>
                    @endif

                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm border-t border-slate-100 pt-4">
                        <div>
                            <dt class="text-slate-400">Tanggal Pelaksanaan</dt>
                            <dd class="font-semibold text-slate-900 mt-0.5">
                                {{ $kegiatan->tanggal_mulai->translatedFormat('d M Y') }} – {{ $kegiatan->tanggal_selesai->translatedFormat('d M Y') }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-slate-400">Lokasi</dt>
                            <dd class="font-semibold text-slate-900 mt-0.5">{{ $kegiatan->lokasi ?: 'Menyusul' }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-400">Kontribusi / Biaya</dt>
                            <dd class="font-semibold text-slate-900 mt-0.5">
                                {{ $kegiatan->biaya > 0 ? 'Rp ' . number_format($kegiatan->biaya, 0, ',', '.') : 'Gratis' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-slate-400">Syarat Kehadiran & Jenjang</dt>
                            <dd class="font-semibold text-slate-900 mt-0.5">
                                Min. {{ $kegiatan->min_persen_kehadiran }}% hadir
                                @if ($kegiatan->syarat_jenjang)
                                    • Syarat {{ $kegiatan->syarat_jenjang }}
                                @endif
                            </dd>
                        </div>
                    </dl>
                </section>

                {{-- Panel Check-in Sesi Mandiri (QR / PIN, tanpa wajib GPS) untuk Peserta Terdaftar --}}
                @auth
                    @if ($pesertaSaya && $sesiTerbuka->isNotEmpty())
                        <section x-data="qrPinScanner()" class="bg-white rounded-2xl border-2 border-amber-300 p-6 shadow-sm">
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                                <div>
                                    <span class="text-xs font-bold uppercase tracking-wider text-amber-700">
                                        Absensi Sesi Sedang Dibuka
                                    </span>
                                    <h2 class="text-lg font-bold text-slate-900">Check-in Mandiri (PIN / QR Sesi)</h2>
                                </div>
                                <span class="text-xs text-slate-500">Tanpa wajib izin GPS</span>
                            </div>

                            <form method="POST" :action="actionUrl" class="space-y-4">
                                @csrf

                                <div>
                                    <label for="sesi_pilih" class="block text-xs font-semibold text-slate-700 mb-1">
                                        Pilih Sesi Aktif
                                    </label>
                                    <select id="sesi_pilih"
                                            x-model="selectedSesiId"
                                            @change="updateAction()"
                                            class="w-full rounded-xl border-slate-300 text-sm focus:border-blue-900 focus:ring-blue-900">
                                        @foreach ($sesiTerbuka as $sesiAktif)
                                            <option value="{{ $sesiAktif->id }}"
                                                    data-url="{{ route('kaderisasi.sesi.checkin', $sesiAktif) }}">
                                                Sesi {{ $sesiAktif->urutan }}: {{ $sesiAktif->judul_sesi }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label for="kode_sesi" class="block text-xs font-semibold text-slate-700 mb-1">
                                            Kode PIN Sesi
                                        </label>
                                        <input type="text"
                                               id="kode_sesi"
                                               name="kode_sesi"
                                               x-model="kodeSesi"
                                               placeholder="Contoh: KDR-482"
                                               class="w-full rounded-xl border-slate-300 uppercase tracking-widest font-mono text-sm focus:border-blue-900 focus:ring-blue-900">
                                    </div>

                                    <div>
                                        <label for="qr_token" class="block text-xs font-semibold text-slate-700 mb-1">
                                            Token QR Code (Otomatis saat Scan QR)
                                        </label>
                                        <div class="flex gap-2">
                                            <input type="text"
                                                   id="qr_token"
                                                   name="qr_token"
                                                   x-model="qrToken"
                                                   placeholder="Hasil scan QR..."
                                                   class="w-full rounded-xl border-slate-300 font-mono text-xs focus:border-blue-900 focus:ring-blue-900">
                                            <button type="button"
                                                    @click="toggleCamera()"
                                                    class="px-3 py-2 rounded-xl text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-800 shrink-0">
                                                <span x-text="scanning ? 'Stop QR' : 'Scan QR'"></span>
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <div x-show="scanning" x-cloak class="rounded-xl overflow-hidden border border-slate-200 bg-black p-2">
                                    <video x-ref="video" class="w-full max-h-60 object-cover rounded-lg"></video>
                                    <p x-show="scanError" x-text="scanError" class="text-xs text-amber-300 mt-2"></p>
                                </div>

                                <div class="flex justify-end">
                                    <button type="submit"
                                            class="px-5 py-2.5 rounded-xl text-sm font-semibold bg-blue-900 text-white hover:bg-blue-800 transition">
                                        Kirim Absensi Sesi
                                    </button>
                                </div>
                            </form>
                        </section>
                    @endif
                @endauth

                {{-- Daftar Sesi & Status Kehadiran --}}
                <section class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
                    <h2 class="text-lg font-bold text-slate-900 mb-4">Susunan Sesi Kegiatan</h2>

                    @if ($kegiatan->sesi->isEmpty())
                        <p class="text-sm text-slate-500">Susunan sesi belum tersedia.</p>
                    @else
                        <div class="divide-y divide-slate-100">
                            @foreach ($kegiatan->sesi as $sesi)
                                @php
                                    $absenSaya = $absenBySesiId->get($sesi->id);
                                    $sedangBuka = $sesi->status_absensi === 'Buka' || $sesi->buka_absensi;
                                @endphp
                                <div class="py-3.5 flex flex-wrap items-center justify-between gap-3">
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <span class="text-xs font-bold text-blue-900 bg-blue-50 px-2 py-0.5 rounded">
                                                Sesi {{ $sesi->urutan }}
                                            </span>
                                            <span class="text-xs text-slate-500">{{ $sesi->kategori_sesi }}</span>
                                            @if ($sedangBuka)
                                                <span class="text-xs font-semibold text-emerald-700 bg-emerald-100 px-2 py-0.5 rounded-full">
                                                    Absen Dibuka
                                                </span>
                                            @endif
                                        </div>
                                        <p class="text-sm font-semibold text-slate-900 mt-1">{{ $sesi->judul_sesi }}</p>
                                        @if ($sesi->pemateri)
                                            <p class="text-xs text-slate-500">Pemateri: {{ $sesi->pemateri }}</p>
                                        @endif
                                    </div>

                                    @if ($pesertaSaya)
                                        <span class="px-3 py-1 rounded-full text-xs font-semibold
                                            {{ in_array($absenSaya?->status_kehadiran, ['Hadir', 'Terlambat']) ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                                            {{ $absenSaya?->status_kehadiran ?? 'Belum Tercatat' }}
                                        </span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>
            </div>

            {{-- Kolom Kanan: Status Peserta atau Form Pendaftaran --}}
            <aside class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
                @if ($pesertaSaya)
                    <h2 class="text-lg font-bold text-slate-900 mb-2">Status Kepesertaan Anda</h2>
                    <p class="text-sm text-slate-600 mb-4">
                        Anda sudah terdaftar pada kegiatan ini.
                    </p>

                    <div class="space-y-2.5 text-sm border-t border-slate-100 pt-4">
                        <div class="flex justify-between">
                            <span class="text-slate-500">Status Pendaftaran</span>
                            <span class="font-semibold text-blue-900">{{ $pesertaSaya->status_pendaftaran }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Kehadiran</span>
                            <span class="font-semibold text-slate-900">
                                {{ $pesertaSaya->jumlah_sesi_hadir }}/{{ $pesertaSaya->total_sesi_wajib }} ({{ $pesertaSaya->persen_kehadiran }}%)
                            </span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Status Kelulusan</span>
                            <span class="font-semibold text-emerald-700">{{ $pesertaSaya->status_kelulusan }}</span>
                        </div>
                        @if ($pesertaSaya->nomor_piagam)
                            <div class="flex justify-between">
                                <span class="text-slate-500">No. Piagam</span>
                                <span class="font-mono text-xs font-semibold text-slate-800">{{ $pesertaSaya->nomor_piagam }}</span>
                            </div>
                        @endif
                    </div>
                @elseif (! $pendaftaranBuka)
                    <h2 class="text-lg font-bold text-slate-900 mb-2">Pendaftaran Ditutup</h2>
                    <p class="text-sm text-slate-600">
                        Pendaftaran untuk kegiatan ini sedang ditutup atau kuota peserta sudah terpenuhi.
                    </p>
                @else
                    <h2 class="text-lg font-bold text-slate-900 mb-1">Formulir Pendaftaran</h2>
                    @if ($isGuestMapaba)
                        <p class="text-xs text-slate-600 mb-4">
                            Belum punya akun? Isi data di bawah untuk membuat akun <strong>Calon Anggota</strong> sekaligus mendaftar {{ $kegiatan->jenjang }}.
                            Sudah punya akun? <a href="{{ route('login') }}" class="text-blue-800 font-semibold underline">Masuk di sini</a>.
                        </p>
                    @else
                        <p class="text-xs text-slate-600 mb-4">
                            Lengkapi formulir berikut untuk mengajukan pendaftaran sebagai peserta.
                        </p>
                    @endif

                    <form method="POST"
                          action="{{ route('publik.kaderisasi.daftar', $kegiatan->slug) }}"
                          enctype="multipart/form-data"
                          class="space-y-4">
                        @csrf

                        @if ($isGuestMapaba)
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap *</label>
                                <input type="text" name="name" value="{{ old('name') }}" required
                                       class="w-full rounded-xl border-slate-300 text-sm focus:border-blue-900 focus:ring-blue-900">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Email Aktif *</label>
                                <input type="email" name="email" value="{{ old('email') }}" required
                                       class="w-full rounded-xl border-slate-300 text-sm focus:border-blue-900 focus:ring-blue-900">
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Password *</label>
                                    <input type="password" name="password" required
                                           class="w-full rounded-xl border-slate-300 text-sm focus:border-blue-900 focus:ring-blue-900">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Konfirmasi Password *</label>
                                    <input type="password" name="password_confirmation" required
                                           class="w-full rounded-xl border-slate-300 text-sm focus:border-blue-900 focus:ring-blue-900">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">NIM *</label>
                                    <input type="text" name="nim" value="{{ old('nim') }}" required
                                           class="w-full rounded-xl border-slate-300 text-sm focus:border-blue-900 focus:ring-blue-900">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Angkatan *</label>
                                    <input type="number" name="angkatan" value="{{ old('angkatan', now()->year) }}" required
                                           class="w-full rounded-xl border-slate-300 text-sm focus:border-blue-900 focus:ring-blue-900">
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Program Studi *</label>
                                <select name="program_studi_id" required
                                        class="w-full rounded-xl border-slate-300 text-sm focus:border-blue-900 focus:ring-blue-900">
                                    <option value="">-- Pilih Program Studi --</option>
                                    @foreach ($programStudi as $prodi)
                                        <option value="{{ $prodi->id }}" @selected(old('program_studi_id') == $prodi->id)>
                                            {{ $prodi->nama_prodi }} ({{ $prodi->rayon?->nama_rayon }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Jenis Kelamin *</label>
                                    <select name="jenis_kelamin" required
                                            class="w-full rounded-xl border-slate-300 text-sm focus:border-blue-900 focus:ring-blue-900">
                                        <option value="L" @selected(old('jenis_kelamin') === 'L')>Laki-laki</option>
                                        <option value="P" @selected(old('jenis_kelamin') === 'P')>Perempuan</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">No. HP / WhatsApp *</label>
                                    <input type="text" name="no_hp" value="{{ old('no_hp') }}" required
                                           class="w-full rounded-xl border-slate-300 text-sm focus:border-blue-900 focus:ring-blue-900">
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat Domisili *</label>
                                <textarea name="alamat" rows="2" required
                                          class="w-full rounded-xl border-slate-300 text-sm focus:border-blue-900 focus:ring-blue-900">{{ old('alamat') }}</textarea>
                            </div>
                        @endif

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Rayon Tujuan / Asal</label>
                            <select name="rayon_tujuan_id"
                                    class="w-full rounded-xl border-slate-300 text-sm focus:border-blue-900 focus:ring-blue-900">
                                <option value="">-- Otomatis / Sesuai Kegiatan --</option>
                                @foreach ($rayons as $rayon)
                                    <option value="{{ $rayon->id }}"
                                            @selected(old('rayon_tujuan_id', $kegiatan->rayon_id) == $rayon->id)>
                                        {{ $rayon->nama_rayon }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Motivasi Mengikuti Kegiatan *</label>
                            <textarea name="motivasi" rows="3" required
                                      placeholder="Ceritakan motivasi Anda mengikuti kegiatan ini..."
                                      class="w-full rounded-xl border-slate-300 text-sm focus:border-blue-900 focus:ring-blue-900">{{ old('motivasi') }}</textarea>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Riwayat Organisasi / Kepanitiaan</label>
                            <textarea name="riwayat_organisasi" rows="2"
                                      class="w-full rounded-xl border-slate-300 text-sm focus:border-blue-900 focus:ring-blue-900">{{ old('riwayat_organisasi') }}</textarea>
                        </div>

                        @if ($kegiatan->biaya > 0)
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">
                                    Bukti Pembayaran (JPG, PNG, PDF • Maks. 2MB) *
                                </label>
                                <input type="file" name="bukti_bayar" accept=".jpg,.jpeg,.png,.pdf" required
                                       class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-900 hover:file:bg-blue-100">
                            </div>
                        @endif

                        <button type="submit"
                                class="w-full py-3 px-4 rounded-xl text-sm font-bold bg-amber-400 text-blue-950 hover:bg-amber-300 transition shadow-sm">
                            Kirim Pendaftaran
                        </button>
                    </form>
                @endif
            </aside>
        </div>
    </main>

    @if (auth()->check() && $pesertaSaya && $sesiTerbuka->isNotEmpty())
        <script>
            function qrPinScanner() {
                const firstOption = document.querySelector('#sesi_pilih option');
                return {
                    selectedSesiId: firstOption ? firstOption.value : '',
                    actionUrl: firstOption ? firstOption.dataset.url : '',
                    kodeSesi: '',
                    qrToken: '',
                    scanning: false,
                    scanError: '',
                    stream: null,
                    rafId: null,
                    updateAction() {
                        const opt = document.querySelector(`#sesi_pilih option[value="${this.selectedSesiId}"]`);
                        if (opt) this.actionUrl = opt.dataset.url;
                    },
                    async toggleCamera() {
                        if (this.scanning) {
                            this.stopCamera();
                            return;
                        }
                        this.scanError = '';
                        if (!('BarcodeDetector' in window)) {
                            this.scanError = 'Kamera QR otomatis tidak didukung browser ini; silakan masukkan Kode PIN Sesi atau tempel token QR.';
                            this.scanning = true;
                            return;
                        }
                        try {
                            this.stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
                            this.scanning = true;
                            await this.$nextTick();
                            this.$refs.video.srcObject = this.stream;
                            await this.$refs.video.play();

                            const detector = new BarcodeDetector({ formats: ['qr_code'] });
                            const tick = async () => {
                                if (!this.scanning || !this.$refs.video) return;
                                try {
                                    const codes = await detector.detect(this.$refs.video);
                                    if (codes.length > 0 && codes[0].rawValue) {
                                        const raw = codes[0].rawValue.trim();
                                        try {
                                            const parsed = new URL(raw);
                                            this.qrToken = parsed.searchParams.get('qr_token') || raw;
                                        } catch {
                                            this.qrToken = raw;
                                        }
                                        this.stopCamera();
                                        return;
                                    }
                                } catch (_) {}
                                this.rafId = requestAnimationFrame(tick);
                            };
                            this.rafId = requestAnimationFrame(tick);
                        } catch (err) {
                            this.scanError = 'Tidak dapat mengakses kamera. Anda tetap bisa absen menggunakan Kode PIN Sesi.';
                            this.scanning = true;
                        }
                    },
                    stopCamera() {
                        this.scanning = false;
                        if (this.rafId) cancelAnimationFrame(this.rafId);
                        if (this.stream) {
                            this.stream.getTracks().forEach(t => t.stop());
                            this.stream = null;
                        }
                    }
                };
            }
        </script>
    @endif
</body>
</html>
