@props(['disabled' => false])

<input
    @disabled($disabled)
    {{ $attributes->merge([
        'class' => 'bg-[#18181f] text-zinc-100 placeholder-zinc-500 border border-zinc-800 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/25 rounded-xl shadow-2xs text-sm transition disabled:opacity-50 disabled:cursor-not-allowed'
    ]) }}
>
