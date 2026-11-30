<x-guest-layout>
    <x-slot name="title">Choose a new password</x-slot>

    <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Choose a new password</h1>
    <p class="mt-2 text-sm text-slate-500">Pick something you haven’t used before.</p>

    <form method="POST" action="{{ route('password.store') }}" class="mt-6 space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}" />

        <div data-field>
            <x-input-label for="email" value="Email address" />
            <x-text-input
                id="email"
                name="email"
                type="email"
                class="mt-1.5"
                :value="old('email', $request->email)"
                required
                autofocus
                autocomplete="username"
                inputmode="email"
                spellcheck="false"
                :aria-invalid="$errors->has('email') ? 'true' : 'false'"
                :aria-describedby="$errors->has('email') ? 'email-error' : null"
            />
            <x-input-error id="email-error" :messages="$errors->get('email')" />
        </div>

        <div data-field>
            <x-input-label for="password" value="New password" />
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
            <x-input-label for="password_confirmation" value="Confirm new password" />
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
            Reset password
        </x-button>
    </form>
</x-guest-layout>
