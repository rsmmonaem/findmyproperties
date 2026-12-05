<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgentProfile extends Model
{
    use HasUuids;

    protected $fillable = [
        'user_id',
        'primary_district_id',
        'agency_name',
        'license_number',
        'years_experience',
        'service_area_ids',
        'specializations',
        'bio',
        'verification_status',
        'rating_avg',
        'deals_closed_count',
        'is_featured',
    ];

    protected function casts(): array
    {
        return [
            'years_experience' => 'integer',
            'service_area_ids' => 'array',
            'specializations' => 'array',
            'rating_avg' => 'decimal:2',
            'deals_closed_count' => 'integer',
            'is_featured' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function primaryDistrict(): BelongsTo
    {
        return $this->belongsTo(District::class, 'primary_district_id');
    }
}
