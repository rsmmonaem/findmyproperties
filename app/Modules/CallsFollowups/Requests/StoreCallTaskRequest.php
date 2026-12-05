<?php

namespace App\Modules\CallsFollowups\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCallTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'lead_id' => ['required', 'uuid', Rule::exists('leads', 'id')],
            'assigned_employee_id' => ['nullable', 'uuid', Rule::exists('organization_members', 'id')],
            'scheduled_at' => ['required', 'date'],
            'status' => ['nullable', 'string', Rule::in(['scheduled', 'pending'])],
            'notes' => ['nullable', 'string', 'max:2000'],
            'next_action' => ['nullable', 'string', 'max:80'],
        ];
    }
}
