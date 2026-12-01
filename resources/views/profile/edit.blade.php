<x-app-layout>
    <x-slot name="title">Settings</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Profile &amp; settings</h1>
                <p class="mt-1 text-sm text-slate-500">
                    How you appear in <span translate="no">Veyra</span>, and how you sign in.
                </p>
            </div>
        </div>
    </x-slot>

    @php
        /*
         * The layout already works out initials for the sidebar avatar, but
         * that value lives in the layout's scope. Slot content is compiled in
         * this view's scope, so it has to be derived again here.
         */
        $initials = collect(explode(' ', trim($user->name ?? 'Veyra')))
            ->filter()
            ->take(2)
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('') ?: 'V';
    @endphp

    {{--
        A single narrow column: settings pages are read top-to-bottom, and the
        line length stays comfortable rather than stretching across a wide
        monitor.
    --}}
    <div class="mx-auto max-w-3xl space-y-6">
        {{-- Identity summary: read-only context before the editable forms. --}}
        <section class="card flex flex-wrap items-center gap-5 p-6" aria-label="Your account">
            <span
                class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-brand-50 text-lg font-semibold text-brand-700"
                aria-hidden="true"
            >{{ $initials }}</span>

            <div class="min-w-0 flex-1">
                <p class="truncate text-base font-semibold text-slate-900">{{ $user->name }}</p>
                <p class="truncate text-sm text-slate-500">{{ $user->email }}</p>
            </div>

            <p class="text-xs text-slate-500">
                {{-- Locale-aware month/year; no hand-built date strings. --}}
                Member since
                <time datetime="{{ $user->created_at->toDateString() }}">
                    {{ $user->created_at->isoFormat('MMMM Y') }}
                </time>
            </p>
        </section>

        @include('profile.partials.update-profile-information-form')

        @include('profile.partials.update-password-form')

        @include('profile.partials.delete-user-form')
    </div>
</x-app-layout>
