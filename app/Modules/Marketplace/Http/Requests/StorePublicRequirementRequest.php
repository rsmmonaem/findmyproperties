<?php

declare(strict_types=1);

namespace App\Modules\Marketplace\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePublicRequirementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:6', 'max:255'],
            'intent' => ['required', 'string', 'in:buy,rent'],
            'category_id' => ['nullable', 'uuid', 'exists:property_categories,id'],
            'area_id' => ['nullable', 'uuid', 'exists:areas,id'],
            'budget_min' => ['nullable', 'integer', 'min:0'],
            'budget_max' => array_filter([
                'required',
                'integer',
                'min:1000',
                Rule::when($this->filled('budget_min'), ['gte:budget_min']),
            ]),
            'min_size_sqft' => ['nullable', 'numeric', 'min:50', 'max:500000'],
            'max_size_sqft' => ['nullable', 'numeric', 'min:50', 'max:500000'],
            'min_bedrooms' => ['nullable', 'integer', 'min:1', 'max:20'],
            'min_bathrooms' => ['nullable', 'integer', 'min:1', 'max:20'],
            'preferred_facing' => ['nullable', 'string', 'in:north,south,east,west,north_east,south_east,north_west,south_west'],
            'payment_method' => ['nullable', 'string', 'in:cash,loan,cash_or_loan,installment'],
            'urgency' => ['nullable', 'string', 'in:urgent,within_1_month,within_3_months,normal'],
            'privacy_level' => ['nullable', 'string', 'in:anonymized_public,verified_sellers,agents_only'],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('budget_min')) {
            $this->merge(['budget_min' => null]);
        }
    }
}
