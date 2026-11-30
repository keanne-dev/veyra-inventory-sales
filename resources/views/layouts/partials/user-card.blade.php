{{--
    Sidebar / mobile user block. Included by both the desktop sidebar and the
    mobile panel so the account controls behave identically on every viewport.
--}}
<div class="shrink-0 border-t border-white/10 p-3">
    <div class="flex items-center gap-3 rounded-lg px-2 py-2">
        <span
            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-500/20 text-sm font-semibold text-brand-300"
            aria-hidden="true"
        >{{ $initials }}</span>

        <div class="min-w-0 flex-1">
            <p class="truncate text-sm font-medium text-white">{{ $user->name }}</p>
            <p class="truncate text-xs text-slate-400">{{ $user->email }}</p>
        </div>
    </div>

    <div class="mt-1 flex gap-1">
        <a href="{{ route('profile.edit') }}" class="sidebar-link flex-1 text-xs">
            <x-icon name="settings" class="h-4 w-4 shrink-0" />
            <span class="truncate">Profile</span>
        </a>

        {{-- Logging out is a POST so it can't be triggered by a stray link prefetch. --}}
        <form method="POST" action="{{ route('logout') }}" class="flex-1">
            @csrf
            <button type="submit" class="sidebar-link w-full text-left text-xs">
                <x-icon name="logout" class="h-4 w-4 shrink-0" />
                <span class="truncate">Log out</span>
            </button>
        </form>
    </div>
</div>
