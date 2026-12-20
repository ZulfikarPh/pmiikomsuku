<x-guest-layout>
    <x-slot name="title">Daftar Kader</x-slot>

    <div class="mb-5">
        <h1 class="text-lg font-extrabold text-slate-900 dark:text-white">Daftar Akun Kader</h1>
        <p class="text-xs text-slate-500 dark:text-zinc-400 mt-0.5">Lengkapi data akun untuk bergabung dalam sistem kaderisasi.</p>
    </div>

    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf

        <div>
            <label for="name" class="block text-xs font-bold text-slate-700 dark:text-zinc-300 mb-1.5">Nama Lengkap</label>
            <input
                id="name"
                type="text"
                name="name"
                value="{{ old('name') }}"
                required
                autofocus
                autocomplete="name"
                placeholder="Nama lengkap sesuai identitas"
                class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 placeholder-slate-400 dark:placeholder-zinc-500 text-sm focus:border-indigo-500 focus:ring-indigo-500/30"
            >
            <x-input-error :messages="$errors->get('name')" class="mt-1.5 text-xs" />
        </div>

        <div>
            <label for="email" class="block text-xs font-bold text-slate-700 dark:text-zinc-300 mb-1.5">Email</label>
            <input
                id="email"
                type="email"
                name="email"
                value="{{ old('email') }}"
                required
                autocomplete="username"
                placeholder="nama@email.com"
                class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 placeholder-slate-400 dark:placeholder-zinc-500 text-sm focus:border-indigo-500 focus:ring-indigo-500/30"
            >
            <x-input-error :messages="$errors->get('email')" class="mt-1.5 text-xs" />
        </div>

        <div>
            <label for="password" class="block text-xs font-bold text-slate-700 dark:text-zinc-300 mb-1.5">Kata Sandi</label>
            <input
                id="password"
                type="password"
                name="password"
                required
                autocomplete="new-password"
                placeholder="Minimal 8 karakter"
                class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 placeholder-slate-400 dark:placeholder-zinc-500 text-sm focus:border-indigo-500 focus:ring-indigo-500/30"
            >
            <x-input-error :messages="$errors->get('password')" class="mt-1.5 text-xs" />
        </div>

        <div>
            <label for="password_confirmation" class="block text-xs font-bold text-slate-700 dark:text-zinc-300 mb-1.5">Konfirmasi Kata Sandi</label>
            <input
                id="password_confirmation"
                type="password"
                name="password_confirmation"
                required
                autocomplete="new-password"
                placeholder="Ulangi kata sandi"
                class="w-full rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 placeholder-slate-400 dark:placeholder-zinc-500 text-sm focus:border-indigo-500 focus:ring-indigo-500/30"
            >
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-1.5 text-xs" />
        </div>

        <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold py-2.5 px-4 rounded-xl transition cursor-pointer">
            Daftar Akun
        </button>

        <p class="pt-2 text-center text-xs text-slate-500 dark:text-zinc-400">
            Sudah terdaftar?
            <a href="{{ route('login') }}" class="font-bold text-indigo-600 dark:text-indigo-400 hover:underline">
                Masuk di sini
            </a>
        </p>
    </form>
</x-guest-layout>
