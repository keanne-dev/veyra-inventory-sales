@php
    /*
     * Shared by create and edit so the two screens cannot drift apart.
     * `old()` wins over the model value, preserving what the user typed after
     * a validation failure.
     */
    $fieldError = fn (string $field) => $errors->has($field);
@endphp

<form method="POST" action="{{ $action }}" class="space-y-5">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div data-field>
        <x-input-label for="name">Supplier name</x-input-label>
        <x-text-input
            id="name"
            name="name"
            type="text"
            class="mt-1.5"
            :value="old('name', $supplier->name)"
            required
            autocomplete="organization"
            placeholder="e.g. Metro Grocery Supply"
            :aria-invalid="$fieldError('name') ? 'true' : 'false'"
            :aria-describedby="$fieldError('name') ? 'name-error' : null"
        />
        <x-input-error id="name-error" :messages="$errors->get('name')" />
    </div>

    <div class="grid gap-5 sm:grid-cols-2">
        <div data-field>
            <x-input-label for="contact_name">
                Contact person <span class="font-normal text-slate-500">(optional)</span>
            </x-input-label>
            <x-text-input
                id="contact_name"
                name="contact_name"
                type="text"
                class="mt-1.5"
                :value="old('contact_name', $supplier->contact_name)"
                autocomplete="name"
                placeholder="e.g. Ana Reyes"
                :aria-invalid="$fieldError('contact_name') ? 'true' : 'false'"
                :aria-describedby="$fieldError('contact_name') ? 'contact-name-error' : null"
            />
            <x-input-error id="contact-name-error" :messages="$errors->get('contact_name')" />
        </div>

        <div data-field>
            <x-input-label for="phone">Phone <span class="font-normal text-slate-500">(optional)</span></x-input-label>
            <x-text-input
                id="phone"
                name="phone"
                type="tel"
                class="mt-1.5 nums"
                :value="old('phone', $supplier->phone)"
                autocomplete="tel"
                placeholder="+63 2 8123 4567"
                :aria-invalid="$fieldError('phone') ? 'true' : 'false'"
                :aria-describedby="$fieldError('phone') ? 'phone-error' : null"
            />
            <x-input-error id="phone-error" :messages="$errors->get('phone')" />
        </div>
    </div>

    <div class="grid gap-5 sm:grid-cols-2">
        <div data-field>
            <x-input-label for="email">Email <span class="font-normal text-slate-500">(optional)</span></x-input-label>
            <x-text-input
                id="email"
                name="email"
                type="email"
                class="mt-1.5"
                :value="old('email', $supplier->email)"
                autocomplete="email"
                spellcheck="false"
                placeholder="orders@example.com"
                :aria-invalid="$fieldError('email') ? 'true' : 'false'"
                :aria-describedby="$fieldError('email') ? 'email-error' : null"
            />
            <x-input-error id="email-error" :messages="$errors->get('email')" />
        </div>

        <div data-field>
            <x-input-label for="address">Address <span class="font-normal text-slate-500">(optional)</span></x-input-label>
            <x-text-input
                id="address"
                name="address"
                type="text"
                class="mt-1.5"
                :value="old('address', $supplier->address)"
                autocomplete="street-address"
                placeholder="e.g. 14 Mabini St, Quezon City"
                :aria-invalid="$fieldError('address') ? 'true' : 'false'"
                :aria-describedby="$fieldError('address') ? 'address-error' : null"
            />
            <x-input-error id="address-error" :messages="$errors->get('address')" />
        </div>
    </div>

    <div data-field>
        <x-input-label for="notes">
            Notes <span class="font-normal text-slate-500">(optional)</span>
        </x-input-label>
        <x-textarea
            id="notes"
            name="notes"
            class="mt-1.5"
            :aria-invalid="$fieldError('notes') ? 'true' : 'false'"
            :aria-describedby="$fieldError('notes') ? 'notes-error' : null"
            placeholder="Delivery days, minimum order, payment terms…"
        >{{ old('notes', $supplier->notes) }}</x-textarea>
        <x-input-error id="notes-error" :messages="$errors->get('notes')" />
    </div>

    {{-- The label wraps the checkbox so the whole row is one hit target. --}}
    <label
        for="is_active"
        class="flex cursor-pointer items-start gap-3 rounded-lg border border-slate-200 bg-slate-50/60 p-4"
    >
        <input
            id="is_active"
            name="is_active"
            type="checkbox"
            value="1"
            class="mt-0.5 rounded border-slate-300 text-brand-600 shadow-sm focus:ring-brand-500"
            @checked(old('is_active', $supplier->exists ? $supplier->is_active : true))
        />
        <span class="min-w-0">
            <span class="block text-sm font-medium text-slate-900">Active</span>
            <span class="mt-0.5 block text-xs text-slate-500">
                Inactive suppliers stay in your history but won’t be offered on new purchases.
            </span>
        </span>
    </label>

    <div class="flex flex-wrap items-center gap-3 border-t border-slate-200 pt-5">
        <x-button type="submit" data-submit-button>{{ $submitLabel }}</x-button>
        <x-button :href="route('suppliers.index')" variant="secondary">Cancel</x-button>
    </div>
</form>
