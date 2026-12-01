<x-app-layout>
    <x-slot name="title">Edit {{ $product->name }}</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="min-w-0">
                <h1 class="truncate text-2xl font-semibold tracking-tight text-slate-900">
                    {{ $product->name }}
                </h1>
                <p class="mt-1 text-sm text-slate-500">
                    Editing <span class="font-mono text-xs" translate="no">{{ $product->sku }}</span>
                </p>
            </div>

            <x-button :href="route('products.index')" variant="ghost" size="sm">Back to products</x-button>
        </div>
    </x-slot>

    <div class="mx-auto max-w-3xl">
        <div class="card p-6">
            @include('products.partials.form', [
                'action' => route('products.update', $product),
                'method' => 'PATCH',
                'submitLabel' => 'Save changes',
            ])
        </div>
    </div>
</x-app-layout>
