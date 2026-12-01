{{--
    Destructive action, gated twice:
    1. The form is collapsed behind a "Delete account" disclosure.
    2. Submitting it requires the current password.

    A native <details> element is used instead of a modal or an Alpine
    x-show panel: it is keyboard-operable, needs no focus trap, works
    without JavaScript, and cannot flash open on load. `open` is restored
    when the server rejected a deletion so the user sees the reason.
--}}
<section class="card border-rose-200 p-6" aria-labelledby="danger-heading">
    <header>
        <h2 id="danger-heading" class="text-base font-semibold text-rose-800">Delete account</h2>
        <p class="mt-1 text-sm text-slate-600">
            Permanently removes your account, your business and every product,
            sale and stock record attached to it. This cannot be undone.
        </p>
    </header>

    {{--
        `toggle` does not bubble, so the handler lives on <details> itself.
        It only runs on the open transition, and only to move focus into the
        password field.
    --}}
    <details
        class="group mt-5"
        @if ($errors->userDeletion->isNotEmpty()) open @endif
        x-data
        x-on:toggle="$event.target.open && $nextTick(() => $refs.confirmPassword.focus())"
    >
        {{--
            The summary is styled as a danger button. `list-none` plus the
            WebKit marker rule remove the default triangle so it looks like a
            button while keeping native toggle behaviour.
        --}}
        <summary
            class="inline-flex h-11 cursor-pointer select-none list-none items-center justify-center gap-2 rounded-lg bg-rose-600 px-4 text-sm font-semibold text-white shadow-sm transition-colors duration-150 hover:bg-rose-700 active:bg-rose-800 [&::-webkit-details-marker]:hidden"
        >
            <span class="group-open:hidden">Delete account</span>
            <span class="hidden group-open:inline">Cancel</span>
        </summary>

        <form
            method="post"
            action="{{ route('profile.destroy') }}"
            class="mt-4 rounded-xl border border-rose-200 bg-rose-50/60 p-4"
        >
            @csrf
            @method('delete')

            <p class="text-sm font-medium text-slate-800">Confirm by entering your password.</p>

            <div class="mt-3" data-field>
                <x-input-label for="delete_password">Password</x-input-label>
                <x-text-input
                    id="delete_password"
                    name="password"
                    type="password"
                    class="mt-1.5"
                    x-ref="confirmPassword"
                    autocomplete="current-password"
                    required
                    :aria-invalid="$errors->userDeletion->has('password') ? 'true' : 'false'"
                    :aria-describedby="$errors->userDeletion->has('password') ? 'delete-password-error' : null"
                />
                <x-input-error id="delete-password-error" :messages="$errors->userDeletion->get('password')" />
            </div>

            <div class="mt-4 flex flex-wrap gap-3">
                <x-button type="submit" variant="danger" data-submit-button>Delete my account</x-button>
            </div>
        </form>
    </details>
</section>
