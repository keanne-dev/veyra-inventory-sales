@props(['variant' => 'neutral'])

@php
    /**
     * Status pills always pair a colour with a readable text label, so the
     * meaning survives for colour-blind users and in greyscale print.
     */
    $variants = [
        'neutral' => 'bg-slate-100 text-slate-700 ring-slate-200',
        'success' => 'bg-brand-50 text-brand-700 ring-brand-200',
        'warning' => 'bg-amber-50 text-amber-800 ring-amber-200',
        'danger' => 'bg-rose-50 text-rose-700 ring-rose-200',
        'info' => 'bg-sky-50 text-sky-700 ring-sky-200',
    ];
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset {$variants[$variant]}"]) }}>
    {{ $slot }}
</span>
