<x-guest-layout>
    <x-slot name="title">Lupa Kata Sandi</x-slot>

    <div class="mb-4">
        <h1 class="text-lg font-extrabold text-slate-900 dark:text-white">Reset Kata Sandi</h1>
        <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1 leading-relaxed">
            Masukkan alamat email akun Anda. Kami akan mengirimkan tautan untuk mengatur ulang kata sandi.
        </p>
    </div>

    <x-auth-session-status class="mb-4 text-xs font-medium text-emerald-600 dark:text-emerald-400" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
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
                placeholder="nama@email.com"
                class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 placeholder-slate-400 dark:placeholder-zinc-500 text-sm focus:border-indigo-500 focus:ring-indigo-500/30"
            >
            <x-input-error :messages="$errors->get('email')" class="mt-1.5 text-xs" />
        </div>

        <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold py-2.5 px-4 rounded-xl transition cursor-pointer">
            Kirim Tautan Reset Kata Sandi
        </button>

        <p class="pt-2 text-center text-xs text-slate-500 dark:text-zinc-400">
            <a href="{{ route('login') }}" class="font-bold text-indigo-600 dark:text-indigo-400 hover:underline">
                &larr; Kembali ke halaman masuk
            </a>
        </p>
    </form>
</x-guest-layout>
