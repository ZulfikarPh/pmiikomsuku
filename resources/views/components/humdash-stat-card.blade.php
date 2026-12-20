@props([
    'title' => 'Statistik',
    'value' => '0',
    'delta' => '+0%',
    'positive' => true,
    'caption' => 'vs periode lalu',
    'accent' => 'blue',
    'bars' => [35, 52, 40, 68, 55, 78, 60, 88, 72, 95, 65, 82],
])

@php
    $barColor = match ($accent) {
        'emerald' => 'bg-emerald-500/35 dark:bg-emerald-500/45',
        'amber' => 'bg-amber-500/35 dark:bg-amber-500/45',
        'cyan' => 'bg-cyan-500/35 dark:bg-cyan-500/45',
        default => 'bg-indigo-500/35 dark:bg-indigo-500/45',
    };

    $peakColor = match ($accent) {
        'emerald' => 'bg-emerald-600 dark:bg-emerald-400',
        'amber' => 'bg-amber-500 dark:bg-amber-400',
        'cyan' => 'bg-cyan-600 dark:bg-cyan-400',
        default => 'bg-indigo-600 dark:bg-indigo-400',
    };

    $maxVal = max($bars ?: [1]);
@endphp

<div class="bg-white dark:bg-[#111115] border border-slate-200/90 dark:border-zinc-800/90 rounded-2xl p-5 flex items-end justify-between gap-4 hover:border-slate-300 dark:hover:border-zinc-700 transition shadow-2xs dark:shadow-none">
    <div class="min-w-0">
        <div class="text-sm font-medium text-slate-600 dark:text-zinc-300 truncate">{{ $title }}</div>
        <div class="text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight mt-2.5">{{ $value }}</div>
        <div class="mt-2.5 flex items-center gap-1.5 text-xs">
            <span class="font-bold {{ $positive ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                {{ $positive ? '↑' : '↓' }} {{ $delta }}
            </span>
            <span class="text-slate-500 dark:text-zinc-500 truncate">{{ $caption }}</span>
        </div>
    </div>

    <div class="h-20 w-28 flex items-end justify-between gap-1 shrink-0 pt-2 border-b border-dashed border-slate-200 dark:border-zinc-800">
        @foreach ($bars as $idx => $bar)
            @php
                $heightPct = max(15, min(100, (int) round(($bar / $maxVal) * 100)));
                $isPeak = $idx === count($bars) - 2;
            @endphp
            <span
                class="w-1.5 rounded-t-sm transition-all {{ $isPeak ? $peakColor : $barColor }}"
                style="height: {{ $heightPct }}%"
            ></span>
        @endforeach
    </div>
</div>
