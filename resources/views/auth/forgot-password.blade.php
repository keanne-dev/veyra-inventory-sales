<x-guest-layout>
    <x-slot name="title">Forgot password</x-slot>

    <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Reset your password</h1>
    <p class="mt-2 text-sm text-slate-500">
        Enter the email address on your account and we’ll send a link to choose a new password.
    </p>

    <x-auth-session-status class="mt-6" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-5">
        @csrf

        <div data-field>
            <x-input-label for="email" value="Email address" />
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
                :aria-invalid="$errors->has('email') ? 'true' : 'false'"
                :aria-describedby="$errors->has('email') ? 'email-error' : null"
            />
            <x-input-error id="email-error" :messages="$errors->get('email')" />
        </div>

        <x-button type="submit" class="w-full" data-submit-button>
            Email password reset link
        </x-button>
    </form>

    <p class="mt-8 text-center text-sm text-slate-500">
        <a href="{{ route('login') }}" class="font-medium text-brand-700 underline-offset-4 hover:text-brand-800 hover:underline">
            Back to sign in
        </a>
    </p>
</x-guest-layout>
