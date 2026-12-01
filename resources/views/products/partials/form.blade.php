@php
    /*
     * Shared by create and edit so the two screens can never drift apart.
     * `old()` wins over the model value, which preserves what the user typed
     * after a validation failure.
     */
    $currency = auth()->user()?->currentBusiness()?->currency ?? 'PHP';
    $symbol = App\Support\Money::symbol($currency);

    $price = old('price', $product->exists ? App\Support\Money::toDecimal($product->price_minor) : '');
    $cost = old('cost', $product->exists ? App\Support\Money::toDecimal($product->cost_minor) : '');

    $fieldError = fn (string $field) => $errors->has($field);
@endphp

<form method="POST" action="{{ $action }}" class="space-y-5">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div data-field>
        <x-input-label for="name">Product name</x-input-label>
        <x-text-input
            id="name"
            name="name"
            type="text"
            class="mt-1.5"
            :value="old('name', $product->name)"
            required
            autocomplete="off"
            placeholder="e.g. Desk lamp"
            :aria-invalid="$fieldError('name') ? 'true' : 'false'"
            :aria-describedby="$fieldError('name') ? 'name-error' : null"
        />
        <x-input-error id="name-error" :messages="$errors->get('name')" />
    </div>

    <div class="grid gap-5 sm:grid-cols-2">
        <div data-field>
            <x-input-label for="sku">SKU</x-input-label>
            <x-text-input
                id="sku"
                name="sku"
                type="text"
                class="mt-1.5 font-mono"
                :value="old('sku', $product->sku)"
                required
                autocomplete="off"
                spellcheck="false"
                placeholder="LAMP-001"
                :aria-invalid="$fieldError('sku') ? 'true' : 'false'"
                :aria-describedby="$fieldError('sku') ? 'sku-error' : 'sku-hint'"
            />
            <x-input-error id="sku-error" :messages="$errors->get('sku')" />
            @unless ($fieldError('sku'))
                <p id="sku-hint" class="mt-1.5 text-xs text-slate-500">
                    Unique within your business. Used on receipts and when searching.
                </p>
            @endunless
        </div>

        <div data-field>
            <x-input-label for="barcode">Barcode <span class="font-normal text-slate-500">(optional)</span></x-input-label>
            <x-text-input
                id="barcode"
                name="barcode"
                type="text"
                class="mt-1.5 font-mono"
                :value="old('barcode', $product->barcode)"
                autocomplete="off"
                spellcheck="false"
                inputmode="numeric"
                placeholder="4801234567890"
                :aria-invalid="$fieldError('barcode') ? 'true' : 'false'"
                :aria-describedby="$fieldError('barcode') ? 'barcode-error' : null"
            />
            <x-input-error id="barcode-error" :messages="$errors->get('barcode')" />
        </div>
    </div>

    <div class="grid gap-5 sm:grid-cols-2">
        <div data-field>
            <x-input-label for="category_id">Category</x-input-label>
            <select
                id="category_id"
                name="category_id"
                class="mt-1.5 block w-full rounded-lg border-slate-300 bg-white px-3 py-2.5 text-base text-slate-900 shadow-sm focus:border-brand-500 focus:ring-brand-500 split:text-sm"
                :aria-invalid="$fieldError('category_id') ? 'true' : 'false'"
            >
                <option value="">Uncategorised</option>
                @foreach ($categories as $category)
                    <option
                        value="{{ $category->id }}"
                        @selected((int) old('category_id', $product->category_id) === $category->id)
                    >
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('category_id')" />
        </div>

        <div data-field>
            <x-input-label for="reorder_level">Reorder level</x-input-label>
            <x-text-input
                id="reorder_level"
                name="reorder_level"
                type="number"
                min="0"
                step="1"
                class="mt-1.5"
                :value="old('reorder_level', $product->exists ? $product->reorder_level : 0)"
                required
                inputmode="numeric"
                :aria-invalid="$fieldError('reorder_level') ? 'true' : 'false'"
                :aria-describedby="$fieldError('reorder_level') ? 'reorder-level-error' : 'reorder-hint'"
            />
            <x-input-error id="reorder-level-error" :messages="$errors->get('reorder_level')" />
            @unless ($fieldError('reorder_level'))
                <p id="reorder-hint" class="mt-1.5 text-xs text-slate-500">
                    Flag the product as low stock at or below this quantity.
                </p>
            @endunless
        </div>
    </div>

    <div class="grid gap-5 sm:grid-cols-2">
        <div data-field>
            <x-input-label for="price">Selling price ({{ $symbol }})</x-input-label>
            <x-text-input
                id="price"
                name="price"
                type="text"
                class="mt-1.5 nums"
                :value="$price"
                required
                autocomplete="off"
                inputmode="decimal"
                placeholder="0.00"
                :aria-invalid="$fieldError('price') ? 'true' : 'false'"
                :aria-describedby="$fieldError('price') ? 'price-error' : null"
            />
            <x-input-error id="price-error" :messages="$errors->get('price')" />
        </div>

        <div data-field>
            <x-input-label for="cost">Cost price ({{ $symbol }})</x-input-label>
            <x-text-input
                id="cost"
                name="cost"
                type="text"
                class="mt-1.5 nums"
                :value="$cost"
                required
                autocomplete="off"
                inputmode="decimal"
                placeholder="0.00"
                :aria-invalid="$fieldError('cost') ? 'true' : 'false'"
                :aria-describedby="$fieldError('cost') ? 'cost-error' : 'cost-hint'"
            />
            <x-input-error id="cost-error" :messages="$errors->get('cost')" />
            @unless ($fieldError('cost'))
                <p id="cost-hint" class="mt-1.5 text-xs text-slate-500">
                    What you pay your supplier, per unit.
                </p>
            @endunless
        </div>
    </div>

    <div data-field>
        <x-input-label for="description">Description <span class="font-normal text-slate-500">(optional)</span></x-input-label>
        <x-textarea
            id="description"
            name="description"
            class="mt-1.5"
            :aria-invalid="$fieldError('description') ? 'true' : 'false'"
            :aria-describedby="$fieldError('description') ? 'description-error' : null"
            placeholder="Colour, size, supplier notes…"
        >{{ old('description', $product->description) }}</x-textarea>
        <x-input-error id="description-error" :messages="$errors->get('description')" />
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
            @checked(old('is_active', $product->exists ? $product->is_active : true))
        />
        <span class="min-w-0">
            <span class="block text-sm font-medium text-slate-900">Active</span>
            <span class="mt-0.5 block text-xs text-slate-500">
                Inactive products stay in your history but can’t be added to a sale.
            </span>
        </span>
    </label>

    <div class="flex flex-wrap items-center gap-3 border-t border-slate-200 pt-5">
        <x-button type="submit" data-submit-button>{{ $submitLabel }}</x-button>
        <x-button :href="route('products.index')" variant="secondary">Cancel</x-button>
    </div>
</form>
