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

    <div class="mx-auto max-w-3xl space-y-6">
        {{-- Stock first: it is the number a shopkeeper opens this screen to check. --}}
        <section class="card p-6" aria-labelledby="stock-heading">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h2 id="stock-heading" class="text-base font-semibold text-slate-900">Stock</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        On hand is calculated from the ledger — it is never typed in directly.
                    </p>
                </div>

                <a
                    href="{{ route('stock.index') }}"
                    class="rounded text-sm font-medium text-brand-700 underline-offset-4 hover:text-brand-800 hover:underline"
                >
                    Full history
                </a>
            </div>

            <div class="mt-4 grid gap-4 sm:grid-cols-3">
                <div class="rounded-lg bg-slate-50 p-4 ring-1 ring-inset ring-slate-200">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">On hand</p>
                    <p class="nums mt-1 text-2xl font-semibold tracking-tight text-slate-900">
                        {{ number_format($onHand) }}
                        <span class="text-sm font-normal text-slate-500">{{ $onHand === 1 ? 'unit' : 'units' }}</span>
                    </p>
                    @if ($product->isLowStock())
                        <p class="mt-1 text-xs font-medium text-rose-700">
                            At or below the reorder level of {{ number_format($product->reorder_level) }}.
                        </p>
                    @endif
                </div>

                <div class="rounded-lg bg-slate-50 p-4 ring-1 ring-inset ring-slate-200">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Reorder level</p>
                    <p class="nums mt-1 text-2xl font-semibold tracking-tight text-slate-900">
                        {{ number_format($product->reorder_level) }}
                    </p>
                    <p class="mt-1 text-xs text-slate-500">Set on the product form below.</p>
                </div>

                <div class="rounded-lg bg-slate-50 p-4 ring-1 ring-inset ring-slate-200">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Stock value</p>
                    {{-- Cost, not price: this is what the shelf is worth to the business. --}}
                    <p class="nums mt-1 text-2xl font-semibold tracking-tight text-slate-900">
                        {{ App\Support\Money::format(max(0, $onHand) * $product->cost_minor, $product->business->currency) }}
                    </p>
                    <p class="mt-1 text-xs text-slate-500">On-hand quantity × cost.</p>
                </div>
            </div>

            <form
                method="POST"
                action="{{ route('stock.store', $product) }}"
                class="mt-6 border-t border-slate-200 pt-5"
            >
                @csrf

                <h3 class="text-sm font-semibold text-slate-900">Record a movement</h3>
                <p class="mt-1 text-xs text-slate-500">
                    Received stock increases the count; removing stock covers damage, loss or a recount.
                </p>

                <div class="mt-4 grid gap-4 sm:grid-cols-3">
                    <div data-field>
                        <x-input-label for="action">Action</x-input-label>
                        <select
                            id="action"
                            name="action"
                            class="mt-1.5 block w-full rounded-lg border-slate-300 bg-white px-3 py-2.5 text-base text-slate-900 shadow-sm focus:border-brand-500 focus:ring-brand-500 split:text-sm"
                            @if ($errors->has('action')) aria-invalid="true" @endif
                        >
                            <option value="receive" @selected(old('action', 'receive') === 'receive')>Receive stock</option>
                            <option value="remove" @selected(old('action') === 'remove')>Remove stock</option>
                        </select>
                        <x-input-error :messages="$errors->get('action')" />
                    </div>

                    <div data-field>
                        <x-input-label for="quantity">Quantity</x-input-label>
                        <x-text-input
                            id="quantity"
                            name="quantity"
                            type="number"
                            inputmode="numeric"
                            min="1"
                            step="1"
                            class="mt-1.5"
                            :value="old('quantity')"
                            required
                            :aria-invalid="$errors->has('quantity') ? 'true' : 'false'"
                            :aria-describedby="$errors->has('quantity') ? 'quantity-error' : null"
                        />
                        <x-input-error id="quantity-error" :messages="$errors->get('quantity')" />
                    </div>

                    <div data-field>
                        <x-input-label for="note">Note <span class="font-normal text-slate-500">(optional)</span></x-input-label>
                        <x-text-input
                            id="note"
                            name="note"
                            type="text"
                            class="mt-1.5"
                            :value="old('note')"
                            placeholder="e.g. Delivery from supplier…"
                            maxlength="255"
                        />
                        <x-input-error :messages="$errors->get('note')" />
                    </div>
                </div>

                <div class="mt-4">
                    <x-button type="submit" size="sm">Record movement</x-button>
                </div>
            </form>

            @if ($recentMovements->isNotEmpty())
                <div class="mt-6 border-t border-slate-200 pt-5">
                    <h3 class="text-sm font-semibold text-slate-900">Recent movements</h3>

                    <ul role="list" class="mt-3 divide-y divide-slate-100">
                        @foreach ($recentMovements as $movement)
                            <li class="flex items-start justify-between gap-4 py-3 text-sm">
                                <div class="min-w-0">
                                    <p class="text-slate-700">
                                        {{ $movement->type->label() }}
                                        @if ($movement->note)
                                            <span class="text-slate-500">· {{ $movement->note }}</span>
                                        @endif
                                    </p>
                                    <p class="mt-0.5 text-xs text-slate-500">
                                        <time datetime="{{ $movement->created_at->toIso8601String() }}">
                                            {{ $movement->created_at->timezone($product->business->timezone)->isoFormat('D MMM Y, HH:mm') }}
                                        </time>
                                        · {{ $movement->user?->name ?? 'System' }}
                                    </p>
                                </div>

                                <span @class([
                                    'nums shrink-0 font-medium',
                                    'text-brand-700' => $movement->quantity > 0,
                                    'text-rose-600' => $movement->quantity < 0,
                                ])>
                                    {{ $movement->signedQuantity() }}
                                    <span class="sr-only">{{ $movement->quantity > 0 ? 'units added' : 'units removed' }}</span>
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </section>

        <section class="card p-6" aria-labelledby="details-heading">
            <h2 id="details-heading" class="text-base font-semibold text-slate-900">Product details</h2>

            <div class="mt-4">
                @include('products.partials.form', [
                    'action' => route('products.update', $product),
                    'method' => 'PATCH',
                    'submitLabel' => 'Save changes',
                ])
            </div>
        </section>
    </div>
</x-app-layout>
