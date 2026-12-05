<?php

namespace App\Modules\AiAssistant\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AiSuggestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', 'string', Rule::in(['lead_summary', 'lead_priority', 'listing_quality'])],
            'lead_id' => ['required_if:type,lead_summary,lead_priority', 'nullable', 'uuid', 'exists:leads,id'],
            'property_id' => ['required_if:type,listing_quality', 'nullable', 'uuid', 'exists:properties,id'],
            'context' => ['nullable', 'array'],
        ];
    }
}
