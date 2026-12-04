@php
    $hasItemsError = $errors->has('items');
@endphp

<x-app-layout>
    <x-slot name="title">Record a sale</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Record a sale</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Enter the quantity sold for each product. Stock is deducted when you record it.
                </p>
            </div>

            <x-button :href="route('sales.index')" variant="ghost" size="sm">Back to sales</x-button>
        </div>
    </x-slot>

    <div class="space-y-4">
        {{-- Filtering is a GET form so the search lives in the URL and survives a validation round trip. --}}
        <form method="GET" action="{{ route('sales.create') }}" class="card flex flex-wrap items-end gap-3 p-4">
            <div class="min-w-[14rem] flex-1">
                <x-input-label for="q">Find a product</x-input-label>
                <x-text-input
                    id="q"
                    name="q"
                    type="search"
                    class="mt-1.5"
                    :value="$search"
                    placeholder="Name, SKU or barcode…"
                    autocomplete="off"
                />
            </div>

            <x-button type="submit" variant="secondary">Search</x-button>

            @if ($search !== '')
                <a
                    href="{{ route('sales.create') }}"
                    class="rounded px-2 py-2 text-sm font-medium text-slate-600 underline-offset-4 hover:text-slate-900 hover:underline"
                >
                    Clear
                </a>
            @endif
        </form>

        @if ($products->isEmpty())
            <x-empty-state
                icon="products"
                title="{{ $search !== '' ? 'No products match that search' : 'Nothing to sell yet' }}"
                description="{{ $search !== ''
                    ? 'Try a different term, or clear the search to see the whole catalogue.'
                    : 'Add an active product with stock before recording a sale.' }}"
            >
                <x-slot name="action">
                    <x-button :href="route('products.index')" size="sm">Go to products</x-button>
                </x-slot>
            </x-empty-state>
        @else
            <form method="POST" action="{{ route('sales.store') }}" class="space-y-4">
                @csrf

                @if ($hasItemsError)
                    {{-- A single message for the form as a whole; item errors sit beside their input. --}}
                    <div
                        role="alert"
                        class="flex items-start gap-2 rounded-lg bg-rose-50 p-4 text-sm text-rose-700 ring-1 ring-inset ring-rose-200"
                    >
                        <x-icon name="alert" class="mt-0.5 h-4 w-4 shrink-0" />
                        <span>{{ $errors->first('items') }}</span>
                    </div>
                @endif

                <div class="card overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <caption class="sr-only">Products available to sell</caption>

                            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th scope="col" class="px-4 py-3 font-semibold">Product</th>
                                    <th scope="col" class="px-4 py-3 text-right font-semibold">Price</th>
                                    <th scope="col" class="whitespace-nowrap px-4 py-3 text-right font-semibold">On hand</th>
                                    <th scope="col" class="w-32 px-4 py-3 font-semibold">Quantity sold</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-100">
                                @foreach ($products as $product)
                                    @php
                                        $onHand = $product->onHand();
                                        $inputId = 'quantity-'.$product->id;
                                        $errorId = 'quantity-'.$product->id.'-error';
                                        $fieldError = $errors->first('items.'.$product->id);
                                    @endphp

                                    <tr class="transition-colors duration-150 hover:bg-slate-50/70">
                                        <td class="min-w-44 px-4 py-3">
                                            <label for="{{ $inputId }}" class="font-medium text-slate-900">
                                                {{ $product->name }}
                                            </label>
                                            <p class="font-mono text-xs text-slate-500" translate="no">{{ $product->sku }}</p>
                                        </td>

                                        <td class="nums whitespace-nowrap px-4 py-3 text-right text-slate-700">
                                            {{ $product->priceLabel() }}
                                        </td>

                                        <td class="nums whitespace-nowrap px-4 py-3 text-right">
                                            <span class="font-medium text-slate-900">{{ number_format($onHand) }}</span>
                                            @if ($product->isLowStock())
                                                <span class="block text-xs font-medium text-rose-700">Low</span>
                                            @endif
                                        </td>

                                        <td class="px-4 py-3">
                                            @if ($onHand <= 0)
                                                <span class="text-xs font-medium text-slate-500">Out of stock</span>
                                            @else
                                                <input
                                                    id="{{ $inputId }}"
                                                    name="items[{{ $product->id }}]"
                                                    type="number"
                                                    inputmode="numeric"
                                                    min="0"
                                                    max="{{ $onHand }}"
                                                    step="1"
                                                    value="{{ old('items.'.$product->id) }}"
                                                    class="nums block w-full rounded-lg border-slate-300 bg-white px-3 py-2 text-right text-base text-slate-900 shadow-sm focus:border-brand-500 focus:ring-brand-500 split:text-sm"
                                                    placeholder="0"
                                                    @if ($fieldError)
                                                        aria-invalid="true"
                                                        aria-describedby="{{ $errorId }}"
                                                    @endif
                                                >
                                            @endif

                                            @if ($fieldError)
                                                <p id="{{ $errorId }}" class="mt-1 text-xs text-rose-700">
                                                    {{ $fieldError }}
                                                </p>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card p-5">
                    <div class="grid gap-4 split:grid-cols-3">
                        <div class="split:col-span-2" data-field>
                            <x-input-label for="note">Note <span class="font-normal text-slate-500">(optional)</span></x-input-label>
                            <x-text-input
                                id="note"
                                name="note"
                                type="text"
                                class="mt-1.5"
                                :value="old('note')"
                                placeholder="e.g. Walk-in customer…"
                                maxlength="255"
                            />
                            <x-input-error :messages="$errors->get('note')" />
                        </div>

                        <div class="flex flex-col items-start justify-end gap-2">
                            <p class="text-xs text-slate-500">
                                The total is calculated from the prices shown, when the sale is recorded.
                            </p>
                            <x-button type="submit">Record sale</x-button>
                        </div>
                    </div>
                </div>
            </form>
        @endif
    </div>
</x-app-layout>
