<x-guest-layout>
    <x-slot name="title">Atur Ulang Kata Sandi</x-slot>

    <div class="mb-5">
        <h1 class="text-lg font-extrabold text-slate-900 dark:text-white">Atur Ulang Kata Sandi</h1>
        <p class="text-xs text-slate-500 dark:text-zinc-400 mt-0.5">Buat kata sandi baru untuk akun Anda.</p>
    </div>

    <form method="POST" action="{{ route('password.store') }}" class="space-y-4">
        @csrf

        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div>
            <label for="email" class="block text-xs font-bold text-slate-700 dark:text-zinc-300 mb-1.5">Email</label>
            <input
                id="email"
                type="email"
                name="email"
                value="{{ old('email', $request->email) }}"
                required
                autofocus
                autocomplete="username"
                class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 text-sm focus:border-indigo-500 focus:ring-indigo-500/30"
            >
            <x-input-error :messages="$errors->get('email')" class="mt-1.5 text-xs" />
        </div>

        <div>
            <label for="password" class="block text-xs font-bold text-slate-700 dark:text-zinc-300 mb-1.5">Kata Sandi Baru</label>
            <input
                id="password"
                type="password"
                name="password"
                required
                autocomplete="new-password"
                class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 text-sm focus:border-indigo-500 focus:ring-indigo-500/30"
            >
            <x-input-error :messages="$errors->get('password')" class="mt-1.5 text-xs" />
        </div>

        <div>
            <label for="password_confirmation" class="block text-xs font-bold text-slate-700 dark:text-zinc-300 mb-1.5">Konfirmasi Kata Sandi Baru</label>
            <input
                id="password_confirmation"
                type="password"
                name="password_confirmation"
                required
                autocomplete="new-password"
                class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 text-sm focus:border-indigo-500 focus:ring-indigo-500/30"
            >
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-1.5 text-xs" />
        </div>

        <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold py-2.5 px-4 rounded-xl transition cursor-pointer">
            Simpan Kata Sandi Baru
        </button>
    </form>
</x-guest-layout>
