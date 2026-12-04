<x-app-layout>
    <x-slot name="title">Sale {{ $sale->reference() }}</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="font-mono text-2xl font-semibold tracking-tight text-slate-900" translate="no">
                        {{ $sale->reference() }}
                    </h1>

                    @if ($sale->isVoided())
                        <x-badge variant="danger">Voided</x-badge>
                    @else
                        <x-badge variant="success">Recorded</x-badge>
                    @endif
                </div>

                <p class="mt-1 text-sm text-slate-500">
                    <time datetime="{{ $sale->sold_at->toIso8601String() }}">
                        {{ $sale->soldAtLocal()->isoFormat('dddd, D MMMM Y, HH:mm') }}
                    </time>
                    · Recorded by {{ $sale->user?->name ?? 'System' }}
                </p>
            </div>

            <x-button :href="route('sales.index')" variant="ghost" size="sm">Back to sales</x-button>
        </div>
    </x-slot>

    <div class="mx-auto max-w-3xl space-y-6">
        @if ($sale->isVoided())
            <div class="flex items-start gap-2 rounded-lg bg-rose-50 p-4 text-sm text-rose-700 ring-1 ring-inset ring-rose-200">
                <x-icon name="alert" class="mt-0.5 h-4 w-4 shrink-0" />
                <p>
                    This sale was voided on
                    <time datetime="{{ $sale->voided_at->toIso8601String() }}">{{ $sale->voidedAtLocal()->isoFormat('D MMM Y, HH:mm') }}</time>.
                    Its stock has been returned to the ledger, and the original sale is kept for the record.
                </p>
            </div>
        @endif

        <section class="card overflow-hidden" aria-labelledby="items-heading">
            <div class="border-b border-slate-200 p-5">
                <h2 id="items-heading" class="text-base font-semibold text-slate-900">Items</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $sale->business->name }}</p>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <caption class="sr-only">Items sold in sale {{ $sale->reference() }}</caption>

                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wider text-slate-500">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-semibold">Product</th>
                            <th scope="col" class="px-4 py-3 text-right font-semibold">Qty</th>
                            <th scope="col" class="px-4 py-3 text-right font-semibold">Unit price</th>
                            <th scope="col" class="px-5 py-3 text-right font-semibold">Line total</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">
                        @foreach ($sale->items as $item)
                            <tr>
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-900">{{ $item->product_name }}</p>
                                    <p class="font-mono text-xs text-slate-500" translate="no">{{ $item->sku }}</p>
                                </td>
                                <td class="nums whitespace-nowrap px-4 py-3 text-right text-slate-700">
                                    {{ number_format($item->quantity) }}
                                </td>
                                <td class="nums whitespace-nowrap px-4 py-3 text-right text-slate-600">
                                    {{ App\Support\Money::format($item->unit_price_minor, $sale->business->currency) }}
                                </td>
                                <td class="nums whitespace-nowrap px-5 py-3 text-right font-medium text-slate-900">
                                    {{ App\Support\Money::format($item->line_total_minor, $sale->business->currency) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <dl class="border-t border-slate-200 p-5">
                <div class="flex items-center justify-between gap-4 text-sm">
                    <dt class="text-slate-600">Subtotal</dt>
                    <dd class="nums text-slate-900">{{ $sale->subtotalLabel() }}</dd>
                </div>

                @if ($sale->discount_minor > 0)
                    <div class="mt-2 flex items-center justify-between gap-4 text-sm">
                        <dt class="text-slate-600">Discount</dt>
                        <dd class="nums text-slate-900">−{{ $sale->discountLabel() }}</dd>
                    </div>
                @endif

                <div class="mt-3 flex items-center justify-between gap-4 border-t border-slate-200 pt-3">
                    <dt class="text-base font-semibold text-slate-900">Total</dt>
                    <dd @class([
                        'nums text-lg font-semibold',
                        'text-slate-500 line-through' => $sale->isVoided(),
                        'text-slate-900' => ! $sale->isVoided(),
                    ])>
                        {{ $sale->totalLabel() }}
                    </dd>
                </div>
            </dl>

            @if ($sale->note)
                <div class="border-t border-slate-200 p-5">
                    <h2 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Note</h2>
                    <p class="mt-1 text-sm text-slate-700">{{ $sale->note }}</p>
                </div>
            @endif
        </section>

        @can('void', $sale)
            @unless ($sale->isVoided())
                <section class="card p-5" aria-labelledby="void-heading">
                    <h2 id="void-heading" class="text-sm font-semibold text-slate-900">Void this sale</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Voiding returns every item to stock and marks the sale as voided. The original
                        stays visible; nothing is deleted.
                    </p>

                    <form
                        method="POST"
                        action="{{ route('sales.void', $sale) }}"
                        class="mt-4"
                        data-confirm="Void {{ $sale->reference() }}? Stock will be restored and the sale marked as voided."
                    >
                        @csrf
                        <x-button type="submit" variant="danger" size="sm">Void sale</x-button>
                    </form>
                </section>
            @endunless
        @endcan
    </div>
</x-app-layout>
