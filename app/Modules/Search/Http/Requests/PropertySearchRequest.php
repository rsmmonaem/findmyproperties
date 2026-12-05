<?php

declare(strict_types=1);

namespace App\Modules\Search\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PropertySearchRequest extends FormRequest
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
            'q' => ['nullable', 'string', 'max:120'],
            'keyword' => ['nullable', 'string', 'max:120'],
            'intent' => ['nullable', 'string', 'max:30'],
            'mode' => ['nullable', 'string', 'max:30'],
            'division' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:120'],
            'area' => ['nullable', 'string', 'max:140'],
            'areas' => ['nullable'],
            'areas.*' => ['string', 'max:140'],
            'category' => ['nullable'],
            'budget' => ['nullable', 'string', 'max:40'],
            'min_price' => ['nullable', 'max:40'],
            'max_price' => ['nullable', 'max:40'],
            'min_size' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'max_size' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'beds' => ['nullable', 'string', 'max:20'],
            'beds_area' => ['nullable', 'string', 'max:30'],
            'construction_status' => ['nullable', 'string', 'max:30'],
            'posted_by' => ['nullable', 'array'],
            'posted_by.*' => ['string', 'max:30'],
            'amenities' => ['nullable', 'array'],
            'amenities.*' => ['string', 'max:40'],
            'verified_only' => ['nullable'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
            'radius_km' => ['nullable', 'integer', 'between:1,50'],
            'sort' => ['nullable', 'string', 'in:newest,price_asc,price_desc,verified_first,featured'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:6', 'max:36'],
        ];
    }
}
