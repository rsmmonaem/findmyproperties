<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubscriptionPlan extends Model
{
    use HasUuids;

    protected $fillable = [
        'name',
        'slug',
        'target_persona',
        'price_monthly_bdt',
        'price_yearly_bdt',
        'max_listings',
        'max_employees',
        'monthly_ad_credits_bdt',
        'features_json',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price_monthly_bdt' => 'decimal:2',
            'price_yearly_bdt' => 'decimal:2',
            'max_listings' => 'integer',
            'max_employees' => 'integer',
            'monthly_ad_credits_bdt' => 'integer',
            'features_json' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class, 'plan_id');
    }
}
