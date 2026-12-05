<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GtmConfiguration extends Model
{
    use HasUuids;

    protected $fillable = [
        'environment',
        'is_enabled',
        'container_id',
        'domain_mapping',
        'consent_required',
        'approved_events',
        'version',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'consent_required' => 'boolean',
            'approved_events' => 'array',
        ];
    }

    public function versions(): HasMany
    {
        return $this->hasMany(GtmConfigurationVersion::class)->orderByDesc('version');
    }
}
