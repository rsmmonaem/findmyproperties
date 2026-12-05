<?php

namespace App\Modules\NativeAds\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TrackAdImpressionRequest extends FormRequest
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
            'creative_id' => ['required', 'uuid', 'exists:ad_creatives,id'],
            'page_path' => ['nullable', 'string', 'max:255'],
        ];
    }
}
