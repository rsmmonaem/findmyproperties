<?php

namespace App\Modules\Admin\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ModerateListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_platform_admin === true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'action' => ['required', 'string', Rule::in(['approve', 'reject', 'pause', 'verify', 'archive'])],
            'reason' => ['nullable', 'string', 'max:1000'],
            'verification_status' => ['nullable', 'string', Rule::in(['pending', 'verified', 'rejected'])],
            'is_featured' => ['nullable', 'boolean'],
        ];
    }
}
