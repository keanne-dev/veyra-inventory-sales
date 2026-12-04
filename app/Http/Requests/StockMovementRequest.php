<?php

namespace App\Http\Requests;

use App\Enums\StockMovementType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Recording a stock movement from the product screen.
 *
 * The form speaks in human terms ("receive", "remove") and positive
 * quantities; this class turns that into the signed delta the ledger stores.
 */
class StockMovementRequest extends FormRequest
{
    public function authorize(): bool
    {
        $product = $this->route('product');

        // Recording stock is catalogue work: manager and above.
        return $product !== null && $this->user()->can('update', $product);
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('note')) {
            $this->merge(['note' => trim((string) $this->input('note'))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'action' => ['required', 'string', Rule::in(['receive', 'remove'])],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [
            'action' => 'stock action',
            'quantity' => 'quantity',
        ];
    }

    /**
     * Negative when removing stock, positive when receiving it.
     */
    public function delta(): int
    {
        return $this->input('action') === 'remove'
            ? -$this->integer('quantity')
            : $this->integer('quantity');
    }

    /**
     * Receiving is a receipt; removing stock is an adjustment (damage,
     * shrinkage, stock-take). Sales use their own type once that feature lands.
     */
    public function movementType(): StockMovementType
    {
        return $this->input('action') === 'remove'
            ? StockMovementType::Adjustment
            : StockMovementType::Receipt;
    }
}
