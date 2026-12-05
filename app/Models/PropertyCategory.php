<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PropertyCategory extends Model
{
    use HasUuids;

    protected $fillable = [
        'parent_id',
        'group_type',
        'name_en',
        'name_bn',
        'slug',
        'icon',
        'attribute_schema',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'attribute_schema' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class, 'category_id');
    }

    public function buyerRequirements(): HasMany
    {
        return $this->hasMany(BuyerRequirement::class, 'category_id');
    }
}
