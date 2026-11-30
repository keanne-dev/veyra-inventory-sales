<x-guest-layout>
    <x-slot name="title">Create account</x-slot>

    <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Create your account</h1>
    <p class="mt-2 text-sm text-slate-500">Set up <span translate="no">Veyra</span> and start tracking your business.</p>

    <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-5">
        @csrf

        <div data-field>
            <x-input-label for="name" value="Full name" />
            <x-text-input
                id="name"
                name="name"
                type="text"
                class="mt-1.5"
                :value="old('name')"
                required
                autofocus
                autocomplete="name"
                :aria-invalid="$errors->has('name') ? 'true' : 'false'"
                :aria-describedby="$errors->has('name') ? 'name-error' : null"
            />
            <x-input-error id="name-error" :messages="$errors->get('name')" />
        </div>

        <div data-field>
            <x-input-label for="email" value="Email address" />
            <x-text-input
                id="email"
                name="email"
                type="email"
                class="mt-1.5"
                :value="old('email')"
                required
                autocomplete="username"
                inputmode="email"
                spellcheck="false"
                :aria-invalid="$errors->has('email') ? 'true' : 'false'"
                :aria-describedby="$errors->has('email') ? 'email-error' : null"
            />
            <x-input-error id="email-error" :messages="$errors->get('email')" />
        </div>

        <div data-field>
            <x-input-label for="password" value="Password" />
            <x-text-input
                id="password"
                name="password"
                type="password"
                class="mt-1.5"
                required
                autocomplete="new-password"
                aria-describedby="password-hint"
                :aria-invalid="$errors->has('password') ? 'true' : 'false'"
            />
            <p id="password-hint" class="mt-1.5 text-xs text-slate-500">
                At least 8 characters. Use a mix of letters, numbers and symbols.
            </p>
            <x-input-error id="password-error" :messages="$errors->get('password')" />
        </div>

        <div data-field>
            <x-input-label for="password_confirmation" value="Confirm password" />
            <x-text-input
                id="password_confirmation"
                name="password_confirmation"
                type="password"
                class="mt-1.5"
                required
                autocomplete="new-password"
            />
        </div>

        <x-button type="submit" class="w-full" data-submit-button>
            Create account
        </x-button>
    </form>

    <p class="mt-8 text-center text-sm text-slate-500">
        Already have an account?
        <a href="{{ route('login') }}" class="font-medium text-brand-700 underline-offset-4 hover:text-brand-800 hover:underline">
            Sign in
        </a>
    </p>
</x-guest-layout>
