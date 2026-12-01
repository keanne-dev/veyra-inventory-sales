@props([
    'code' => '404',
    'title' => 'Something went wrong',
])

{{--
    Shared shell for every error page.

    Error views are rendered outside the normal request pipeline, so they
    cannot rely on `auth()` being available or on the app layout existing.
    This component therefore stands alone: no sidebar, no user data, no
    authenticated links. It always offers a way forward (never a dead end),
    which is why the primary action points at the root URL — the router
    decides whether that means the dashboard or the sign-in screen.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f4efe3">
    <meta name="robots" content="noindex">
    <title>{{ $title }} · Veyra</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link
        href="https://fonts.bunny.net/css?family=figtree:400,500,600,700|jetbrains-mono:400,500&display=swap"
        rel="stylesheet"
    />

    @vite(['resources/css/app.css'])
</head>

<body class="min-h-screen bg-paper">
    <div class="ledger-grid pointer-events-none fixed inset-0" aria-hidden="true"></div>

    <main class="relative flex min-h-screen items-center justify-center px-5 py-16">
        <div class="w-full max-w-md">
            <a href="{{ url('/') }}" class="inline-flex items-center gap-2.5">
                <x-application-logo class="h-9 w-9 text-brand-700" />
                <span translate="no" class="font-display text-2xl text-slate-900">Veyra</span>
            </a>

            <div class="mt-10 rounded-2xl border border-slate-900/5 bg-white p-8 shadow-card">
                {{-- The numeric code reads as a ledger stamp, not a decoration. --}}
                <p class="font-mono text-xs uppercase tracking-[0.2em] text-slate-500">
                    Error {{ $code }}
                </p>

                <h1 class="mt-3 font-display text-3xl leading-tight text-slate-900">
                    {{ $title }}
                </h1>

                <p class="mt-3 text-sm leading-relaxed text-slate-600">
                    {{ $slot }}
                </p>

                <div class="mt-7">
                    <a
                        href="{{ url('/') }}"
                        class="inline-flex h-11 items-center justify-center gap-2 rounded-lg bg-brand-700 px-4 text-sm font-semibold text-white shadow-sm transition-colors duration-150 hover:bg-brand-800 active:bg-brand-900"
                    >
                        <x-icon name="arrow-right" class="h-4 w-4" />
                        Back to <span translate="no">Veyra</span>
                    </a>
                </div>
            </div>

            <p class="mt-6 font-mono text-[11px] uppercase tracking-[0.14em] text-slate-600">
                &copy; {{ date('Y') }} <span translate="no">Veyra</span>
            </p>
        </div>
    </main>
</body>
</html>
