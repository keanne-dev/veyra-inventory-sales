<x-guest-layout>
    <x-slot name="title">Verify email</x-slot>

    <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Verify your email</h1>
    <p class="mt-2 text-sm text-slate-500">
        Thanks for signing up. Before you continue, please confirm your email address by
        clicking the link we just emailed you. If it didn’t arrive, we can send another.
    </p>

    @if (session('status') === 'verification-link-sent')
        <x-auth-session-status
            class="mt-6"
            status="A new verification link has been sent to your email address."
        />
    @endif

    <div class="mt-6 space-y-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-button type="submit" class="w-full" data-submit-button>
                Resend verification email
            </x-button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-button type="submit" variant="ghost" class="w-full" data-no-loading>
                Log out
            </x-button>
        </form>
    </div>

    <p class="mt-8 text-center text-xs text-slate-500">
        A confirmation link was sent to <span class="font-medium text-slate-600">{{ auth()->user()->email }}</span>.
    </p>
</x-guest-layout>
