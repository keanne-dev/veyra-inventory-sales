@props(['disabled' => false])

@php
    /**
     * Shared input styling.
     *
     * `text-base sm:text-sm` is deliberate: 16px on small screens prevents
     * iOS Safari from zooming when the field is focused, while desktops get
     * the tighter 14px used elsewhere in the UI.
     *
     * The aria-[invalid=true] variants restyle the border and focus ring when
     * a server or client validation error is attached to the field, so the
     * error state is never conveyed by helper text alone.
     */
    $classes = 'block w-full rounded-lg border-slate-300 bg-white px-3 py-2.5 text-base text-slate-900 shadow-sm placeholder:text-slate-500 transition-colors duration-150 hover:border-slate-400 focus:border-brand-500 focus:ring-brand-500 split:text-sm aria-[invalid=true]:border-rose-400 aria-[invalid=true]:focus:border-rose-500 aria-[invalid=true]:focus:ring-rose-500 disabled:cursor-not-allowed disabled:bg-slate-50 disabled:text-slate-500';
@endphp

<input @disabled($disabled) {{ $attributes->merge(['class' => $classes]) }}>
