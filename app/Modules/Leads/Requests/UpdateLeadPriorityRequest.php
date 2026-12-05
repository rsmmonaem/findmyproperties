<?php

namespace App\Modules\Leads\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLeadPriorityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'priority' => ['required', 'string', Rule::in(['low', 'medium', 'high', 'urgent'])],
        ];
    }
}
