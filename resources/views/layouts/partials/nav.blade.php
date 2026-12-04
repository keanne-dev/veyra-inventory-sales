@php
    /**
     * Navigation is data-driven so the desktop sidebar and the mobile panel
     * can never drift apart. Items without a value in `route` are upcoming
     * modules: they render as non-interactive text (never a dead <a href="#">).
     */
    $groups = [
        [
            'title' => null,
            'items' => [
                ['label' => 'Dashboard', 'icon' => 'dashboard', 'route' => 'dashboard'],
            ],
        ],
        [
            'title' => 'Inventory',
            'items' => [
                ['label' => 'Products', 'icon' => 'products', 'route' => 'products.index'],
                ['label' => 'Categories', 'icon' => 'categories', 'route' => 'categories.index'],
                ['label' => 'Stock movements', 'icon' => 'stock', 'route' => 'stock.index'],
            ],
        ],
        [
            'title' => 'Commerce',
            'items' => [
                ['label' => 'Purchases', 'icon' => 'receiving', 'route' => 'purchases.index'],
                ['label' => 'Sales', 'icon' => 'sales', 'route' => 'sales.index'],
                ['label' => 'Suppliers', 'icon' => 'suppliers', 'route' => 'suppliers.index'],
            ],
        ],
        [
            'title' => 'Insights',
            'items' => [
                ['label' => 'Reports', 'icon' => 'reports', 'route' => null],
            ],
        ],
    ];
@endphp

<nav aria-label="Main" class="flex-1 overflow-y-auto px-3 py-4">
    @foreach ($groups as $group)
        <div @if (! $loop->first) class="mt-6" @endif>
            @if ($group['title'])
                {{-- Section label: plain text, not a heading, to keep the page's h1-hierarchy clean. --}}
                <p class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                    {{ $group['title'] }}
                </p>
            @endif

            <ul class="space-y-1">
                @foreach ($group['items'] as $item)
                    <li>
                        @if ($item['route'] && Route::has($item['route']))
                            <a
                                href="{{ route($item['route']) }}"
                                class="sidebar-link"
                                {{-- Match the whole module, so create/edit screens keep their nav item lit. --}}
                                @if (request()->routeIs($item['route'], explode('.', $item['route'])[0].'.*')) aria-current="page" @endif
                            >
                                <x-icon :name="$item['icon']" class="h-5 w-5 shrink-0" />
                                <span class="truncate">{{ $item['label'] }}</span>
                            </a>
                        @else
                            {{-- Not yet built: rendered as text, not a link, so nothing looks clickable that isn't. --}}
                            <span class="sidebar-link" aria-disabled="true">
                                <x-icon :name="$item['icon']" class="h-5 w-5 shrink-0" />
                                <span class="min-w-0 flex-1 truncate">{{ $item['label'] }}</span>
                                <span class="rounded-full bg-white/10 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-slate-300">
                                    Soon
                                </span>
                            </span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endforeach
</nav>
