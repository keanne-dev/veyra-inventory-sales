@props([
    'icon' => 'products',
    'title',
    'description' => null,
])

{{--
    A designed empty state: it explains why the area is blank and always
    offers a way forward via the `action` slot. Never leave a dead end.
--}}
<div {{ $attributes->merge(['class' => 'card flex flex-col items-center px-6 py-12 text-center']) }}>
    <span class="flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-500" aria-hidden="true">
        <x-icon :name="$icon" class="h-6 w-6" />
    </span>

    <h2 class="mt-4 text-base font-semibold text-slate-900">{{ $title }}</h2>

    @if ($description)
        <p class="mt-1 max-w-sm text-sm text-slate-500">{{ $description }}</p>
    @endif

    @isset($action)
        <div class="mt-6">
            {{ $action }}
        </div>
    @endisset
</div>
