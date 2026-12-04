<?php

namespace App\Http\Requests;

use App\Models\Supplier;
use App\Support\CurrentBusiness;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * One request class for creating and editing a supplier.
 *
 * Contact details are user-typed and therefore messy. Trimming and lowercasing
 * happens once, before validation, so the stored value and the uniqueness
 * checks agree. The name uniqueness check includes soft-deleted suppliers,
 * matching the database's unique index.
 */
class SupplierRequest extends FormRequest
{
    public function authorize(): bool
    {
        $supplier = $this->route('supplier');

        return $supplier
            ? $this->user()->can('update', $supplier)
            : $this->user()->can('create', Supplier::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'contact_name' => $this->filled('contact_name') ? trim((string) $this->input('contact_name')) : null,
            'email' => $this->filled('email') ? Str::lower(trim((string) $this->input('email'))) : null,
            'phone' => $this->filled('phone') ? trim((string) $this->input('phone')) : null,
            'address' => $this->filled('address') ? trim((string) $this->input('address')) : null,
            'notes' => $this->filled('notes') ? trim((string) $this->input('notes')) : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $businessId = app(CurrentBusiness::class)->id();
        $supplier = $this->route('supplier');

        return [
            'name' => [
                'required',
                'string',
                'min:2',
                'max:140',
                Rule::unique('suppliers', 'name')
                    ->where('business_id', $businessId)
                    ->ignore($supplier?->getKey()),
            ],

            'contact_name' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'contact_name' => 'contact person',
        ];
    }

    /**
     * Only the columns the model accepts, with the checkbox coerced to a
     * boolean (an unchecked box is simply absent from the request).
     *
     * @return array<string, mixed>
     */
    public function supplierAttributes(): array
    {
        $validated = $this->validated();

        return [
            'name' => $validated['name'],
            'contact_name' => $validated['contact_name'] ?? null,
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'is_active' => $this->boolean('is_active'),
        ];
    }
}
