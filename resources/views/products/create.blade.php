<x-app-layout>
    <x-slot name="title">New product</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">New product</h1>
            <p class="mt-1 text-sm text-slate-500">Add an item to your catalogue.</p>
        </div>
    </x-slot>

    <div class="mx-auto max-w-3xl">
        <div class="card p-6">
            @include('products.partials.form', [
                'action' => route('products.store'),
                'method' => 'POST',
                'submitLabel' => 'Create product',
            ])
        </div>
    </div>
</x-app-layout>
