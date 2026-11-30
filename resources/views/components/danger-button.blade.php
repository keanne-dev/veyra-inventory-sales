@props(['disabled' => false])

{{-- Alias for destructive actions; see components/button.blade.php. --}}
<x-button variant="danger" :disabled="$disabled" {{ $attributes }}>
    {{ $slot }}
</x-button>
