<?php

namespace App\Modules\BuyerRequirements\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBuyerRequirementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'category_id' => ['nullable', 'uuid', Rule::exists('property_categories', 'id')],
            'area_id' => ['nullable', 'uuid', Rule::exists('areas', 'id')],
            'district_id' => ['nullable', 'uuid', Rule::exists('districts', 'id')],
            'intent' => ['required', 'string', Rule::in(['buy', 'rent'])],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:4000'],
            'budget_min' => ['nullable', 'integer', 'min:0'],
            'budget_max' => ['required', 'integer', 'gt:0'],
            'min_size_sqft' => ['nullable', 'numeric', 'min:0'],
            'max_size_sqft' => ['nullable', 'numeric', 'min:0'],
            'min_bedrooms' => ['nullable', 'integer', 'min:0', 'max:30'],
            'min_bathrooms' => ['nullable', 'integer', 'min:0', 'max:30'],
            'preferred_facing' => ['nullable', 'string', Rule::in(['north', 'south', 'east', 'west', 'north_east', 'north_west', 'south_east', 'south_west'])],
            'payment_method' => ['nullable', 'string', Rule::in(['cash', 'loan', 'cash_or_loan'])],
            'urgency' => ['nullable', 'string', Rule::in(['immediate', 'within_1_month', 'within_3_months', 'normal', 'urgent'])],
            'privacy_level' => ['nullable', 'string', Rule::in(['anonymized_public', 'agents_only', 'verified_sellers'])],
        ];
    }
}
