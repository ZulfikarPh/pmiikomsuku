<button {{ $attributes->merge([
    'type' => 'button',
    'class' => 'inline-flex items-center justify-center px-4 py-2.5 bg-[#18181f] hover:bg-zinc-800 active:bg-zinc-900 border border-zinc-700/80 rounded-xl font-bold text-xs text-zinc-200 tracking-wide transition ease-in-out duration-150 focus:outline-none focus:ring-2 focus:ring-zinc-600/40 disabled:opacity-50 cursor-pointer'
]) }}>
    {{ $slot }}
</button>
