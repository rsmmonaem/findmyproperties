<?php

namespace App\Modules\Personas\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SwitchPersonaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'persona' => ['required', 'string', Rule::in(['buyer', 'seller', 'agent'])],
        ];
    }
}
