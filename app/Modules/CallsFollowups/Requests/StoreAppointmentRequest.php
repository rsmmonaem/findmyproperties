<?php

namespace App\Modules\CallsFollowups\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'lead_id' => ['required', 'uuid', Rule::exists('leads', 'id')],
            'property_id' => ['nullable', 'uuid', Rule::exists('properties', 'id')],
            'assigned_employee_id' => ['nullable', 'uuid', Rule::exists('organization_members', 'id')],
            'type' => ['required', 'string', Rule::in(['property_visit', 'office_meeting', 'video_tour'])],
            'scheduled_at' => ['required', 'date'],
            'location' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
