<?php

namespace App\Http\Requests;

use App\Models\Product;
use App\Models\Sale;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Recording a sale from the till screen.
 *
 * The form posts `items[<product id>] = quantity`, with blanks left for products
 * that were not sold. Blanks and zeroes are dropped before validation so an
 * untouched row is not an error, while a genuine "no products" submission
 * still fails with one clear message.
 */
class SaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Sale::class);
    }

    protected function prepareForValidation(): void
    {
        $items = collect((array) $this->input('items', []))
            ->map(fn ($quantity) => trim((string) $quantity))
            ->reject(fn (string $quantity) => $quantity === '' || $quantity === '0')
            ->all();

        $this->merge([
            'items' => $items,
            'note' => $this->has('note') ? trim((string) $this->input('note')) : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*' => ['required', 'integer', 'min:1', 'max:100000'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Add at least one product to the sale.',
            'items.min' => 'Add at least one product to the sale.',
            'items.*.integer' => 'Quantities must be whole numbers.',
            'items.*.min' => 'Quantities must be at least 1.',
            'items.*.max' => 'That quantity is too large for one sale.',
        ];
    }

    public function attributes(): array
    {
        return [
            'items.*' => 'quantity',
        ];
    }

    /**
     * Confirm every posted product belongs to this business and is sellable.
     * The stock itself is checked under a lock by SaleRecorder.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $ids = array_keys((array) $this->input('items', []));

            if ($ids === []) {
                return;
            }

            $available = Product::query()
                ->whereIn('id', $ids)
                ->where('is_active', true)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            foreach (array_diff(array_map('intval', $ids), $available) as $missingId) {
                $validator->errors()->add(
                    "items.{$missingId}",
                    'This product is no longer available for sale.',
                );
            }
        });
    }

    /**
     * @return array<int, int>
     */
    public function itemQuantities(): array
    {
        return array_map('intval', (array) ($this->validated()['items'] ?? []));
    }
}
