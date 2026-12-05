<?php

namespace App\Modules\SellerCrm\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePropertyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'category_id' => ['required', 'uuid', Rule::exists('property_categories', 'id')],
            'intent' => ['required', 'string', Rule::in(['sell', 'rent', 'lease'])],
            'title' => ['required', 'string', 'max:255'],
            'title_bn' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'description_bn' => ['nullable', 'string', 'max:10000'],
            'asking_price' => ['required', 'integer', 'min:0'],
            'negotiable' => ['nullable', 'boolean'],
            'price_per_sqft' => ['nullable', 'numeric', 'min:0'],
            'service_charge' => ['nullable', 'numeric', 'min:0'],
            'size_value' => ['required', 'numeric', 'gt:0'],
            'size_unit' => ['required', 'string', Rule::in(['sqft', 'katha', 'decimal', 'bigha', 'acre'])],
            'bedrooms' => ['nullable', 'integer', 'min:0', 'max:50'],
            'bathrooms' => ['nullable', 'integer', 'min:0', 'max:50'],
            'balconies' => ['nullable', 'integer', 'min:0', 'max:30'],
            'floor_number' => ['nullable', 'integer', 'min:-5', 'max:200'],
            'total_floors' => ['nullable', 'integer', 'min:1', 'max:200'],
            'parking_spaces' => ['nullable', 'integer', 'min:0', 'max:50'],
            'furnishing_status' => ['nullable', 'string', Rule::in(['unfurnished', 'semi_furnished', 'furnished'])],
            'construction_status' => ['nullable', 'string', Rule::in(['ready', 'under_construction', 'upcoming'])],
            'facing' => ['nullable', 'string', Rule::in(['north', 'south', 'east', 'west', 'north_east', 'north_west', 'south_east', 'south_west'])],
            'is_direct_owner' => ['nullable', 'boolean'],
            'is_rajuk_approved' => ['nullable', 'boolean'],
            'area_id' => ['required', 'uuid', Rule::exists('areas', 'id')],
            'locality_id' => ['nullable', 'uuid', Rule::exists('localities', 'id')],
            'road_no' => ['nullable', 'string', 'max:100'],
            'house_no' => ['nullable', 'string', 'max:100'],
            'block_sector' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:500'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'submission_action' => ['nullable', 'string', Rule::in(['draft', 'pending_review', 'published'])],
            'attributes' => ['nullable', 'array'],
            'attributes.*' => ['nullable', 'string', 'max:255'],
            'primary_photo' => ['nullable', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:20480'],
            'photos' => ['nullable', 'array', 'max:15'],
            'photos.*' => ['file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:20480'],
            'floor_plan' => ['nullable', 'file', 'mimetypes:image/jpeg,image/png,image/webp,application/pdf', 'max:20480'],
            'video_url' => ['nullable', 'url', 'max:500'],
            'media_url' => ['nullable', 'url', 'max:500'],
            'media_caption' => ['nullable', 'string', 'max:255'],
        ];
    }
}
