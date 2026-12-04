<x-app-layout>
    <x-slot name="title">Products</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Products</h1>
                <p class="mt-1 text-sm text-slate-500">
                    {{ trans_choice(':count item|:count items', $total, ['count' => $total]) }} in the catalogue.
                </p>
            </div>

            @can('create', App\Models\Product::class)
                <x-button :href="route('products.create')">
                    <x-icon name="plus" class="h-4 w-4" />
                    New product
                </x-button>
            @endcan
        </div>
    </x-slot>

    <div class="space-y-4">
        {{-- Filters are a GET form so the state lives in the URL and back/forward work. --}}
        <form method="GET" action="{{ route('products.index') }}" class="card flex flex-wrap items-end gap-3 p-4">
            <div class="min-w-[14rem] flex-1">
                <x-input-label for="q">Search</x-input-label>
                <x-text-input
                    id="q"
                    name="q"
                    type="search"
                    class="mt-1.5"
                    :value="$filters['q']"
                    placeholder="Name, SKU or barcode…"
                    autocomplete="off"
                />
            </div>

            <div class="min-w-[11rem]">
                <x-input-label for="category">Category</x-input-label>
                <select
                    id="category"
                    name="category"
                    class="mt-1.5 block w-full rounded-lg border-slate-300 bg-white px-3 py-2.5 text-base text-slate-900 shadow-sm focus:border-brand-500 focus:ring-brand-500 split:text-sm"
                >
                    <option value="">All categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected($filters['category'] === $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <x-button type="submit" variant="secondary">Filter</x-button>

            @if ($filters['q'] !== '' || $filters['category'] !== 0)
                <a
                    href="{{ route('products.index') }}"
                    class="rounded px-2 py-2 text-sm font-medium text-slate-600 underline-offset-4 hover:text-slate-900 hover:underline"
                >
                    Clear
                </a>
            @endif
        </form>

        @if ($products->isEmpty())
            <x-empty-state
                icon="products"
                :title="$filters['q'] !== '' || $filters['category'] !== 0 ? 'No products match those filters' : 'No products yet'"
                :description="$filters['q'] !== '' || $filters['category'] !== 0
                    ? 'Try a different search term, or clear the filters to see everything.'
                    : 'Add your first product to start tracking stock and sales.'"
            >
                <x-slot name="action">
                    @if ($filters['q'] !== '' || $filters['category'] !== 0)
                        <x-button :href="route('products.index')" variant="secondary" size="sm">Clear filters</x-button>
                    @else
                        <x-button :href="route('products.create')" size="sm">Add your first product</x-button>
                    @endif
                </x-slot>
            </x-empty-state>
        @else
            <div class="card overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <caption class="sr-only">Products in your catalogue</caption>

                        <thead class="bg-slate-50 text-left text-xs uppercase tracking-wider text-slate-500">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-semibold">Product</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Category</th>
                                {{-- Stock is derived from the ledger, so it is shown where the product is. --}}
                                <th scope="col" class="whitespace-nowrap px-4 py-3 text-right font-semibold">On hand</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold">Price</th>
                                {{-- Secondary figures fold away on narrow screens; the row stays scannable. --}}
                                <th scope="col" class="hidden whitespace-nowrap px-4 py-3 text-right font-semibold xl:table-cell">Cost</th>
                                <th scope="col" class="hidden whitespace-nowrap px-4 py-3 text-right font-semibold xl:table-cell">Reorder at</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3 font-semibold">Status</th>
                                <th scope="col" class="px-4 py-3">
                                    <span class="sr-only">Actions</span>
                                </th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">
                            @foreach ($products as $product)
                                <tr class="transition-colors duration-150 hover:bg-slate-50/70">
                                    <td class="min-w-44 px-4 py-3">
                                        <p class="font-medium text-slate-900">{{ $product->name }}</p>
                                        <p class="font-mono text-xs text-slate-500" translate="no">{{ $product->sku }}</p>
                                        {{-- The folded columns reappear here below xl, so no data is lost on narrow screens. --}}
                                        <p class="nums mt-0.5 text-xs text-slate-500 xl:hidden">
                                            Cost {{ $product->costLabel() }} · Reorder at {{ $product->reorder_level }}
                                        </p>
                                    </td>

                                    <td class="px-4 py-3 text-slate-600">
                                        {{ $product->category?->name ?? '—' }}
                                    </td>

                                    <td class="nums whitespace-nowrap px-4 py-3 text-right">
                                        <span class="font-medium text-slate-900">{{ number_format($product->onHand()) }}</span>
                                        @if ($product->isLowStock())
                                            {{-- Text, not just colour: the state must be readable without it. --}}
                                            <span class="block text-xs font-medium text-rose-700">Low</span>
                                        @endif
                                    </td>

                                    <td class="nums whitespace-nowrap px-4 py-3 text-right text-slate-700">
                                        {{ $product->priceLabel() }}
                                    </td>

                                    <td class="nums hidden whitespace-nowrap px-4 py-3 text-right text-slate-500 xl:table-cell">
                                        {{ $product->costLabel() }}
                                    </td>

                                    <td class="nums hidden whitespace-nowrap px-4 py-3 text-right text-slate-500 xl:table-cell">
                                        {{ $product->reorder_level }}
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3">
                                        @if ($product->is_active)
                                            <x-badge variant="success">Active</x-badge>
                                        @else
                                            <x-badge variant="neutral">Inactive</x-badge>
                                        @endif
                                    </td>

                                    <td class="px-4 py-3">
                                        <div class="flex items-center justify-end gap-1">
                                            <a
                                                href="{{ route('products.edit', $product) }}"
                                                class="inline-flex h-9 items-center rounded-lg px-3 text-sm font-medium text-brand-700 transition-colors duration-150 hover:bg-brand-50"
                                            >
                                                Edit
                                            </a>

                                            @can('delete', $product)
                                                <form
                                                    method="POST"
                                                    action="{{ route('products.destroy', $product) }}"
                                                    data-confirm="Delete “{{ $product->name }}”? It will disappear from the catalogue."
                                                >
                                                    @csrf
                                                    @method('DELETE')
                                                    <button
                                                        type="submit"
                                                        class="inline-flex h-9 items-center rounded-lg px-3 text-sm font-medium text-rose-600 transition-colors duration-150 hover:bg-rose-50"
                                                    >
                                                        Delete
                                                    </button>
                                                </form>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="pt-1">
                {{ $products->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
