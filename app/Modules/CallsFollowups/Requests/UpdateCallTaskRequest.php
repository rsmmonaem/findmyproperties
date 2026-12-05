<?php

namespace App\Modules\CallsFollowups\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCallTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in(['scheduled', 'pending', 'completed', 'missed', 'cancelled'])],
            'outcome' => ['nullable', 'string', Rule::in(['interested', 'visit_booked', 'callback_requested', 'not_interested', 'no_answer', 'wrong_number', 'deal_closed'])],
            'duration_seconds' => ['nullable', 'integer', 'min:0', 'max:86400'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'next_action' => ['nullable', 'string', 'max:80'],
            'stage_id' => ['nullable', 'uuid', Rule::exists('crm_pipeline_stages', 'id')],
            'schedule_follow_up_at' => ['nullable', 'date'],
            'follow_up_channel' => ['nullable', 'string', Rule::in(['call', 'whatsapp', 'email', 'sms', 'in_person'])],
            'follow_up_title' => ['nullable', 'string', 'max:255'],
            'schedule_appointment_at' => ['nullable', 'date'],
            'appointment_type' => ['nullable', 'string', Rule::in(['property_visit', 'office_meeting', 'video_tour'])],
            'appointment_location' => ['nullable', 'string', 'max:255'],
        ];
    }
}
