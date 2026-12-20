<button {{ $attributes->merge([
    'type' => 'submit',
    'class' => 'inline-flex items-center justify-center px-4 py-2.5 bg-rose-600/90 hover:bg-rose-500 active:bg-rose-700 border border-rose-500/50 rounded-xl font-bold text-xs text-white tracking-wide transition ease-in-out duration-150 focus:outline-none focus:ring-2 focus:ring-rose-500/40 disabled:opacity-50 cursor-pointer'
]) }}>
    {{ $slot }}
</button>
