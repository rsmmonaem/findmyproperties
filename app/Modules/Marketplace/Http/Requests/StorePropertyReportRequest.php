<?php

declare(strict_types=1);

namespace App\Modules\Marketplace\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePropertyReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reason' => [
                'required',
                'string',
                'in:fake_listing,incorrect_price,already_sold,duplicate_listing,misleading_photos,spam_scam,other',
            ],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
