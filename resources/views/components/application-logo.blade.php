{{--
    Veyra brand mark.
    A filled rounded tile with a "V" monogram. `currentColor` drives the tile
    so the same component works on light and dark surfaces. The wordmark is
    marked translate="no" so machine translation never mangles the brand name.
--}}
@props(['class' => 'h-9 w-9'])

<svg
    {{ $attributes->merge(['class' => $class]) }}
    viewBox="0 0 32 32"
    fill="none"
    aria-hidden="true"
    focusable="false"
>
    <rect width="32" height="32" rx="9" fill="currentColor" />
    <path
        d="M9 10.5 16 21.5l7-11"
        stroke="white"
        stroke-width="2.7"
        stroke-linecap="round"
        stroke-linejoin="round"
    />
</svg>
