<x-app-layout>
    <x-slot name="title">Purchase {{ $purchase->reference() }}</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="font-mono text-2xl font-semibold tracking-tight text-slate-900" translate="no">
                        {{ $purchase->reference() }}
                    </h1>

                    @if ($purchase->isVoided())
                        <x-badge variant="danger">Voided</x-badge>
                    @else
                        <x-badge variant="success">Recorded</x-badge>
                    @endif
                </div>

                <p class="mt-1 text-sm text-slate-500">
                    <time datetime="{{ $purchase->received_at->toIso8601String() }}">
                        {{ $purchase->receivedAtLocal()->isoFormat('dddd, D MMMM Y, HH:mm') }}
                    </time>
                    · Received by {{ $purchase->user?->name ?? 'System' }}
                </p>
            </div>

            <x-button :href="route('purchases.index')" variant="ghost" size="sm">Back to purchases</x-button>
        </div>
    </x-slot>

    <div class="mx-auto max-w-4xl space-y-6">
        @if ($purchase->isVoided())
            <div class="flex items-start gap-2 rounded-lg bg-rose-50 p-4 text-sm text-rose-700 ring-1 ring-inset ring-rose-200">
                <x-icon name="alert" class="mt-0.5 h-4 w-4 shrink-0" />
                <p>
                    This purchase was voided on
                    <time datetime="{{ $purchase->voided_at->toIso8601String() }}">{{ $purchase->voidedAtLocal()->isoFormat('D MMM Y, HH:mm') }}</time>.
                    Its stock has been removed from the ledger, and the original receipt is kept for the record.
                </p>
            </div>
        @endif

        @if ($errors->has('purchase'))
            <div role="alert" class="flex items-start gap-2 rounded-lg bg-rose-50 p-4 text-sm text-rose-700 ring-1 ring-inset ring-rose-200">
                <x-icon name="alert" class="mt-0.5 h-4 w-4 shrink-0" />
                <p>{{ $errors->first('purchase') }}</p>
            </div>
        @endif

        <div class="grid gap-6 lg:grid-cols-3">
            <section class="card p-5 lg:col-span-1" aria-labelledby="supplier-heading">
                <h2 id="supplier-heading" class="text-xs font-semibold uppercase tracking-wide text-slate-500">Supplier</h2>

                <p class="mt-2 text-base font-semibold text-slate-900">
                    {{ $purchase->supplier?->name ?? $purchase->supplier_name }}
                </p>

                @if ($purchase->supplier)
                    @if ($purchase->supplier->contactSummary())
                        <p class="mt-1 break-words text-sm text-slate-600">{{ $purchase->supplier->contactSummary() }}</p>
                    @endif

                    @if ($purchase->supplier->address)
                        <p class="mt-1 break-words text-sm text-slate-500">{{ $purchase->supplier->address }}</p>
                    @endif

                    @if ($purchase->supplier->trashed())
                        <p class="mt-3 text-sm text-slate-500">
                            This supplier has been removed from the directory. The details above are kept from the purchase.
                        </p>
                    @else
                        @can('update', $purchase->supplier)
                            <a
                                href="{{ route('suppliers.edit', $purchase->supplier) }}"
                                class="mt-3 inline-flex h-9 items-center rounded-lg px-3 text-sm font-medium text-brand-700 transition-colors duration-150 hover:bg-brand-50"
                            >
                                View supplier
                            </a>
                        @endcan
                    @endif
                @else
                    <p class="mt-1 text-sm text-slate-500">
                        This supplier is no longer in the directory. The name above is kept from the purchase.
                    </p>
                @endif
            </section>

            <section class="card overflow-hidden lg:col-span-2" aria-labelledby="items-heading">
                <div class="border-b border-slate-200 p-5">
                    <h2 id="items-heading" class="text-base font-semibold text-slate-900">Received items</h2>
                    <p class="mt-1 text-sm text-slate-500">{{ $purchase->business->name }}</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <caption class="sr-only">Items received in purchase {{ $purchase->reference() }}</caption>

                        <thead class="bg-slate-50 text-left text-xs uppercase tracking-wider text-slate-500">
                            <tr>
                                <th scope="col" class="px-5 py-3 font-semibold">Product</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold">Qty</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold">Unit cost</th>
                                <th scope="col" class="px-5 py-3 text-right font-semibold">Line total</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">
                            @foreach ($purchase->items as $item)
                                <tr>
                                    <td class="px-5 py-3">
                                        <p class="font-medium text-slate-900">{{ $item->product_name }}</p>
                                        <p class="font-mono text-xs text-slate-500" translate="no">{{ $item->sku }}</p>
                                    </td>
                                    <td class="nums whitespace-nowrap px-4 py-3 text-right text-slate-700">
                                        {{ number_format($item->quantity) }}
                                    </td>
                                    <td class="nums whitespace-nowrap px-4 py-3 text-right text-slate-600">
                                        {{ App\Support\Money::format($item->unit_cost_minor, $purchase->business->currency) }}
                                    </td>
                                    <td class="nums whitespace-nowrap px-5 py-3 text-right font-medium text-slate-900">
                                        {{ App\Support\Money::format($item->line_total_minor, $purchase->business->currency) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <dl class="border-t border-slate-200 p-5">
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-base font-semibold text-slate-900">Total</dt>
                        <dd @class([
                            'nums text-lg font-semibold',
                            'text-slate-500 line-through' => $purchase->isVoided(),
                            'text-slate-900' => ! $purchase->isVoided(),
                        ])>
                            {{ $purchase->totalLabel() }}
                        </dd>
                    </div>
                </dl>

                @if ($purchase->note)
                    <div class="border-t border-slate-200 p-5">
                        <h2 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Note</h2>
                        <p class="mt-1 text-sm text-slate-700">{{ $purchase->note }}</p>
                    </div>
                @endif
            </section>
        </div>

        @can('void', $purchase)
            @unless ($purchase->isVoided())
                <section class="card p-5" aria-labelledby="void-heading">
                    <h2 id="void-heading" class="text-sm font-semibold text-slate-900">Void this purchase</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Voiding removes the received stock with reversing ledger entries and marks the purchase
                        as voided. It is only possible while those units are still on hand; anything already sold
                        keeps the purchase recorded.
                    </p>

                    <form
                        method="POST"
                        action="{{ route('purchases.void', $purchase) }}"
                        class="mt-4"
                        data-confirm="Void {{ $purchase->reference() }}? Its stock will be removed from the ledger."
                    >
                        @csrf
                        <x-button type="submit" variant="danger" size="sm">Void purchase</x-button>
                    </form>
                </section>
            @endunless
        @endcan
    </div>
</x-app-layout>
