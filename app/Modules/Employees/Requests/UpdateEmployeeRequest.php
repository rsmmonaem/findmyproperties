<?php

namespace App\Modules\Employees\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'role_id' => ['required', 'uuid', Rule::exists('organization_roles', 'id')],
            'job_title' => ['nullable', 'string', 'max:80'],
            'status' => ['required', 'string', Rule::in(['active', 'invited', 'deactivated'])],
            'receives_round_robin_leads' => ['nullable', 'boolean'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['boolean'],
        ];
    }
}
