<?php

namespace App\Modules\Deals\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDealRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'property_id' => ['required', 'uuid', Rule::exists('properties', 'id')],
            'agreement_id' => ['nullable', 'uuid', Rule::exists('commission_agreements', 'id')],
            'lead_id' => ['nullable', 'uuid', Rule::exists('leads', 'id')],
            'buyer_user_id' => ['nullable', 'uuid', Rule::exists('users', 'id')],
            'transaction_amount' => ['required', 'integer', 'gt:0'],
            'deal_type' => ['required', 'string', Rule::in(['sale', 'rent', 'lease'])],
            'status' => ['required', 'string', Rule::in(['open', 'negotiation', 'completed'])],
            'commission_type' => ['nullable', 'string', Rule::in(['percentage', 'fixed', 'tiered'])],
            'commission_rate_or_amount' => ['nullable', 'numeric', 'min:0'],
            'closing_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
