<x-app-layout>
    <x-slot name="title">Purchases</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Purchases</h1>
                <p class="mt-1 text-sm text-slate-500">
                    {{ trans_choice(':count purchase|:count purchases', $total, ['count' => $total]) }} received, newest first.
                    Voided purchases stay visible for the audit trail.
                </p>
            </div>

            @can('create', App\Models\Purchase::class)
                <x-button :href="route('purchases.create')">
                    <x-icon name="plus" class="h-4 w-4" />
                    Receive purchase
                </x-button>
            @endcan
        </div>
    </x-slot>

    @php
        $filtered = $filters['status'] !== '' || $filters['supplier'] > 0;
    @endphp

    @if ($purchases->isEmpty())
        <x-empty-state
            icon="receiving"
            :title="$filtered ? 'No purchases match those filters' : 'No purchases yet'"
            :description="$filtered
                ? 'Try a different supplier or status, or clear the filters to see every purchase.'
                : 'Receive stock from a supplier and the ledger, product costs and totals update together.'"
        >
            <x-slot name="action">
                @if ($filtered)
                    <x-button :href="route('purchases.index')" size="sm">Clear filters</x-button>
                @else
                    <x-button :href="route('purchases.create')" size="sm">Receive your first purchase</x-button>
                @endif
            </x-slot>
        </x-empty-state>
    @else
        <div class="space-y-4">
            {{-- Filters live in the URL so a filtered list can be linked and refreshed. --}}
            <form method="GET" action="{{ route('purchases.index') }}" class="card flex flex-wrap items-end gap-3 p-4">
                <div class="min-w-[12rem]">
                    <x-input-label for="status">Status</x-input-label>
                    <select
                        id="status"
                        name="status"
                        class="mt-1.5 block w-full rounded-lg border-slate-300 bg-white px-3 py-2.5 text-base text-slate-900 shadow-sm focus:border-brand-500 focus:ring-brand-500 split:text-sm"
                    >
                        <option value="">All purchases</option>
                        <option value="recorded" @selected($filters['status'] === 'recorded')>Recorded</option>
                        <option value="voided" @selected($filters['status'] === 'voided')>Voided</option>
                    </select>
                </div>

                <div class="min-w-[14rem]">
                    <x-input-label for="supplier">Supplier</x-input-label>
                    <select
                        id="supplier"
                        name="supplier"
                        class="mt-1.5 block w-full rounded-lg border-slate-300 bg-white px-3 py-2.5 text-base text-slate-900 shadow-sm focus:border-brand-500 focus:ring-brand-500 split:text-sm"
                    >
                        <option value="">All suppliers</option>
                        @foreach ($suppliers as $supplierOption)
                            <option value="{{ $supplierOption->id }}" @selected($filters['supplier'] === $supplierOption->id)>
                                {{ $supplierOption->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <x-button type="submit" variant="secondary">Filter</x-button>

                @if ($filtered)
                    <a
                        href="{{ route('purchases.index') }}"
                        class="rounded px-2 py-2 text-sm font-medium text-slate-600 underline-offset-4 hover:text-slate-900 hover:underline"
                    >
                        Clear
                    </a>
                @endif
            </form>

            <div class="card overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <caption class="sr-only">Purchases received, newest first</caption>

                        <thead class="bg-slate-50 text-left text-xs uppercase tracking-wider text-slate-500">
                            <tr>
                                <th scope="col" class="whitespace-nowrap px-4 py-3 font-semibold">When</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Reference</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Supplier</th>
                                <th scope="col" class="hidden whitespace-nowrap px-4 py-3 text-right font-semibold split:table-cell">Items</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold">Total</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3 font-semibold">Status</th>
                                <th scope="col" class="px-4 py-3">
                                    <span class="sr-only">Actions</span>
                                </th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">
                            @foreach ($purchases as $purchase)
                                <tr class="transition-colors duration-150 hover:bg-slate-50/70">
                                    <td class="whitespace-nowrap px-4 py-3 text-slate-600">
                                        <time datetime="{{ $purchase->received_at->toIso8601String() }}">
                                            {{ $purchase->receivedAtLocal()->isoFormat('D MMM Y') }}
                                            <span class="block text-xs text-slate-500">{{ $purchase->receivedAtLocal()->format('H:i') }}</span>
                                        </time>
                                    </td>

                                    <td class="px-4 py-3">
                                        <a
                                            href="{{ route('purchases.show', $purchase) }}"
                                            class="font-mono text-sm font-medium text-slate-900 underline-offset-4 hover:text-brand-700 hover:underline"
                                            translate="no"
                                        >
                                            {{ $purchase->reference() }}
                                        </a>
                                    </td>

                                    <td class="px-4 py-3">
                                        <p class="font-medium text-slate-900">{{ $purchase->supplier?->name ?? $purchase->supplier_name }}</p>
                                        @if ($purchase->user)
                                            <p class="mt-0.5 text-xs text-slate-500">Received by {{ $purchase->user->name }}</p>
                                        @endif
                                    </td>

                                    <td class="nums hidden whitespace-nowrap px-4 py-3 text-right text-slate-600 split:table-cell">
                                        {{ trans_choice(':count line|:count lines', $purchase->items_count, ['count' => $purchase->items_count]) }}
                                    </td>

                                    <td @class([
                                        'nums whitespace-nowrap px-4 py-3 text-right font-medium',
                                        'text-slate-500 line-through' => $purchase->isVoided(),
                                        'text-slate-900' => ! $purchase->isVoided(),
                                    ])>
                                        {{ $purchase->totalLabel() }}
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3">
                                        @if ($purchase->isVoided())
                                            <x-badge variant="danger">Voided</x-badge>
                                        @else
                                            <x-badge variant="success">Recorded</x-badge>
                                        @endif
                                    </td>

                                    <td class="px-4 py-3 text-right">
                                        <a
                                            href="{{ route('purchases.show', $purchase) }}"
                                            class="inline-flex h-9 items-center rounded-lg px-3 text-sm font-medium text-brand-700 transition-colors duration-150 hover:bg-brand-50"
                                        >
                                            View
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="pt-1">
                {{ $purchases->links() }}
            </div>
        </div>
    @endif
</x-app-layout>
