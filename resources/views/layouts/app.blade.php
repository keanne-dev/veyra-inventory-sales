<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    {{-- Matches the slate-900 sidebar so the browser/OS chrome blends with the app. --}}
    <meta name="theme-color" content="#0f172a">
    <meta name="description" content="Veyra — inventory and sales management for small businesses.">

    {{--
        The document title always names the current page. Pages pass
        <x-slot name="title">…</x-slot>; the fallback is used on the dashboard.
    --}}
    <title>{{ isset($title) ? trim($title).' · Veyra' : 'Veyra' }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

{{--
    data-has-errors lets app.js move focus to the first invalid field after a
    server-side validation round-trip without stealing focus on normal loads.
--}}
<body class="min-h-screen bg-slate-50" @if ($errors->any()) data-has-errors @endif>
    {{-- Must be the first focusable element on the page for keyboard users. --}}
    <a href="#main-content" class="skip-link">Skip to content</a>

    @php
        $user = auth()->user();

        // The tenant for this request (null before a business exists).
        $businessName = $user?->currentBusiness()?->name;

        // Two-letter avatar fallback derived from the user's name.
        $initials = collect(explode(' ', trim($user->name ?? 'Veyra')))
            ->filter()
            ->take(2)
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('') ?: 'V';
    @endphp

    <div
        class="min-h-screen"
        x-data="{ mobileNavOpen: false }"
        @keydown.escape.window="mobileNavOpen = false"
    >
        {{-- ============ Desktop sidebar ============ --}}
        <aside class="fixed inset-y-0 left-0 z-40 hidden w-64 flex-col bg-slate-900 lg:flex" aria-label="Sidebar">
            <div class="flex h-16 shrink-0 items-center px-5">
                <a
                    href="{{ route('dashboard') }}"
                    class="flex items-center gap-3 rounded-lg"
                >
                    <x-application-logo class="h-9 w-9 text-brand-500" />
                    <span class="flex flex-col leading-tight">
                        <span translate="no" class="text-base font-semibold text-white">Veyra</span>
                        {{-- The tenant name keeps multi-business users oriented. --}}
                        <span class="max-w-[9.5rem] truncate text-[11px] font-medium uppercase tracking-wider text-slate-400">
                            {{ $businessName ?? 'Inventory & sales' }}
                        </span>
                    </span>
                </a>
            </div>

            @include('layouts.partials.nav')
            @include('layouts.partials.user-card')
        </aside>

        {{-- ============ Mobile header + disclosure panel ============ --}}
        <div class="sticky top-0 z-40 bg-slate-900 lg:hidden">
            <div class="flex h-16 items-center justify-between gap-3 px-4">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 rounded-lg">
                    <x-application-logo class="h-8 w-8 text-brand-500" />
                    <span translate="no" class="text-base font-semibold text-white">Veyra</span>
                </a>

                <button
                    type="button"
                    class="inline-flex h-11 w-11 items-center justify-center rounded-lg text-slate-300 transition-colors duration-150 hover:bg-white/10 hover:text-white"
                    @click="mobileNavOpen = !mobileNavOpen"
                    :aria-expanded="mobileNavOpen"
                    aria-controls="mobile-nav"
                >
                    <span class="sr-only" x-text="mobileNavOpen ? 'Close navigation' : 'Open navigation'"></span>
                    <x-icon name="menu" class="h-6 w-6" x-show="!mobileNavOpen" />
                    <x-icon name="close" class="h-6 w-6" x-show="mobileNavOpen" />
                </button>
            </div>

            {{--
                This is a disclosure, not a modal: it pushes content down
                instead of overlaying it, so no focus trap is required.
            --}}
            <div
                id="mobile-nav"
                x-cloak
                x-show="mobileNavOpen"
                x-transition.opacity.duration.150ms
                class="max-h-[calc(100vh-4rem)] overflow-y-auto border-t border-white/10 pb-2"
            >
                @include('layouts.partials.nav')
                @include('layouts.partials.user-card')
            </div>
        </div>

        {{-- ============ Page content ============ --}}
        <div class="lg:pl-64">
            @isset($header)
                <header class="border-b border-slate-200 bg-white">
                    <div class="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            {{-- tabindex="-1" lets the skip link move focus here. --}}
            <main id="main-content" tabindex="-1" class="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                @php
                    /*
                     * Controllers redirect with short status keys
                     * ("profile-updated"). Those keys are stable for tests but
                     * are not sentences, so they are translated to readable
                     * copy here.
                     *
                     * Profile and password changes render their own inline
                     * confirmation next to the button that caused them, so the
                     * banner is suppressed for those keys — otherwise the same
                     * message would be announced twice by screen readers.
                     */
                    $statusMessages = [
                        'profile-updated' => 'Your profile has been updated.',
                        'password-updated' => 'Your password has been updated.',
                        'verification-link-sent' => 'A new verification link has been sent to your email address.',
                    ];

                    $inlineStatuses = ['profile-updated', 'password-updated'];

                    $status = session('status');
                    $status = in_array($status, $inlineStatuses, true)
                        ? null
                        : ($status ? ($statusMessages[$status] ?? $status) : null);
                @endphp

                @if ($status)
                    <x-auth-session-status :status="$status" class="mb-6" />
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>
</body>
</html>
