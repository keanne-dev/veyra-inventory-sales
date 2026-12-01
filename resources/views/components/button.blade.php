@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'href' => null,
])

@php
    /**
     * Base button styles shared by every variant. `focus-visible` styles are
     * intentionally left to the global :focus-visible rule in app.css so the
     * ring is identical across buttons and links.
     */
    $base = 'inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-lg font-semibold transition-colors duration-150 disabled:cursor-not-allowed disabled:opacity-60';

    $variants = [
        'primary' => 'bg-brand-700 text-white shadow-sm hover:bg-brand-800 active:bg-brand-900',
        'secondary' => 'border border-slate-300 bg-white text-slate-700 shadow-sm hover:bg-slate-50 hover:text-slate-900 active:bg-slate-100',
        'ghost' => 'text-slate-600 hover:bg-slate-100 hover:text-slate-900',
        'danger' => 'bg-rose-600 text-white shadow-sm hover:bg-rose-700 active:bg-rose-800',
    ];

    /**
     * Heights meet the 44px touch-target guidance on the default size and
     * never drop below the 24px minimum on the compact size.
     */
    $sizes = [
        'sm' => 'h-9 px-3 text-sm',
        'md' => 'h-11 px-4 text-sm',
    ];

    $classes = "{$base} {$variants[$variant]} {$sizes[$size]}";

    /*
     * Navigation actions ("New product") must be real links so they support
     * middle-click, Ctrl+click and open-in-new-tab. Passing `href` swaps the
     * element to an <a> while keeping identical styling.
     */
    $tag = $href ? 'a' : 'button';
@endphp

<{{ $tag }}
    @if ($href)
        href="{{ $href }}"
    @else
        type="{{ $type }}"
    @endif
    {{ $attributes->merge(['class' => $classes]) }}
>
    @unless ($href)
        {{--
            The spinner is rendered up-front and hidden with CSS. Showing it on
            submit therefore cannot shift the label or change the button width.
            app.js toggles the `hidden` class and the aria-busy state.
        --}}
        <svg
            data-button-spinner
            class="hidden h-4 w-4 animate-spin"
            viewBox="0 0 24 24"
            fill="none"
            aria-hidden="true"
            focusable="false"
        >
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4Z" />
        </svg>

        <span data-button-label>{{ $slot }}</span>
    @else
        {{ $slot }}
    @endunless
</{{ $tag }}>
