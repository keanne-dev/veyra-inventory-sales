<?php

namespace App\Http\Requests;

use App\Support\CurrentBusiness;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', \App\Models\Category::class);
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
        // Names are unique per business: two shops may both have "Beverages".
        return [
            'name' => [
                'required',
                'string',
                'min:2',
                'max:80',
                Rule::unique('categories', 'name')
                    ->where('business_id', app(CurrentBusiness::class)->id()),
            ],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }
}
