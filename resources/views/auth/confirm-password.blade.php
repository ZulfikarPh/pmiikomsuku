<x-guest-layout>
    <x-slot name="title">Konfirmasi Kata Sandi</x-slot>

    <div class="mb-4 space-y-1.5">
        <h1 class="text-lg font-extrabold text-slate-900 dark:text-white">Konfirmasi Kata Sandi</h1>
        <p class="text-xs text-slate-500 dark:text-zinc-400 leading-relaxed">
            Ini adalah area aman aplikasi. Masukkan kata sandi Anda terlebih dahulu sebelum melanjutkan.
        </p>
    </div>

    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-4">
        @csrf

        <div>
            <label for="password" class="block text-xs font-bold text-slate-700 dark:text-zinc-300 mb-1.5">Kata Sandi</label>
            <input
                id="password"
                type="password"
                name="password"
                required
                autocomplete="current-password"
                class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 text-sm focus:border-indigo-500 focus:ring-indigo-500/30"
            >
            <x-input-error :messages="$errors->get('password')" class="mt-1.5 text-xs" />
        </div>

        <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold py-2.5 px-4 rounded-xl transition cursor-pointer">
            Konfirmasi
        </button>
    </form>
</x-guest-layout>
