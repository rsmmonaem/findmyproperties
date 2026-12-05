<?php

namespace App\Modules\AgentCustomers\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAgentCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'customer_type' => ['required', 'string', Rule::in(['buyer', 'seller', 'investor'])],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'budget_min' => ['nullable', 'integer', 'min:0'],
            'budget_max' => ['nullable', 'integer', 'min:0'],
            'preferred_area_id' => ['nullable', 'uuid', Rule::exists('areas', 'id')],
            'requirements_notes' => ['nullable', 'string', 'max:4000'],
            'is_shared_with_seller' => ['nullable', 'boolean'],
            'status' => ['nullable', 'string', Rule::in(['active', 'matched', 'closed', 'inactive'])],
        ];
    }
}
