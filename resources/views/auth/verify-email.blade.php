<x-guest-layout>
    <x-slot name="title">Verifikasi Email</x-slot>

    <div class="mb-4 space-y-2">
        <h1 class="text-lg font-extrabold text-slate-900 dark:text-white">Verifikasi Alamat Email</h1>
        <p class="text-xs text-slate-500 dark:text-zinc-400 leading-relaxed">
            Terima kasih telah mendaftar. Sebelum melanjutkan, silakan verifikasi alamat email Anda melalui tautan yang baru saja kami kirimkan. Jika belum menerima email, kami dapat mengirim ulang.
        </p>
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 dark:bg-emerald-500/10 dark:border-emerald-500/30 dark:text-emerald-300 text-xs font-medium">
            Tautan verifikasi baru telah dikirimkan ke alamat email yang Anda daftarkan.
        </div>
    @endif

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-1">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="w-full sm:w-auto bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold py-2.5 px-4 rounded-xl transition cursor-pointer">
                Kirim Ulang Email Verifikasi
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="w-full sm:w-auto text-xs font-semibold text-slate-600 dark:text-zinc-400 hover:text-rose-600 dark:hover:text-rose-400 py-2 px-3 rounded-xl transition cursor-pointer">
                Keluar
            </button>
        </form>
    </div>
</x-guest-layout>
