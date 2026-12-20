<a {{ $attributes->merge([
    'class' => 'block w-full px-4 py-2 text-start text-xs font-medium text-zinc-300 hover:bg-zinc-800/80 hover:text-white focus:outline-none focus:bg-zinc-800 transition duration-150 ease-in-out'
]) }}>
    {{ $slot }}
</a>
