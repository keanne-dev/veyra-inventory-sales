@php
    $hasItemsError = $errors->has('items');
    $quantityClasses = 'nums block w-full rounded-lg border-slate-300 bg-white px-3 py-2 text-right text-base text-slate-900 shadow-sm placeholder:text-slate-500 focus:border-brand-500 focus:ring-brand-500 split:text-sm aria-[invalid=true]:border-rose-400';
    $costClasses = 'nums block w-full rounded-lg border-slate-300 bg-white px-3 py-2 text-right text-base text-slate-900 shadow-sm placeholder:text-slate-500 focus:border-brand-500 focus:ring-brand-500 split:text-sm aria-[invalid=true]:border-rose-400';
@endphp

<x-app-layout>
    <x-slot name="title">Receive a purchase</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Receive a purchase</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Enter what arrived and the cost paid per unit. Stock is added when you record it.
                </p>
            </div>

            <x-button :href="route('purchases.index')" variant="ghost" size="sm">Back to purchases</x-button>
        </div>
    </x-slot>

    @if ($suppliers->isEmpty())
        <x-empty-state
            icon="suppliers"
            title="No active suppliers yet"
            description="Add the business this stock came from before receiving a purchase."
        >
            <x-slot name="action">
                <x-button :href="route('suppliers.create')" size="sm">Add a supplier</x-button>
            </x-slot>
        </x-empty-state>
    @elseif ($products->isEmpty())
        <x-empty-state
            icon="products"
            title="{{ $search !== '' ? 'No products match that search' : 'Nothing to receive yet' }}"
            description="{{ $search !== ''
                ? 'Try a different term, or clear the search to see the whole catalogue.'
                : 'Add an active product before receiving stock against it.' }}"
        >
            <x-slot name="action">
                @if ($search !== '')
                    <x-button :href="route('purchases.create')" size="sm">Clear search</x-button>
                @else
                    <x-button :href="route('products.create')" size="sm">Add a product</x-button>
                @endif
            </x-slot>
        </x-empty-state>
    @else
        <div class="space-y-4">
            {{-- Filtering is a GET form so the search survives a validation round trip. --}}
            <form method="GET" action="{{ route('purchases.create') }}" class="card flex flex-wrap items-end gap-3 p-4">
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
                        href="{{ route('purchases.create') }}"
                        class="rounded px-2 py-2 text-sm font-medium text-slate-600 underline-offset-4 hover:text-slate-900 hover:underline"
                    >
                        Clear
                    </a>
                @endif
            </form>

            <form method="POST" action="{{ route('purchases.store') }}" class="space-y-4">
                @csrf

                <div class="card p-5" data-field>
                    <x-input-label for="supplier_id">Supplier</x-input-label>
                    <select
                        id="supplier_id"
                        name="supplier_id"
                        required
                        class="mt-1.5 block w-full rounded-lg border-slate-300 bg-white px-3 py-2.5 text-base text-slate-900 shadow-sm focus:border-brand-500 focus:ring-brand-500 split:text-sm aria-[invalid=true]:border-rose-400"
                        @if ($errors->has('supplier_id')) aria-invalid="true" aria-describedby="supplier-error" @endif
                    >
                        <option value="">Choose a supplier…</option>
                        @foreach ($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" @selected((string) old('supplier_id') === (string) $supplier->id)>
                                {{ $supplier->name }}
                            </option>
                        @endforeach
                    </select>
                    <x-input-error id="supplier-error" :messages="$errors->get('supplier_id')" />
                </div>

                @if ($hasItemsError)
                    {{-- One message for the form as a whole; line errors sit beside their inputs. --}}
                    <div
                        role="alert"
                        class="flex items-start gap-2 rounded-lg bg-rose-50 p-4 text-sm text-rose-700 ring-1 ring-inset ring-rose-200"
                    >
                        <x-icon name="alert" class="mt-0.5 h-4 w-4 shrink-0" />
                        <span>{{ $errors->first('items') }}</span>
                    </div>
                @endif

                <div class="card overflow-hidden">
                    <div class="border-b border-slate-200 p-5">
                        <h2 class="text-base font-semibold text-slate-900">What arrived</h2>
                        <p class="mt-1 text-sm text-slate-500">
                            Only rows with a quantity are included. Costs are in {{ $currency }}.
                        </p>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <caption class="sr-only">Products available to receive</caption>

                            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th scope="col" class="px-4 py-3 font-semibold">Product</th>
                                    <th scope="col" class="whitespace-nowrap px-4 py-3 text-right font-semibold">On hand</th>
                                    <th scope="col" class="w-36 px-4 py-3 text-right font-semibold">Unit cost</th>
                                    <th scope="col" class="w-32 px-4 py-3 text-right font-semibold">Quantity</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-100">
                                @foreach ($products as $product)
                                    @php
                                        $quantityId = 'quantity-'.$product->id;
                                        $costId = 'cost-'.$product->id;
                                        $quantityError = $errors->first('items.'.$product->id.'.quantity');
                                        $costError = $errors->first('items.'.$product->id.'.cost');
                                        $onHand = $product->onHand();
                                    @endphp

                                    <tr class="transition-colors duration-150 hover:bg-slate-50/70">
                                        <td class="min-w-44 px-4 py-3">
                                            <p class="font-medium text-slate-900">{{ $product->name }}</p>
                                            <p class="font-mono text-xs text-slate-500" translate="no">{{ $product->sku }}</p>
                                        </td>

                                        <td class="nums whitespace-nowrap px-4 py-3 text-right">
                                            <span class="font-medium text-slate-900">{{ number_format($onHand) }}</span>
                                            @if ($product->isLowStock())
                                                <span class="block text-xs font-medium text-rose-700">Low</span>
                                            @endif
                                        </td>

                                        <td class="px-4 py-3">
                                            <label for="{{ $costId }}" class="sr-only">Unit cost for {{ $product->name }}</label>
                                            <input
                                                id="{{ $costId }}"
                                                name="items[{{ $product->id }}][cost]"
                                                type="text"
                                                inputmode="decimal"
                                                value="{{ old('items.'.$product->id.'.cost', App\Support\Money::toDecimal($product->cost_minor)) }}"
                                                class="{{ $costClasses }}"
                                                placeholder="0.00"
                                                @if ($costError)
                                                    aria-invalid="true"
                                                    aria-describedby="{{ $costId }}-error"
                                                @endif
                                            >
                                            @if ($costError)
                                                <p id="{{ $costId }}-error" class="mt-1 text-xs text-rose-700">{{ $costError }}</p>
                                            @endif
                                        </td>

                                        <td class="px-4 py-3">
                                            <label for="{{ $quantityId }}" class="sr-only">Quantity received for {{ $product->name }}</label>
                                            <input
                                                id="{{ $quantityId }}"
                                                name="items[{{ $product->id }}][quantity]"
                                                type="number"
                                                inputmode="numeric"
                                                min="0"
                                                max="100000"
                                                step="1"
                                                value="{{ old('items.'.$product->id.'.quantity') }}"
                                                class="{{ $quantityClasses }}"
                                                placeholder="0"
                                                @if ($quantityError)
                                                    aria-invalid="true"
                                                    aria-describedby="{{ $quantityId }}-error"
                                                @endif
                                            >
                                            @if ($quantityError)
                                                <p id="{{ $quantityId }}-error" class="mt-1 text-xs text-rose-700">{{ $quantityError }}</p>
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
                                placeholder="e.g. Tuesday delivery, invoice 4821…"
                                maxlength="255"
                            />
                            <x-input-error :messages="$errors->get('note')" />
                        </div>

                        <div class="flex flex-col items-start justify-end gap-2">
                            <p class="text-xs text-slate-500">
                                The total and each product's cost are calculated when the purchase is recorded.
                            </p>
                            <x-button type="submit">Receive purchase</x-button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    @endif
</x-app-layout>
