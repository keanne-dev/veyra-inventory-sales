<?php

namespace App\Http\Requests;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Support\CurrentBusiness;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Receiving a purchase from the counter screen.
 *
 * The form posts `items[<product id>][quantity]` and
 * `items[<product id>][cost]`. Untouched rows are dropped before validation,
 * exactly like the till: a blank quantity is not an error, but a submission
 * with no positive lines is.
 */
class PurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Purchase::class);
    }

    protected function prepareForValidation(): void
    {
        $items = [];

        foreach ((array) $this->input('items', []) as $productId => $line) {
            if (! is_array($line)) {
                continue;
            }

            $quantity = trim((string) ($line['quantity'] ?? ''));

            // A row is only part of the purchase when a positive quantity is typed.
            if ($quantity === '' || $quantity === '0') {
                continue;
            }

            $cost = trim((string) ($line['cost'] ?? ''));

            $items[(int) $productId] = [
                'quantity' => $quantity,
                'cost' => $cost,
                // The form speaks in pesos; validation and storage speak in centavos.
                'unit_cost_minor' => Money::toMinor($cost),
            ];
        }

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
        $businessId = app(CurrentBusiness::class)->id();

        // "0", "0.5" and "1250.00" are valid; "12.345" is not (too precise).
        $money = ['required', 'string', 'regex:/^\d{1,12}(\.\d{1,2})?$/'];

        return [
            'supplier_id' => [
                'required',
                'integer',
                Rule::exists('suppliers', 'id')->where(
                    fn ($query) => $query
                        ->where('business_id', $businessId)
                        ->where('is_active', true)
                        ->whereNull('deleted_at'),
                ),
            ],

            'items' => ['required', 'array', 'min:1'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'items.*.cost' => $money,
            'items.*.unit_cost_minor' => ['required', 'integer', 'min:0'],

            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'supplier_id.required' => 'Choose the supplier this stock came from.',
            'supplier_id.exists' => 'Choose an active supplier from your directory.',
            'items.required' => 'Add at least one product to this purchase.',
            'items.min' => 'Add at least one product to this purchase.',
            'items.*.quantity.integer' => 'Quantities must be whole numbers.',
            'items.*.quantity.min' => 'Quantities must be at least 1.',
            'items.*.quantity.max' => 'That quantity is too large for one purchase.',
            'items.*.cost.regex' => 'Enter a cost with at most two decimal places.',
        ];
    }

    public function attributes(): array
    {
        return [
            'supplier_id' => 'supplier',
            'items.*.quantity' => 'quantity',
            'items.*.cost' => 'unit cost',
        ];
    }

    /**
     * Confirm every posted product belongs to this business and is active.
     * The stock and cost writes happen under a lock in PurchaseRecorder.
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
                    "items.{$missingId}.quantity",
                    'This product is no longer available for receiving.',
                );
            }
        });
    }

    /**
     * The supplier, resolved through the tenant scope so another business's
     * supplier can never be attached to this purchase.
     */
    public function supplier(): Supplier
    {
        return Supplier::query()->findOrFail((int) $this->validated('supplier_id'));
    }

    /**
     * @return array<int, array{quantity: int, unit_cost_minor: int}>
     */
    public function lineData(): array
    {
        return collect($this->validated('items'))
            ->mapWithKeys(fn (array $line, $productId) => [
                (int) $productId => [
                    'quantity' => (int) $line['quantity'],
                    'unit_cost_minor' => (int) $line['unit_cost_minor'],
                ],
            ])
            ->all();
    }
}
