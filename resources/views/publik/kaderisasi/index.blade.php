<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agenda Kaderisasi — PMII Komisariat Sunan Kudus</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-800 antialiased">
    <header class="bg-blue-950 text-white border-b border-amber-400/30">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6 flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-xs uppercase tracking-widest text-amber-300 font-semibold">
                    SISUKU • PMII Komisariat Sunan Kudus
                </p>
                <h1 class="text-2xl sm:text-3xl font-bold mt-1">
                    Agenda Pendaftaran Kaderisasi Terbuka
                </h1>
                <p class="text-sm text-blue-100 mt-1">
                    Mapaba, PKD, kajian informal, dan pelatihan nonformal lintas Rayon di lingkungan Sunan Kudus.
                </p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('beranda') }}" class="px-4 py-2 rounded-lg text-sm font-medium bg-white/10 hover:bg-white/20 transition">
                    Beranda
                </a>
                @auth
                    <a href="{{ route('dashboard') }}" class="px-4 py-2 rounded-lg text-sm font-semibold bg-amber-400 text-blue-950 hover:bg-amber-300 transition">
                        Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}" class="px-4 py-2 rounded-lg text-sm font-semibold bg-amber-400 text-blue-950 hover:bg-amber-300 transition">
                        Login Anggota
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <main class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        @if (session('status'))
            <div class="mb-6 rounded-xl bg-blue-50 border border-blue-200 px-4 py-3 text-sm text-blue-900">
                {{ session('status') }}
            </div>
        @endif

        @if ($agendaTerbuka->isEmpty())
            <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center shadow-sm">
                <h2 class="text-lg font-semibold text-slate-900">Belum Ada Pendaftaran Kaderisasi yang Dibuka</h2>
                <p class="text-sm text-slate-600 mt-1">
                    Silakan pantau kembali pengumuman resmi dari Pengurus Komisariat atau Rayon masing-masing.
                </p>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach ($agendaTerbuka as $agenda)
                    @php
                        $terbuka = $agenda->isPendaftaranTerbuka();
                        $sisaKuota = ! is_null($agenda->kuota)
                            ? max(0, $agenda->kuota - ($agenda->peserta_count ?? 0))
                            : null;
                    @endphp

                    <article class="bg-white rounded-2xl border border-slate-200 shadow-sm hover:shadow-md transition overflow-hidden flex flex-col justify-between">
                        <div>
                            <div class="p-5 border-b border-slate-100">
                                <div class="flex items-center justify-between gap-2 mb-3">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-100 text-blue-900">
                                        {{ $agenda->jenis_kaderisasi }} • {{ $agenda->jenjang }}
                                    </span>

                                    @if ($terbuka)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">
                                            Pendaftaran Buka
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">
                                            Kuota Penuh / Ditutup
                                        </span>
                                    @endif
                                </div>

                                <h2 class="text-lg font-bold text-slate-900 leading-snug">
                                    <a href="{{ route('publik.kaderisasi.show', $agenda->slug) }}" class="hover:text-blue-800">
                                        {{ $agenda->nama_kegiatan }}
                                    </a>
                                </h2>

                                <p class="text-xs font-medium text-amber-700 mt-1.5">
                                    {{ $agenda->rayon?->nama_rayon ?? 'Komisariat Sunan Kudus (Lintas Rayon)' }}
                                </p>
                            </div>

                            <div class="p-5 space-y-2.5 text-sm text-slate-600">
                                <div class="flex justify-between gap-2">
                                    <span class="text-slate-400">Pelaksanaan</span>
                                    <span class="font-medium text-slate-800 text-right">
                                        {{ $agenda->tanggal_mulai->translatedFormat('d M Y') }}
                                        @if (! $agenda->tanggal_selesai->isSameDay($agenda->tanggal_mulai))
                                            – {{ $agenda->tanggal_selesai->translatedFormat('d M Y') }}
                                        @endif
                                    </span>
                                </div>

                                <div class="flex justify-between gap-2">
                                    <span class="text-slate-400">Lokasi</span>
                                    <span class="font-medium text-slate-800 text-right">
                                        {{ $agenda->lokasi ?: 'Menyusul' }}
                                    </span>
                                </div>

                                <div class="flex justify-between gap-2">
                                    <span class="text-slate-400">Kontribusi</span>
                                    <span class="font-semibold text-slate-900">
                                        {{ $agenda->biaya > 0 ? 'Rp ' . number_format($agenda->biaya, 0, ',', '.') : 'Gratis' }}
                                    </span>
                                </div>

                                @if (! is_null($sisaKuota))
                                    <div class="flex justify-between gap-2">
                                        <span class="text-slate-400">Sisa Kuota</span>
                                        <span class="font-semibold {{ $sisaKuota > 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                                            {{ $sisaKuota }} / {{ $agenda->kuota }} peserta
                                        </span>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="px-5 py-4 bg-slate-50 border-t border-slate-100">
                            <a href="{{ route('publik.kaderisasi.show', $agenda->slug) }}"
                               class="w-full inline-flex items-center justify-center px-4 py-2.5 rounded-xl text-sm font-semibold bg-blue-900 text-white hover:bg-blue-800 transition">
                                Lihat Detail & Daftar
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </main>
</body>
</html>
