@props(['status'])

@if ($status)
    {{--
        role="status" is an implicit polite live region, so a success message
        after a redirect is announced without interrupting the user.
    --}}
    <div
        {{ $attributes->merge(['class' => 'flex items-start gap-2 rounded-lg border border-brand-200 bg-brand-50 px-4 py-3 text-sm font-medium text-brand-800']) }}
        role="status"
    >
        <x-icon name="check" class="mt-0.5 h-4 w-4 shrink-0" />
        <span>{{ $status }}</span>
    </div>
@endif
