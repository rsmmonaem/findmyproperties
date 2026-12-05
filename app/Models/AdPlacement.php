<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdPlacement extends Model
{
    use HasUuids;

    protected $fillable = [
        'key',
        'name',
        'ad_type',
        'description',
        'max_slots',
        'daily_base_price_bdt',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'max_slots' => 'integer',
            'daily_base_price_bdt' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function creatives(): HasMany
    {
        return $this->hasMany(AdCreative::class, 'placement_id');
    }
}
