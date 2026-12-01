@php
    /*
     * The tenant for this request, resolved by SetCurrentBusiness middleware.
     * Null is a valid state: a freshly registered account owns no business yet.
     */
    $business = auth()->user()?->currentBusiness();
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
            {{-- Locale-aware date; no hand-built "Nov 30" strings. --}}
            <p class="text-sm text-slate-500">
                <time datetime="{{ now()->toDateString() }}">{{ now()->isoFormat('dddd, D MMMM Y') }}</time>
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
                        ['label' => 'Revenue today', 'value' => '₱0.00', 'hint' => 'No sales recorded yet', 'icon' => 'trend-up'],
                        ['label' => 'Sales today', 'value' => '0', 'hint' => 'Waiting for your first sale', 'icon' => 'sales'],
                        ['label' => 'Products', 'value' => '0', 'hint' => 'Add your catalogue next', 'icon' => 'products'],
                        ['label' => 'Low stock', 'value' => '0', 'hint' => 'Nothing below reorder level', 'icon' => 'alert'],
                    ];
                @endphp

                <dl class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    @foreach ($metrics as $metric)
                        <div class="card p-5">
                            <div class="flex items-start justify-between gap-3">
                                <dt class="text-sm font-medium text-slate-500">{{ $metric['label'] }}</dt>
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500" aria-hidden="true">
                                    <x-icon :name="$metric['icon']" class="h-4 w-4" />
                                </span>
                            </div>
                            {{-- nums: tabular figures so numbers align across cards. --}}
                            <dd class="nums mt-3 text-2xl font-semibold tracking-tight text-slate-900">{{ $metric['value'] }}</dd>
                            <p class="mt-1 text-xs text-slate-500">{{ $metric['hint'] }}</p>
                        </div>
                    @endforeach
                </dl>
            </section>
        @else
            {{--
                No business yet is a designed state, not an error. Creating a
                business is the next feature, so the badge says so honestly.
            --}}
            <x-empty-state
                icon="store"
                title="No business yet"
                description="A business holds your products, suppliers and sales. Create one to get started."
            >
                <x-slot name="action">
                    <x-badge variant="info">Business setup is next</x-badge>
                </x-slot>
            </x-empty-state>
        @endif

        <div class="grid gap-6 lg:grid-cols-5">
            {{-- Getting started --}}
            <section class="card p-6 lg:col-span-3" aria-labelledby="setup-heading">
                <h2 id="setup-heading" class="text-base font-semibold text-slate-900">Getting started</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Three steps to turn an empty workspace into a working inventory system.
                </p>

                <ol class="mt-5 space-y-4">
                    @foreach ([
                        ['title' => 'Create your business profile', 'body' => 'Set the business name, currency and timezone.', 'done' => $business !== null],
                        ['title' => 'Add products and categories', 'body' => 'Import your catalogue or add items one at a time.', 'done' => false],
                        ['title' => 'Record your first sale', 'body' => 'Stock levels update automatically on every sale.', 'done' => false],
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
                            @else
                                <x-badge variant="neutral" class="ms-auto self-start">Soon</x-badge>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </section>

            {{-- Empty-state preview of the first real screen --}}
            <section class="lg:col-span-2" aria-labelledby="inventory-heading">
                <h2 id="inventory-heading" class="sr-only">Inventory</h2>

                <x-empty-state
                    icon="products"
                    title="No products yet"
                    description="Your catalogue will appear here once you add your first product."
                >
                    <x-slot name="action">
                        <x-badge variant="info">Product management is next</x-badge>
                    </x-slot>
                </x-empty-state>
            </section>
        </div>
    </div>
</x-app-layout>
