<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Creating a business.
 *
 * `slug` is deliberately absent: it is generated from the name by the model,
 * so two businesses can share a display name without the user having to invent
 * a unique identifier.
 */
class BusinessRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Controller handles the "already has a business" case with a redirect;
        // any authenticated user may otherwise reach this request.
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('name')) {
            $this->merge(['name' => trim((string) $this->input('name'))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'currency' => ['required', 'string', Rule::in(array_keys(config('veyra.currencies')))],
            'timezone' => ['required', 'string', Rule::in(array_keys(config('veyra.timezones')))],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'business name',
        ];
    }
}
