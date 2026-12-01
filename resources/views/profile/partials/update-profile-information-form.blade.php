@php
    /*
     * Errors for this form come from the default bag, so a single lookup
     * drives both the styling and the aria-describedby wiring below.
     */
    $nameError = $errors->has('name');
    $emailError = $errors->has('email');
@endphp

<section class="card p-6" aria-labelledby="profile-info-heading">
    <header>
        <h2 id="profile-info-heading" class="text-base font-semibold text-slate-900">
            Profile information
        </h2>
        <p class="mt-1 text-sm text-slate-500">
            The name your team sees, and the email address you sign in with.
        </p>
    </header>

    {{--
        Kept from Breeze: if verification is ever re-enabled, this separate
        form lets the "resend" button submit without nesting forms.
    --}}
    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="mt-6 space-y-5">
        @csrf
        @method('patch')

        <div data-field>
            <x-input-label for="name">Full name</x-input-label>
            <x-text-input
                id="name"
                name="name"
                type="text"
                class="mt-1.5"
                :value="old('name', $user->name)"
                required
                autocomplete="name"
                :aria-invalid="$nameError ? 'true' : 'false'"
                :aria-describedby="$nameError ? 'name-error' : null"
            />
            <x-input-error id="name-error" :messages="$errors->get('name')" />
        </div>

        <div data-field>
            <x-input-label for="email">Email address</x-input-label>
            <x-text-input
                id="email"
                name="email"
                type="email"
                class="mt-1.5"
                :value="old('email', $user->email)"
                required
                autocomplete="username"
                inputmode="email"
                spellcheck="false"
                :aria-invalid="$emailError ? 'true' : 'false'"
                :aria-describedby="$emailError ? 'email-error' : null"
            />
            <x-input-error id="email-error" :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div class="mt-2">
                    <p class="text-sm text-slate-600">
                        Your email address is unverified.
                        <button
                            form="send-verification"
                            class="rounded font-medium text-brand-700 underline-offset-4 hover:text-brand-800 hover:underline"
                        >
                            Re-send the verification email
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 text-sm font-medium text-brand-700">
                            A new verification link has been sent to your email address.
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-4 pt-1">
            <x-button type="submit" data-submit-button>Save changes</x-button>

            {{-- Inline, polite confirmation that survives the redirect. --}}
            @if (session('status') === 'profile-updated')
                <p class="inline-flex items-center gap-1.5 text-sm font-medium text-brand-700" role="status">
                    <x-icon name="check" class="h-4 w-4" />
                    Saved.
                </p>
            @endif
        </div>
    </form>
</section>
