<?php

namespace App\Modules\NativeAds\Requests;

use App\Modules\NativeAds\Services\NativeAdService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAdCampaignRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255'],
            'organization_id' => ['nullable', 'uuid', 'exists:organizations,id'],
            'ad_type' => ['required', 'string', Rule::in(NativeAdService::AD_TYPES)],
            'billing_model' => ['nullable', 'string', Rule::in(['fixed_slot', 'cpc', 'cpm'])],
            'budget_bdt' => ['required', 'numeric', 'min:500', 'max:10000000'],
            'daily_cap_bdt' => ['nullable', 'numeric', 'min:100', 'max:1000000'],
            'frequency_cap_per_user' => ['nullable', 'integer', 'min:1', 'max:50'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'targeting_rules' => ['nullable', 'array'],
            'placement_id' => ['required', 'uuid', 'exists:ad_placements,id'],
            'property_id' => ['nullable', 'uuid', 'exists:properties,id'],
            'headline' => ['required', 'string', 'max:255'],
            'subheadline' => ['nullable', 'string', 'max:500'],
            'badge_label' => ['nullable', 'string', Rule::in(['Sponsored', 'Featured', 'Promoted'])],
            'cta_text' => ['nullable', 'string', 'max:50'],
            'destination_url' => ['nullable', 'string', 'max:500'],
        ];
    }
}
