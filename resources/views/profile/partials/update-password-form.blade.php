@php
    /*
     * Password updates are validated in their own error bag (`updatePassword`)
     * so a failed password change never highlights fields in the profile
     * information form above.
     */
    $currentError = $errors->updatePassword->has('current_password');
    $newError = $errors->updatePassword->has('password');
    $confirmError = $errors->updatePassword->has('password_confirmation');
@endphp

<section class="card p-6" aria-labelledby="password-heading">
    <header>
        <h2 id="password-heading" class="text-base font-semibold text-slate-900">Password</h2>
        <p class="mt-1 text-sm text-slate-500">
            Use a long, unique password — at least 8 characters.
        </p>
    </header>

    <form method="post" action="{{ route('password.update') }}" class="mt-6 space-y-5">
        @csrf
        @method('put')

        <div data-field>
            <x-input-label for="update_password_current_password">Current password</x-input-label>
            <x-text-input
                id="update_password_current_password"
                name="current_password"
                type="password"
                class="mt-1.5"
                autocomplete="current-password"
                :aria-invalid="$currentError ? 'true' : 'false'"
                :aria-describedby="$currentError ? 'current-password-error' : null"
            />
            <x-input-error id="current-password-error" :messages="$errors->updatePassword->get('current_password')" />
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div data-field>
                <x-input-label for="update_password_password">New password</x-input-label>
                <x-text-input
                    id="update_password_password"
                    name="password"
                    type="password"
                    class="mt-1.5"
                    autocomplete="new-password"
                    :aria-invalid="$newError ? 'true' : 'false'"
                    :aria-describedby="$newError ? 'new-password-error' : null"
                />
                <x-input-error id="new-password-error" :messages="$errors->updatePassword->get('password')" />
            </div>

            <div data-field>
                <x-input-label for="update_password_password_confirmation">Confirm new password</x-input-label>
                <x-text-input
                    id="update_password_password_confirmation"
                    name="password_confirmation"
                    type="password"
                    class="mt-1.5"
                    autocomplete="new-password"
                    :aria-invalid="$confirmError ? 'true' : 'false'"
                    :aria-describedby="$confirmError ? 'confirm-password-error' : null"
                />
                <x-input-error id="confirm-password-error" :messages="$errors->updatePassword->get('password_confirmation')" />
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-4 pt-1">
            <x-button type="submit" data-submit-button>Update password</x-button>

            @if (session('status') === 'password-updated')
                <p class="inline-flex items-center gap-1.5 text-sm font-medium text-brand-700" role="status">
                    <x-icon name="check" class="h-4 w-4" />
                    Password updated.
                </p>
            @endif
        </div>
    </form>
</section>
