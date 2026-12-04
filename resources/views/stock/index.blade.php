@php
    /*
     * Type → badge colour. Receipts add stock (green), adjustments usually
     * remove it (amber), sales are informational here (sky).
     */
    $variant = fn (App\Enums\StockMovementType $type) => match ($type) {
        App\Enums\StockMovementType::Receipt => 'success',
        App\Enums\StockMovementType::Adjustment => 'warning',
        App\Enums\StockMovementType::Sale => 'info',
        App\Enums\StockMovementType::SaleVoid => 'danger',
        App\Enums\StockMovementType::PurchaseVoid => 'danger',
    };
@endphp

<x-app-layout>
    <x-slot name="title">Stock movements</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Stock movements</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Every quantity change, in order. Entries are never edited — a mistake is corrected with an opposite movement.
                </p>
            </div>

            <x-button :href="route('products.index')" variant="secondary" size="sm">
                Back to products
            </x-button>
        </div>
    </x-slot>

    <div class="space-y-4">
        {{-- Filters live in the URL so the view can be linked and refreshed. --}}
        <form method="GET" action="{{ route('stock.index') }}" class="card flex flex-wrap items-end gap-3 p-4">
            <div class="min-w-[12rem]">
                <x-input-label for="type">Movement type</x-input-label>
                <select
                    id="type"
                    name="type"
                    class="mt-1.5 block w-full rounded-lg border-slate-300 bg-white px-3 py-2.5 text-base text-slate-900 shadow-sm focus:border-brand-500 focus:ring-brand-500 split:text-sm"
                >
                    <option value="">All types</option>
                    @foreach ($types as $type)
                        <option value="{{ $type->value }}" @selected($selectedType === $type->value)>
                            {{ $type->label() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <x-button type="submit" variant="secondary">Filter</x-button>

            @if ($selectedType !== '')
                <a
                    href="{{ route('stock.index') }}"
                    class="rounded px-2 py-2 text-sm font-medium text-slate-600 underline-offset-4 hover:text-slate-900 hover:underline"
                >
                    Clear
                </a>
            @endif
        </form>

        @if ($movements->isEmpty())
            <x-empty-state
                icon="stock"
                title="No stock movements yet"
                description="Receive a purchase or record stock from a product's page and the history will appear here."
            >
                <x-slot name="action">
                    <x-button :href="route('products.index')" size="sm">Go to products</x-button>
                </x-slot>
            </x-empty-state>
        @else
            <div class="card overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <caption class="sr-only">All stock movements, newest first</caption>

                        <thead class="bg-slate-50 text-left text-xs uppercase tracking-wider text-slate-500">
                            <tr>
                                <th scope="col" class="whitespace-nowrap px-4 py-3 font-semibold">When</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Product</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Type</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold">Change</th>
                                <th scope="col" class="hidden px-4 py-3 font-semibold split:table-cell">Note</th>
                                <th scope="col" class="hidden whitespace-nowrap px-4 py-3 font-semibold split:table-cell">Recorded by</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">
                            @foreach ($movements as $movement)
                                <tr class="transition-colors duration-150 hover:bg-slate-50/70">
                                    <td class="whitespace-nowrap px-4 py-3 text-slate-600">
                                        <time datetime="{{ $movement->created_at->toIso8601String() }}">
                                            {{ $movement->created_at->timezone($timezone)->isoFormat('D MMM Y') }}
                                            <span class="block text-xs text-slate-500">{{ $movement->created_at->timezone($timezone)->format('H:i') }}</span>
                                        </time>
                                    </td>

                                    <td class="px-4 py-3">
                                        @if ($movement->product)
                                            <a
                                                href="{{ route('products.edit', $movement->product) }}"
                                                class="font-medium text-slate-900 underline-offset-4 hover:text-brand-700 hover:underline"
                                            >
                                                {{ $movement->product->name }}
                                            </a>
                                            <p class="font-mono text-xs text-slate-500" translate="no">{{ $movement->product->sku }}</p>
                                        @else
                                            {{-- Only possible if a product row was hard-deleted. --}}
                                            <span class="text-slate-500">Deleted product</span>
                                        @endif
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3">
                                        <x-badge :variant="$variant($movement->type)">{{ $movement->type->label() }}</x-badge>
                                    </td>

                                    <td @class([
                                        'nums whitespace-nowrap px-4 py-3 text-right font-medium',
                                        'text-brand-700' => $movement->quantity > 0,
                                        'text-rose-600' => $movement->quantity < 0,
                                    ])>
                                        {{ $movement->signedQuantity() }}
                                        <span class="sr-only">{{ $movement->quantity > 0 ? 'units added' : 'units removed' }}</span>
                                    </td>

                                    <td class="hidden max-w-xs px-4 py-3 text-slate-600 split:table-cell">
                                        <span class="line-clamp-2">{{ $movement->note ?: '—' }}</span>
                                    </td>

                                    <td class="hidden whitespace-nowrap px-4 py-3 text-slate-500 split:table-cell">
                                        {{ $movement->user?->name ?? 'System' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="pt-1">
                {{ $movements->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
