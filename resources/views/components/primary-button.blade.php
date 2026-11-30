@props(['disabled' => false])

{{-- Alias for the main call to action; see components/button.blade.php. --}}
<x-button variant="primary" :disabled="$disabled" {{ $attributes }}>
    {{ $slot }}
</x-button>
