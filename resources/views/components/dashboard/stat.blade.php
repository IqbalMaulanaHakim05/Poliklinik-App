@props(['label', 'value', 'hint', 'icon', 'tone' => 'blue'])
@php
    $tones = [
        'blue' => 'bg-indigo-50 text-indigo-700',
        'green' => 'bg-emerald-50 text-emerald-700',
        'amber' => 'bg-amber-50 text-amber-700',
        'violet' => 'bg-violet-50 text-violet-700',
    ];
@endphp
<article class="dashboard-stat">
    <div class="flex items-center justify-between gap-3">
        <h2 class="text-sm font-medium text-slate-500">{{ $label }}</h2>
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $tones[$tone] ?? $tones['blue'] }}"><i class="fas {{ $icon }}" aria-hidden="true"></i></span>
    </div>
    <p class="mt-3 text-3xl font-bold tracking-tight text-slate-800 tabular-nums">{{ number_format($value, 0, ',', '.') }}</p>
    <p class="mt-2 text-xs leading-relaxed text-slate-500">{{ $hint }}</p>
</article>
