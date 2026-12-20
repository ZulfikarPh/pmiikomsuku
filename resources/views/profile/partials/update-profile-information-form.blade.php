<section class="space-y-5">
    <header class="border-b border-slate-200/80 dark:border-zinc-800/80 pb-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-base sm:text-lg font-bold text-slate-900 dark:text-white">
                Informasi Akun &amp; Email Login
            </h2>
            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && $user->hasVerifiedEmail())
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30">
                    Email Terverifikasi
                </span>
            @endif
        </div>

        <p class="mt-1 text-xs sm:text-sm text-slate-500 dark:text-zinc-400">
            Perbarui nama akun dan alamat email yang digunakan untuk masuk serta menerima notifikasi sistem PMII Komisariat Sunan Kudus.
        </p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="space-y-5">
        @csrf
        @method('patch')

        <div>
            <x-input-label for="name" value="Nama Lengkap Akun" class="text-xs font-semibold text-slate-700 dark:text-zinc-300" />
            <x-text-input
                id="name"
                name="name"
                type="text"
                class="mt-1.5 block w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 text-sm focus:border-indigo-500 focus:ring-indigo-500/30"
                :value="old('name', $user->name)"
                required
                autofocus
                autocomplete="name"
            />
            <x-input-error class="mt-1.5" :messages="$errors->get('name')" />
        </div>

        <div>
            <x-input-label for="email" value="Alamat Email" class="text-xs font-semibold text-slate-700 dark:text-zinc-300" />
            <x-text-input
                id="email"
                name="email"
                type="email"
                class="mt-1.5 block w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 text-sm focus:border-indigo-500 focus:ring-indigo-500/30"
                :value="old('email', $user->email)"
                required
                autocomplete="username"
            />
            <x-input-error class="mt-1.5" :messages="$errors->get('email')" />
            <p class="mt-1 text-[11px] text-slate-500 dark:text-zinc-400">
                Pastikan email aktif agar pemulihan kata sandi dan informasi kegiatan tetap dapat diakses.
            </p>

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div class="mt-3 p-3.5 rounded-xl bg-amber-50 border border-amber-200 dark:bg-amber-400/10 dark:border-amber-400/30">
                    <p class="text-xs text-amber-900 dark:text-amber-200">
                        Alamat email Anda belum terverifikasi.
                        <button
                            form="send-verification"
                            class="underline font-bold text-indigo-700 dark:text-indigo-300 hover:text-indigo-600 dark:hover:text-indigo-200 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500 cursor-pointer ms-1"
                        >
                            Kirim ulang tautan verifikasi email.
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 font-semibold text-xs text-emerald-700 dark:text-emerald-300">
                            Tautan verifikasi baru telah dikirim ke alamat email Anda.
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <div class="flex items-center gap-4 pt-1">
            <button
                type="submit"
                class="bg-indigo-600 hover:bg-indigo-500 text-white text-xs sm:text-sm font-semibold px-5 py-2.5 rounded-xl shadow-2xs transition cursor-pointer"
            >
                Simpan Perubahan
            </button>

            @if (session('status') === 'profile-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2500)"
                    class="text-xs sm:text-sm font-medium text-emerald-700 dark:text-emerald-300"
                >
                    Perubahan tersimpan.
                </p>
            @endif
        </div>
    </form>
</section>
