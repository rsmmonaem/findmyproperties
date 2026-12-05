<?php

namespace App\Modules\Leads\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'property_id' => ['nullable', 'uuid', Rule::exists('properties', 'id')],
            'assigned_employee_id' => ['nullable', 'uuid', Rule::exists('organization_members', 'id')],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:30'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'message' => ['nullable', 'string', 'max:4000'],
            'preferred_contact' => ['nullable', 'string', Rule::in(['phone', 'whatsapp', 'email'])],
            'source' => ['nullable', 'string', Rule::in(['property_enquiry', 'callback_request', 'walk_in', 'phone_inbound', 'agent_referral', 'ad_campaign'])],
            'priority' => ['nullable', 'string', Rule::in(['low', 'medium', 'high', 'urgent'])],
            'estimated_budget' => ['nullable', 'integer', 'min:0'],
            'stage_id' => ['nullable', 'uuid', Rule::exists('crm_pipeline_stages', 'id')],
        ];
    }
}
