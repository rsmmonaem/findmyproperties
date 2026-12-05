<?php

namespace App\Modules\Analytics\Requests;

use App\Modules\Analytics\Support\AnalyticsEventDictionary;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAnalyticsEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'event_name' => ['required', 'string', Rule::in(AnalyticsEventDictionary::ALLOWED_EVENTS)],
            'active_persona' => ['nullable', 'string', Rule::in(['buyer', 'seller', 'agent'])],
            'route_name' => ['nullable', 'string', 'max:120'],
            'utm_source' => ['nullable', 'string', 'max:100'],
            'utm_medium' => ['nullable', 'string', 'max:100'],
            'utm_campaign' => ['nullable', 'string', 'max:100'],
            'division_slug' => ['nullable', 'string', 'max:80'],
            'district_slug' => ['nullable', 'string', 'max:80'],
            'session_id' => ['nullable', 'string', 'max:100'],
            'properties' => ['nullable', 'array'],
        ];
    }
}
