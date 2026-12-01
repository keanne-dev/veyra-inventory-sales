<?php

namespace App\Http\Requests;

use App\Support\CurrentBusiness;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * One request class for both create and update.
 *
 * The form speaks in pesos ("1250.00"); the database speaks in minor units
 * (125000). `prepareForValidation()` performs that conversion once, up front,
 * so validation rules and the controller both deal with integers.
 */
class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        $product = $this->route('product');

        return $product
            ? $this->user()->can('update', $product)
            : $this->user()->can('create', \App\Models\Product::class);
    }

    protected function prepareForValidation(): void
    {
        /*
         * SKUs are identifiers: trim, collapse inner whitespace, uppercase.
         * Doing it here means the unique check and the stored value agree
         * ("abc 1" and "ABC 1" cannot both exist).
         */
        if ($this->has('sku')) {
            $this->merge([
                'sku' => strtoupper(preg_replace('/\s+/', ' ', trim((string) $this->input('sku')))),
            ]);
        }

        foreach (['price', 'cost'] as $field) {
            if ($this->has($field)) {
                $this->merge(["{$field}_minor" => Money::toMinor((string) $this->input($field))]);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $businessId = app(CurrentBusiness::class)->id();
        $product = $this->route('product');

        // "0", "0.5" and "1250.00" are valid; "12.345" is not (too precise).
        $money = ['required', 'string', 'regex:/^\d{1,12}(\.\d{1,2})?$/'];

        return [
            'name' => ['required', 'string', 'min:2', 'max:140'],

            'sku' => [
                'required',
                'string',
                'max:60',
                /*
                 * Uniqueness includes soft-deleted products, because the
                 * database's unique index does too. SKUs are permanent
                 * identifiers: reusing one would make old receipts ambiguous.
                 */
                Rule::unique('products', 'sku')
                    ->where('business_id', $businessId)
                    ->ignore($product?->getKey()),
            ],

            'barcode' => ['nullable', 'string', 'max:64'],

            'category_id' => [
                'nullable',
                'integer',
                // Categories from another business must not be attachable.
                Rule::exists('categories', 'id')->where('business_id', $businessId),
            ],

            'description' => ['nullable', 'string', 'max:2000'],

            'price' => $money,
            'cost' => $money,

            'price_minor' => ['required', 'integer', 'min:0'],
            'cost_minor' => ['required', 'integer', 'min:0'],

            'reorder_level' => ['required', 'integer', 'min:0', 'max:1000000'],

            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'category_id' => 'category',
            'price' => 'selling price',
            'cost' => 'cost price',
            'reorder_level' => 'reorder level',
        ];
    }

    /**
     * Only the columns the product model accepts, with the checkbox coerced
     * to a boolean (unchecked boxes are simply absent from the request).
     *
     * @return array<string, mixed>
     */
    public function productAttributes(): array
    {
        $validated = $this->validated();

        return [
            'name' => $validated['name'],
            'sku' => $validated['sku'],
            'barcode' => $validated['barcode'] ?? null,
            'category_id' => $validated['category_id'] ?? null,
            'description' => $validated['description'] ?? null,
            'price_minor' => $validated['price_minor'],
            'cost_minor' => $validated['cost_minor'],
            'reorder_level' => $validated['reorder_level'],
            'is_active' => $this->boolean('is_active'),
        ];
    }
}
