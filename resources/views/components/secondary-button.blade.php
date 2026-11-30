@props(['disabled' => false])

{{--
    Backwards-compatible alias so existing Breeze views keep working while
    they are migrated to <x-button variant="secondary">.
--}}
<x-button variant="secondary" :disabled="$disabled" {{ $attributes }}>
    {{ $slot }}
</x-button>
