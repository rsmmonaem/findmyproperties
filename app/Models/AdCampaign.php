<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class AdCampaign extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = [
        'organization_id',
        'advertiser_user_id',
        'name',
        'ad_type',
        'billing_model',
        'budget_bdt',
        'spent_bdt',
        'daily_cap_bdt',
        'targeting_rules',
        'frequency_cap_per_user',
        'starts_at',
        'ends_at',
        'approval_status',
        'approved_by',
        'approved_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'budget_bdt' => 'decimal:2',
            'spent_bdt' => 'decimal:2',
            'daily_cap_bdt' => 'decimal:2',
            'targeting_rules' => 'array',
            'frequency_cap_per_user' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function advertiser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'advertiser_user_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function creatives(): HasMany
    {
        return $this->hasMany(AdCreative::class, 'campaign_id');
    }

    public function impressions(): HasMany
    {
        return $this->hasMany(AdImpression::class, 'campaign_id');
    }

    public function clicks(): HasMany
    {
        return $this->hasMany(AdClick::class, 'campaign_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('approval_status', 'approved')
            ->where('status', 'active')
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>=', now());
    }
}
