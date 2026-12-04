<x-app-layout>
    <x-slot name="title">Edit {{ $supplier->name }}</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ $supplier->name }}</h1>
                <p class="mt-1 text-sm text-slate-500">Update the supplier's contact details.</p>
            </div>

            <x-button :href="route('suppliers.index')" variant="ghost" size="sm">Back to suppliers</x-button>
        </div>
    </x-slot>

    <div class="mx-auto max-w-3xl">
        <div class="card p-6">
            @include('suppliers.partials.form', [
                'action' => route('suppliers.update', $supplier),
                'method' => 'PATCH',
                'submitLabel' => 'Save changes',
            ])
        </div>
    </div>
</x-app-layout>
