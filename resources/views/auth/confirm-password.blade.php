<x-guest-layout>
    <x-slot name="title">Confirm password</x-slot>

    <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Confirm your password</h1>
    <p class="mt-2 text-sm text-slate-500">
        This is a protected area. Please confirm your password to continue.
    </p>

    <form method="POST" action="{{ route('password.confirm') }}" class="mt-6 space-y-5">
        @csrf

        <div data-field>
            <x-input-label for="password" value="Password" />
            <x-text-input
                id="password"
                name="password"
                type="password"
                class="mt-1.5"
                required
                autofocus
                autocomplete="current-password"
                :aria-invalid="$errors->has('password') ? 'true' : 'false'"
                :aria-describedby="$errors->has('password') ? 'password-error' : null"
            />
            <x-input-error id="password-error" :messages="$errors->get('password')" />
        </div>

        <x-button type="submit" class="w-full" data-submit-button>
            Confirm
        </x-button>
    </form>
</x-guest-layout>
