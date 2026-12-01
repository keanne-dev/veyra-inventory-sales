<x-app-layout>
    <x-slot name="title">Create your business</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Create your business</h1>
            <p class="mt-1 text-sm text-slate-500">
                One last step before you can add products and record sales.
            </p>
        </div>
    </x-slot>

    <div class="mx-auto max-w-xl">
        <div class="card p-6">
            <div class="flex items-start gap-3 rounded-lg bg-slate-50 p-4 ring-1 ring-inset ring-slate-200">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-700" aria-hidden="true">
                    <x-icon name="store" class="h-4 w-4" />
                </span>
                <p class="text-sm text-slate-600">
                    A business holds your products, suppliers and sales. You will be its
                    <span class="font-medium text-slate-900">owner</span>, which means you can
                    also invite staff later.
                </p>
            </div>

            <form method="POST" action="{{ route('business.store') }}" class="mt-6 space-y-5">
                @csrf

                <div data-field>
                    <x-input-label for="name">Business name</x-input-label>
                    <x-text-input
                        id="name"
                        name="name"
                        type="text"
                        class="mt-1.5"
                        :value="old('name')"
                        required
                        autofocus
                        autocomplete="organization"
                        placeholder="e.g. Corner Shop"
                        :aria-invalid="$errors->has('name') ? 'true' : 'false'"
                        :aria-describedby="$errors->has('name') ? 'name-error' : 'name-hint'"
                    />
                    <x-input-error id="name-error" :messages="$errors->get('name')" />
                    @unless ($errors->has('name'))
                        <p id="name-hint" class="mt-1.5 text-xs text-slate-500">
                            Shown throughout the app and on the dashboard. You can rename it later.
                        </p>
                    @endunless
                </div>

                <div data-field>
                    <x-input-label for="currency">Currency</x-input-label>
                    <select
                        id="currency"
                        name="currency"
                        class="mt-1.5 block w-full rounded-lg border-slate-300 bg-white px-3 py-2.5 text-base text-slate-900 shadow-sm focus:border-brand-500 focus:ring-brand-500 split:text-sm"
                        aria-describedby="currency-hint"
                        @if ($errors->has('currency')) aria-invalid="true" @endif
                    >
                        @foreach ($currencies as $code => $label)
                            <option value="{{ $code }}" @selected(old('currency', 'PHP') === $code)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('currency')" />
                    <p id="currency-hint" class="mt-1.5 text-xs text-slate-500">
                        Used for every price in this business. Amounts are stored exactly, not as decimals.
                    </p>
                </div>

                <div data-field>
                    <x-input-label for="timezone">Timezone</x-input-label>
                    <select
                        id="timezone"
                        name="timezone"
                        class="mt-1.5 block w-full rounded-lg border-slate-300 bg-white px-3 py-2.5 text-base text-slate-900 shadow-sm focus:border-brand-500 focus:ring-brand-500 split:text-sm"
                        aria-describedby="timezone-hint"
                        @if ($errors->has('timezone')) aria-invalid="true" @endif
                    >
                        @foreach ($timezones as $zone => $label)
                            <option value="{{ $zone }}" @selected(old('timezone', 'Asia/Manila') === $zone)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('timezone')" />
                    <p id="timezone-hint" class="mt-1.5 text-xs text-slate-500">
                        Decides when “today” starts on the dashboard and in reports.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3 border-t border-slate-200 pt-5">
                    <x-button type="submit" data-submit-button>Create business</x-button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
