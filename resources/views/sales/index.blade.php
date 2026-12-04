<x-app-layout>
    <x-slot name="title">Sales</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Sales</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Every recorded sale, newest first. Voided sales stay visible for the audit trail.
                </p>
            </div>

            @can('create', App\Models\Sale::class)
                <x-button :href="route('sales.create')">
                    <x-icon name="plus" class="h-4 w-4" />
                    Record sale
                </x-button>
            @endcan
        </div>
    </x-slot>

    @if ($sales->isEmpty())
        <x-empty-state
            icon="sales"
            title="{{ match ($statusFilter) {
                'voided' => 'No voided sales',
                'recorded' => 'No recorded sales',
                default => 'No sales yet',
            } }}"
            description="{{ $statusFilter !== ''
                ? 'Try a different status, or clear the filter to see every sale.'
                : 'Record your first sale and stock will be deducted automatically.' }}"
        >
            <x-slot name="action">
                @if ($statusFilter !== '')
                    <x-button :href="route('sales.index')" size="sm">Clear filter</x-button>
                @else
                    <x-button :href="route('sales.create')" size="sm">Record a sale</x-button>
                @endif
            </x-slot>
        </x-empty-state>
    @else
        <div class="space-y-4">
            {{-- Filters live in the URL so the view can be linked and refreshed. --}}
            <form method="GET" action="{{ route('sales.index') }}" class="card flex flex-wrap items-end gap-3 p-4">
                <div class="min-w-[12rem]">
                    <x-input-label for="status">Status</x-input-label>
                    <select
                        id="status"
                        name="status"
                        class="mt-1.5 block w-full rounded-lg border-slate-300 bg-white px-3 py-2.5 text-base text-slate-900 shadow-sm focus:border-brand-500 focus:ring-brand-500 split:text-sm"
                    >
                        <option value="">All sales</option>
                        <option value="recorded" @selected($statusFilter === 'recorded')>Recorded</option>
                        <option value="voided" @selected($statusFilter === 'voided')>Voided</option>
                    </select>
                </div>

                <x-button type="submit" variant="secondary">Filter</x-button>

                @if ($statusFilter !== '')
                    <a
                        href="{{ route('sales.index') }}"
                        class="rounded px-2 py-2 text-sm font-medium text-slate-600 underline-offset-4 hover:text-slate-900 hover:underline"
                    >
                        Clear
                    </a>
                @endif
            </form>

            <div class="card overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <caption class="sr-only">Recorded sales, newest first</caption>

                        <thead class="bg-slate-50 text-left text-xs uppercase tracking-wider text-slate-500">
                            <tr>
                                <th scope="col" class="whitespace-nowrap px-4 py-3 font-semibold">When</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Reference</th>
                                <th scope="col" class="hidden whitespace-nowrap px-4 py-3 text-right font-semibold split:table-cell">Items</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold">Total</th>
                                <th scope="col" class="hidden whitespace-nowrap px-4 py-3 font-semibold split:table-cell">Recorded by</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3 font-semibold">Status</th>
                                <th scope="col" class="px-4 py-3">
                                    <span class="sr-only">Actions</span>
                                </th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">
                            @foreach ($sales as $sale)
                                <tr class="transition-colors duration-150 hover:bg-slate-50/70">
                                    <td class="whitespace-nowrap px-4 py-3 text-slate-600">
                                        <time datetime="{{ $sale->sold_at->toIso8601String() }}">
                                            {{ $sale->soldAtLocal()->isoFormat('D MMM Y') }}
                                            <span class="block text-xs text-slate-500">{{ $sale->soldAtLocal()->format('H:i') }}</span>
                                        </time>
                                    </td>

                                    <td class="px-4 py-3">
                                        <a
                                            href="{{ route('sales.show', $sale) }}"
                                            class="font-mono text-sm font-medium text-slate-900 underline-offset-4 hover:text-brand-700 hover:underline"
                                            translate="no"
                                        >
                                            {{ $sale->reference() }}
                                        </a>
                                    </td>

                                    <td class="nums hidden whitespace-nowrap px-4 py-3 text-right text-slate-600 split:table-cell">
                                        {{ trans_choice(':count line|:count lines', $sale->items_count, ['count' => $sale->items_count]) }}
                                    </td>

                                    <td @class([
                                        'nums whitespace-nowrap px-4 py-3 text-right font-medium',
                                        'text-slate-500 line-through' => $sale->isVoided(),
                                        'text-slate-900' => ! $sale->isVoided(),
                                    ])>
                                        {{ $sale->totalLabel() }}
                                    </td>

                                    <td class="hidden whitespace-nowrap px-4 py-3 text-slate-500 split:table-cell">
                                        {{ $sale->user?->name ?? 'System' }}
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3">
                                        @if ($sale->isVoided())
                                            <x-badge variant="danger">Voided</x-badge>
                                        @else
                                            <x-badge variant="success">Recorded</x-badge>
                                        @endif
                                    </td>

                                    <td class="px-4 py-3 text-right">
                                        <a
                                            href="{{ route('sales.show', $sale) }}"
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
                {{ $sales->links() }}
            </div>
        </div>
    @endif
</x-app-layout>
