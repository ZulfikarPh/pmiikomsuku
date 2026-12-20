<button {{ $attributes->merge([
    'type' => 'submit',
    'class' => 'inline-flex items-center justify-center px-4 py-2.5 bg-indigo-600 hover:bg-indigo-500 active:bg-indigo-700 border border-indigo-500/50 rounded-xl font-bold text-xs text-white tracking-wide transition ease-in-out duration-150 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 disabled:opacity-50 cursor-pointer'
]) }}>
    {{ $slot }}
</button>
