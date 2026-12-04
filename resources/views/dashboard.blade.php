@php
    /*
     * The tenant for this request, resolved by SetCurrentBusiness middleware.
     * Null is a valid state: a freshly registered account owns no business yet.
     */
    $business = auth()->user()?->currentBusiness();

    /*
     * Counts are real queries through the tenant scope, so the dashboard cannot
     * claim products that belong to another business. Sales and stock stay at
     * zero until those features exist — honest zeros, not decoration.
     */
    $productCount = $business ? App\Models\Product::query()->count() : 0;
    $categoryCount = $business ? App\Models\Category::query()->count() : 0;
    $supplierCount = $business ? App\Models\Supplier::query()->count() : 0;
    $purchaseCount = $business ? App\Models\Purchase::query()->count() : 0;
    $currency = $business?->currency ?? 'PHP';

    /*
     * Low stock is derived from the ledger, never cached. Inactive products are
     * excluded: there is no point restocking something that is not for sale.
     */
    $lowStockCount = $business
        ? App\Models\Product::query()->where('is_active', true)->lowStock()->count()
        : 0;

    /*
     * Today's takings, in the business's timezone rather than the server's.
     * Voided sales are excluded from revenue; the rows themselves stay.
     */
    $timezone = $business?->timezone ?? config('app.timezone');
    $localNow = now($timezone);
    $dayStartUtc = $localNow->copy()->startOfDay()->utc();
    $dayEndUtc = $localNow->copy()->endOfDay()->utc();

    $todaySales = $business
        ? App\Models\Sale::query()
            ->whereNull('voided_at')
            ->whereBetween('sold_at', [$dayStartUtc, $dayEndUtc])
            ->get(['total_minor'])
        : collect();

    $revenueToday = (int) $todaySales->sum('total_minor');
    $salesTodayCount = $todaySales->count();
    $saleCount = $business ? App\Models\Sale::query()->count() : 0;

    // Five most recent products, for the panel beside the checklist.
    $recentProducts = $business
        ? App\Models\Product::query()->with(['category', 'business'])->latest()->take(5)->get()
        : collect();
@endphp

<x-app-layout>
    <x-slot name="title">Dashboard</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Dashboard</h1>
                <p class="mt-1 text-sm text-slate-500">
                    @if ($business)
                        A live overview of <span class="font-medium text-slate-700">{{ $business->name }}</span>.
                    @else
                        Create your business to start tracking stock and sales.
                    @endif
                </p>
            </div>
            {{-- Locale-aware date in the business's timezone; no hand-built strings. --}}
            <p class="text-sm text-slate-500">
                <time datetime="{{ $localNow->toDateString() }}">{{ $localNow->isoFormat('dddd, D MMMM Y') }}</time>
            </p>
        </div>
    </x-slot>

    <div class="space-y-6">
        @if ($business)
            {{--
                Key metrics. These read from the database once products and sales
                exist; until then they show honest zeros rather than fake numbers.
            --}}
            <section aria-labelledby="metrics-heading">
                <h2 id="metrics-heading" class="sr-only">Key metrics</h2>

                @php
                    $metrics = [
                        [
                            'label' => 'Revenue today',
                            'value' => App\Support\Money::format($revenueToday, $currency),
                            'hint' => $salesTodayCount === 0
                                ? 'No sales recorded yet'
                                : trans_choice(':count sale today|:count sales today', $salesTodayCount, ['count' => $salesTodayCount]),
                            'icon' => 'trend-up',
                        ],
                        [
                            'label' => 'Sales today',
                            'value' => (string) $salesTodayCount,
                            'hint' => $salesTodayCount === 0 ? 'Record one from the till' : 'Recorded at the till',
                            'icon' => 'sales',
                        ],
                        ['label' => 'Products', 'value' => (string) $productCount, 'hint' => $categoryCount === 1 ? 'Across 1 category' : "Across {$categoryCount} categories", 'icon' => 'products'],
                        [
                            'label' => 'Low stock',
                            'value' => (string) $lowStockCount,
                            'hint' => $lowStockCount === 0
                                ? 'All active products are above their reorder level'
                                : 'At or below the reorder level',
                            'icon' => 'alert',
                        ],
                    ];
                @endphp

                <dl class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    @foreach ($metrics as $metric)
                        <div class="card p-5">
                            {{-- dt carries the icon so the group stays a valid dt/dd pair. --}}
                            <dt class="flex items-start justify-between gap-3 text-sm font-medium text-slate-500">
                                <span>{{ $metric['label'] }}</span>
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500" aria-hidden="true">
                                    <x-icon :name="$metric['icon']" class="h-4 w-4" />
                                </span>
                            </dt>
                            {{-- nums: tabular figures so numbers align across cards. --}}
                            <dd class="nums mt-3 text-2xl font-semibold tracking-tight text-slate-900">{{ $metric['value'] }}</dd>
                            <dd class="mt-1 text-xs text-slate-500">{{ $metric['hint'] }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        @else
            {{--
                No business yet is a designed state, not an error. The action
                goes to the onboarding screen rather than explaining that the
                feature is "next" — this is the one place where the next step
                must be one click away.
            --}}
            <x-empty-state
                icon="store"
                title="No business yet"
                description="A business holds your products, suppliers and sales. Create one to get started."
            >
                <x-slot name="action">
                    <x-button :href="route('business.create')" size="sm">
                        <x-icon name="plus" class="h-4 w-4" />
                        Create business
                    </x-button>
                </x-slot>
            </x-empty-state>
        @endif

        <div class="grid gap-6 lg:grid-cols-5">
            {{-- Getting started --}}
            <section class="card p-6 lg:col-span-3" aria-labelledby="setup-heading">
                <h2 id="setup-heading" class="text-base font-semibold text-slate-900">Getting started</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Five steps to turn an empty workspace into a working inventory system.
                </p>

                <ol class="mt-5 space-y-4">
                    @foreach ([
                        ['title' => 'Create your business profile', 'body' => 'Set the business name, currency and timezone.', 'done' => $business !== null, 'next' => $business === null, 'href' => 'business.create'],
                        ['title' => 'Add products and categories', 'body' => 'Import your catalogue or add items one at a time.', 'done' => $productCount > 0, 'next' => $business !== null && $productCount === 0, 'href' => 'products.create'],
                        ['title' => 'Add your suppliers', 'body' => 'Keep the businesses you buy from in one directory.', 'done' => $supplierCount > 0, 'next' => $business !== null && $supplierCount === 0, 'href' => 'suppliers.create'],
                        ['title' => 'Receive your first purchase', 'body' => 'Stock and product costs update together.', 'done' => $purchaseCount > 0, 'next' => $business !== null && $supplierCount > 0 && $purchaseCount === 0, 'href' => 'purchases.create'],
                        ['title' => 'Record your first sale', 'body' => 'Stock levels update automatically on every sale.', 'done' => $saleCount > 0, 'next' => $business !== null && $productCount > 0 && $saleCount === 0, 'href' => 'sales.create'],
                    ] as $index => $step)
                        <li class="flex gap-3">
                            <span @class([
                                'nums flex h-7 w-7 shrink-0 items-center justify-center rounded-full border text-xs font-semibold',
                                'border-brand-200 bg-brand-50 text-brand-700' => $step['done'],
                                'border-slate-200 bg-slate-50 text-slate-600' => ! $step['done'],
                            ])>
                                @if ($step['done'])
                                    <x-icon name="check" class="h-3.5 w-3.5" />
                                @else
                                    {{ $index + 1 }}
                                @endif
                            </span>
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-slate-900">{{ $step['title'] }}</p>
                                <p class="mt-0.5 text-sm text-slate-500">{{ $step['body'] }}</p>
                            </div>
                            @if ($step['done'])
                                <x-badge variant="success" class="ms-auto self-start">Done</x-badge>
                            @elseif ($step['next'])
                                <a
                                    href="{{ route($step['href']) }}"
                                    class="ms-auto self-start rounded text-sm font-medium text-brand-700 underline-offset-4 hover:text-brand-800 hover:underline"
                                >
                                    Start
                                </a>
                            @else
                                <x-badge variant="neutral" class="ms-auto self-start">Soon</x-badge>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </section>

            {{-- The catalogue at a glance: real rows once products exist. --}}
            <section class="card p-5 lg:col-span-2" aria-labelledby="recent-heading">
                <div class="flex items-baseline justify-between gap-3">
                    <h2 id="recent-heading" class="text-base font-semibold text-slate-900">Recently added</h2>
                    @if ($productCount > 0)
                        <a
                            href="{{ route('products.index') }}"
                            class="rounded text-sm font-medium text-brand-700 underline-offset-4 hover:text-brand-800 hover:underline"
                        >
                            View all
                        </a>
                    @endif
                </div>

                @if ($recentProducts->isEmpty())
                    <p class="mt-2 text-sm text-slate-500">
                        Add your first product to start tracking stock and sales.
                    </p>
                    <x-button :href="route('products.create')" size="sm" class="mt-4">
                        <x-icon name="plus" class="h-4 w-4" />
                        Add a product
                    </x-button>
                @else
                    <ul class="mt-3 divide-y divide-slate-100">
                        @foreach ($recentProducts as $product)
                            <li class="flex items-center justify-between gap-3 py-2.5">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-slate-900">{{ $product->name }}</p>
                                    <p class="truncate text-xs text-slate-500">
                                        {{ $product->category?->name ?? 'Uncategorised' }}
                                    </p>
                                </div>
                                <span class="nums shrink-0 text-sm text-slate-600">
                                    {{ $product->priceLabel() }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
