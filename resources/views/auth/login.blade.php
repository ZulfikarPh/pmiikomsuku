<x-guest-layout>
    <x-slot name="title">Masuk</x-slot>

    <div class="mb-5">
        <h1 class="text-lg font-extrabold text-slate-900 dark:text-white">Masuk ke Akun Kader</h1>
        <p class="text-xs text-slate-500 dark:text-zinc-400 mt-0.5">Gunakan email dan kata sandi akun Anda untuk mengakses sistem.</p>
    </div>

    <x-auth-session-status class="mb-4 text-xs font-medium text-emerald-600 dark:text-emerald-400" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="block text-xs font-bold text-slate-700 dark:text-zinc-300 mb-1.5">Email</label>
            <input
                id="email"
                type="email"
                name="email"
                value="{{ old('email') }}"
                required
                autofocus
                autocomplete="username"
                placeholder="nama@email.com"
                class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 placeholder-slate-400 dark:placeholder-zinc-500 text-sm focus:border-indigo-500 focus:ring-indigo-500/30"
            >
            <x-input-error :messages="$errors->get('email')" class="mt-1.5 text-xs" />
        </div>

        <div>
            <div class="flex items-center justify-between mb-1.5">
                <label for="password" class="block text-xs font-bold text-slate-700 dark:text-zinc-300">Kata Sandi</label>
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="text-xs font-semibold text-indigo-600 dark:text-indigo-400 hover:underline">
                        Lupa kata sandi?
                    </a>
                @endif
            </div>
            <input
                id="password"
                type="password"
                name="password"
                required
                autocomplete="current-password"
                placeholder="••••••••"
                class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 placeholder-slate-400 dark:placeholder-zinc-500 text-sm focus:border-indigo-500 focus:ring-indigo-500/30"
            >
            <x-input-error :messages="$errors->get('password')" class="mt-1.5 text-xs" />
        </div>

        <div class="flex items-center justify-between pt-0.5">
            <label for="remember_me" class="inline-flex items-center gap-2 cursor-pointer select-none">
                <input
                    id="remember_me"
                    type="checkbox"
                    name="remember"
                    class="rounded border-slate-300 dark:border-zinc-700 bg-slate-50 dark:bg-[#18181f] text-indigo-600 focus:ring-indigo-500/30"
                >
                <span class="text-xs font-medium text-slate-600 dark:text-zinc-400">Ingat saya</span>
            </label>
        </div>

        <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold py-2.5 px-4 rounded-xl transition cursor-pointer">
            Masuk
        </button>

        @if (Route::has('register'))
            <p class="pt-2 text-center text-xs text-slate-500 dark:text-zinc-400">
                Belum punya akun kader?
                <a href="{{ route('register') }}" class="font-bold text-indigo-600 dark:text-indigo-400 hover:underline">
                    Daftar di sini
                </a>
            </p>
        @endif
    </form>
</x-guest-layout>
