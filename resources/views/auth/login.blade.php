<x-guest-layout>
    <x-slot name="title">Sign in</x-slot>

    <h1 class="font-display text-3xl text-slate-900">Sign in to your store.</h1>
    <p class="mt-2 text-sm text-slate-500">Pick up where your stock left off.</p>

    <x-auth-session-status class="mt-6" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5">
        @csrf

        <div data-field>
            <x-input-label for="email" mono>Email address</x-input-label>
            <x-text-input
                id="email"
                name="email"
                type="email"
                class="mt-1.5"
                :value="old('email')"
                required
                autofocus
                autocomplete="username"
                inputmode="email"
                spellcheck="false"
                placeholder="you@business.com"
                :aria-invalid="$errors->has('email') ? 'true' : 'false'"
                :aria-describedby="$errors->has('email') ? 'email-error' : null"
            />
            <x-input-error id="email-error" :messages="$errors->get('email')" />
        </div>

        <div data-field>
            <x-input-label for="password" mono>Password</x-input-label>
            <x-text-input
                id="password"
                name="password"
                type="password"
                class="mt-1.5"
                required
                autocomplete="current-password"
                :aria-invalid="$errors->has('password') ? 'true' : 'false'"
                :aria-describedby="$errors->has('password') ? 'password-error' : null"
            />
            <x-input-error id="password-error" :messages="$errors->get('password')" />
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3">
            {{-- The label wraps the control, so the whole row is one hit target. --}}
            <label for="remember_me" class="inline-flex cursor-pointer items-center gap-2 py-1.5 text-sm text-slate-600">
                <input
                    id="remember_me"
                    type="checkbox"
                    name="remember"
                    class="rounded border-slate-300 text-brand-600 shadow-sm focus:ring-brand-500"
                />
                <span>Remember me</span>
            </label>

            @if (Route::has('password.request'))
                <a
                    href="{{ route('password.request') }}"
                    class="rounded text-sm font-medium text-brand-700 underline-offset-4 hover:text-brand-800 hover:underline"
                >
                    Forgot password?
                </a>
            @endif
        </div>

        <x-button type="submit" class="w-full" data-submit-button data-demo-submit>
            Sign in
        </x-button>
    </form>

    {{--
        Portfolio-friendly demo access. This is a real <button>: it fills the
        fields, announces the result through a polite live region, and moves
        focus to the submit button. The credentials are also printed in plain
        text for anyone who prefers to type them.
    --}}
    <div
        class="mt-8 rounded-xl border border-dashed border-slate-300 bg-slate-50/70 p-4"
        x-data="{
            status: '',
            fillDemo() {
                const fill = (id, value) => {
                    const field = document.getElementById(id);

                    if (! field) return;

                    field.value = value;
                    field.dispatchEvent(new Event('input', { bubbles: true }));
                };

                fill('email', 'demo@veyra.app');
                fill('password', 'password');
                this.status = 'Demo credentials filled. Press Sign in to continue.';
                document.querySelector('[data-demo-submit]')?.focus();
            },
        }"
    >
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-sm font-medium text-slate-900">Just exploring?</p>
                <p class="mt-0.5 text-xs text-slate-500">
                    Demo account:
                    <span class="font-mono text-[11px] text-slate-600">demo@veyra.app</span>
                    <span aria-hidden="true"> · </span>
                    <span class="font-mono text-[11px] text-slate-600">password</span>
                </p>
            </div>

            <x-button type="button" variant="secondary" size="sm" x-on:click="fillDemo()">
                Fill demo login
            </x-button>
        </div>

        {{-- Screen-reader confirmation for the fill action. --}}
        <p class="sr-only" aria-live="polite" x-text="status"></p>
    </div>

    @if (Route::has('register'))
        <p class="mt-8 text-center text-sm text-slate-500">
            New to <span translate="no">Veyra</span>?
            <a href="{{ route('register') }}" class="font-medium text-brand-700 underline-offset-4 hover:text-brand-800 hover:underline">
                Create an account
            </a>
        </p>
    @endif
</x-guest-layout>
