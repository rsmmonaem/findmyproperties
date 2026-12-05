<?php

namespace App\Modules\Leads\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLeadStageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'stage_id' => ['required', 'uuid', Rule::exists('crm_pipeline_stages', 'id')],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
