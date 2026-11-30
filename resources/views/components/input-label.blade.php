@props(['value' => null, 'mono' => false])

@php
    /*
     * Two label treatments:
     * - default: standard sentence-case field label
     * - mono:    uppercase, letter-spaced, monospace — used on the sign-in
     *            screen to echo a ledger/till aesthetic
     *
     * Only the chosen classes are applied (rather than merging both sets),
     * so there is no specificity clash when a caller adds its own classes.
     */
    $styles = $mono
        ? 'font-mono text-[11px] font-medium uppercase tracking-[0.14em] text-slate-500'
        : 'text-sm font-medium text-slate-700';
@endphp

{{--
    A native <label> is used (rather than ARIA) so clicking the text focuses
    the control and assistive tech announces the association natively.
--}}
<label {{ $attributes->merge(['class' => "block {$styles}"]) }}>
    {{ $value ?? $slot }}
</label>
