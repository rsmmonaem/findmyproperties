<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PropertyAttribute extends Model
{
    use HasUuids;

    protected $fillable = [
        'property_id',
        'attribute_key',
        'attribute_value',
        'attribute_json',
    ];

    protected function casts(): array
    {
        return [
            'attribute_json' => 'array',
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }
}
