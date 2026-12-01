@if ($paginator->hasPages())
    {{--
        Custom pagination drawn from the same tokens as the rest of the app.

        The framework default ships `dark:` classes, which Tailwind applies
        automatically when the operating system is dark — producing black
        buttons in an otherwise light product. This view never uses them; the
        app is light-first by design (see tailwind.config.js).
    --}}
    <nav role="navigation" aria-label="Pagination" class="flex flex-wrap items-center justify-between gap-4">
        <p class="text-sm text-slate-500" aria-live="polite">
            Showing
            <span class="nums font-medium text-slate-700">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}</span>
            of
            <span class="nums font-medium text-slate-700">{{ $paginator->total() }}</span>
        </p>

        <ul class="flex flex-wrap items-center gap-1">
            {{-- Previous --}}
            <li>
                @if ($paginator->onFirstPage())
                    <span
                        class="inline-flex h-9 items-center gap-1 rounded-lg px-2.5 text-sm font-medium text-slate-400"
                        aria-disabled="true"
                    >
                        <x-icon name="chevron-left" class="h-4 w-4" />
                        <span class="sr-only">Previous page</span>
                    </span>
                @else
                    <a
                        href="{{ $paginator->previousPageUrl() }}"
                        rel="prev"
                        class="inline-flex h-9 items-center gap-1 rounded-lg px-2.5 text-sm font-medium text-slate-600 transition-colors duration-150 hover:bg-slate-100 hover:text-slate-900"
                    >
                        <x-icon name="chevron-left" class="h-4 w-4" />
                        <span class="sr-only">Previous page</span>
                    </a>
                @endif
            </li>

            {{--
                Page numbers. `onEachSide(1)` keeps the strip short; the
                ellipsis is rendered as plain text so it is not focusable.
            --}}
            @foreach ($elements as $element)
                @if (is_string($element))
                    <li>
                        <span class="inline-flex h-9 w-9 items-center justify-center text-sm text-slate-400" aria-hidden="true">
                            {{ $element }}
                        </span>
                    </li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <li>
                            @if ($page == $paginator->currentPage())
                                <span
                                    class="nums inline-flex h-9 min-w-9 items-center justify-center rounded-lg bg-brand-700 px-2 text-sm font-semibold text-white"
                                    aria-current="page"
                                >
                                    {{ $page }}
                                </span>
                            @else
                                <a
                                    href="{{ $url }}"
                                    class="nums inline-flex h-9 min-w-9 items-center justify-center rounded-lg px-2 text-sm font-medium text-slate-600 transition-colors duration-150 hover:bg-slate-100 hover:text-slate-900"
                                    aria-label="Go to page {{ $page }}"
                                >
                                    {{ $page }}
                                </a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach

            {{-- Next --}}
            <li>
                @if ($paginator->hasMorePages())
                    <a
                        href="{{ $paginator->nextPageUrl() }}"
                        rel="next"
                        class="inline-flex h-9 items-center gap-1 rounded-lg px-2.5 text-sm font-medium text-slate-600 transition-colors duration-150 hover:bg-slate-100 hover:text-slate-900"
                    >
                        <x-icon name="chevron-right" class="h-4 w-4" />
                        <span class="sr-only">Next page</span>
                    </a>
                @else
                    <span
                        class="inline-flex h-9 items-center gap-1 rounded-lg px-2.5 text-sm font-medium text-slate-400"
                        aria-disabled="true"
                    >
                        <x-icon name="chevron-right" class="h-4 w-4" />
                        <span class="sr-only">Next page</span>
                    </span>
                @endif
            </li>
        </ul>
    </nav>
@endif
