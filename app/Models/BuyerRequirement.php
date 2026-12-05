<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BuyerRequirement extends Model
{
    use HasUuids;

    protected $fillable = [
        'reference_code',
        'user_id',
        'category_id',
        'area_id',
        'district_id',
        'intent',
        'title',
        'description',
        'budget_min',
        'budget_max',
        'min_size_sqft',
        'max_size_sqft',
        'min_bedrooms',
        'min_bathrooms',
        'preferred_facing',
        'payment_method',
        'urgency',
        'privacy_level',
        'status',
        'needed_by',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'budget_min' => 'integer',
            'budget_max' => 'integer',
            'min_size_sqft' => 'decimal:2',
            'max_size_sqft' => 'decimal:2',
            'min_bedrooms' => 'integer',
            'min_bathrooms' => 'integer',
            'needed_by' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(PropertyCategory::class, 'category_id');
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }
}
