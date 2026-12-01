@props(['rows' => 4])

{{--
    Multi-line text input, mirroring x-text-input's border, focus and error
    states so forms stay visually consistent.
--}}
<textarea
    {{ $attributes->merge([
        'rows' => $rows,
        'class' => 'block w-full rounded-lg border-slate-300 bg-white px-3 py-2.5 text-base text-slate-900 shadow-sm placeholder:text-slate-500 transition-colors duration-150 hover:border-slate-400 focus:border-brand-500 focus:ring-brand-500 split:text-sm aria-[invalid=true]:border-rose-400 aria-[invalid=true]:focus:border-rose-500 aria-[invalid=true]:focus:ring-rose-500 disabled:cursor-not-allowed disabled:bg-slate-50 disabled:text-slate-500',
    ]) }}
>{{ $slot }}</textarea>
