<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#f4efe3">
    <meta name="description" content="Sign in to Veyra to manage products, stock, suppliers and sales in one place.">

    <title>{{ isset($title) ? trim($title).' · Veyra' : 'Veyra' }}</title>

    {{--
        Three faces, one request: Figtree for UI, Instrument Serif for the
        editorial display line, JetBrains Mono for ledger-style details.
        `display=swap` means text is never invisible while fonts load; the
        serif stack falls back to Georgia, which stays readable.
    --}}
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link
        href="https://fonts.bunny.net/css?family=figtree:400,500,600,700|instrument-serif:400|jetbrains-mono:400,500&display=swap"
        rel="stylesheet"
    />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-white" @if ($errors->any()) data-has-errors @endif>
    <a href="#main-content" class="skip-link">Skip to content</a>

    <div class="min-h-screen split:grid split:grid-cols-[1.15fr_1fr]">
        {{-- ============ Brand panel: the "ledger" ============ --}}
        <section class="relative hidden overflow-y-auto bg-paper px-10 py-10 split:flex split:flex-col split:justify-between xl:px-12">
            {{-- Ledger rules, purely decorative. --}}
            <div class="ledger-grid pointer-events-none absolute inset-0" aria-hidden="true"></div>

            <a href="{{ url('/') }}" class="relative flex items-center gap-3">
                <x-application-logo class="h-10 w-10 text-brand-700" />
                <span translate="no" class="font-display text-2xl text-slate-900">Veyra</span>
            </a>

            <div class="relative my-10">
                <p class="font-mono text-[11px] uppercase tracking-[0.2em] text-brand-700">
                    Inventory &amp; sales
                </p>

                {{--
                    Visual headline only. The page's single <h1> belongs to the
                    sign-in form in the opposite panel; using <h1> here as well
                    would produce two competing page headings.
                --}}
                <p class="mt-4 font-display text-[clamp(2.75rem,3.8vw,3.25rem)] leading-[1.02] text-slate-900">
                    Every sale.<br />
                    Every item.<br />
                    <span class="relative inline-block">
                        Accounted for.
                        <span class="absolute -bottom-1 left-0 h-[3px] w-full rounded-full bg-brand-500/60" aria-hidden="true"></span>
                    </span>
                </p>

                <p class="mt-6 max-w-sm text-base leading-relaxed text-slate-600">
                    Stock, suppliers and sales in one place — so you always know
                    what’s moving and what needs reordering.
                </p>

                <x-receipt class="mt-10" />
            </div>

            <p class="relative font-mono text-[11px] uppercase tracking-[0.14em] text-slate-600">
                &copy; {{ date('Y') }} <span translate="no">Veyra</span>
            </p>
        </section>

        {{-- ============ Form panel ============ --}}
        <main id="main-content" tabindex="-1" class="flex min-h-screen flex-col justify-center px-5 py-10 sm:px-10">
            {{-- Mobile-only brand mark; the paper panel is hidden below lg. --}}
            <a href="{{ url('/') }}" class="mb-10 inline-flex items-center gap-2.5 split:hidden">
                <x-application-logo class="h-9 w-9 text-brand-700" />
                <span translate="no" class="font-display text-2xl text-slate-900">Veyra</span>
            </a>

            <div class="w-full max-w-sm self-center split:self-auto">
                {{ $slot }}
            </div>
        </main>
    </div>
</body>
</html>
