<?php

namespace App\Modules\Leads\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReassignLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'assigned_employee_id' => ['required', 'uuid', Rule::exists('organization_members', 'id')],
            'reason' => ['nullable', 'string', 'max:500'],
        ];
    }
}
