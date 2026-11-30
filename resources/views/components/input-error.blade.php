@props(['messages'])

@if ($messages)
    {{--
        `aria-live="polite"` announces errors that appear without a page load
        (inline validation). After a full-page submit the field also carries
        `aria-invalid`, and app.js focuses the first invalid control.
    --}}
    <ul
        {{ $attributes->merge(['class' => 'mt-1.5 space-y-1 text-sm text-rose-600']) }}
        data-field-error
        aria-live="polite"
    >
        @foreach ((array) $messages as $message)
            <li class="flex items-start gap-1.5">
                <x-icon name="alert" class="mt-0.5 h-4 w-4 shrink-0" />
                <span>{{ $message }}</span>
            </li>
        @endforeach
    </ul>
@endif
