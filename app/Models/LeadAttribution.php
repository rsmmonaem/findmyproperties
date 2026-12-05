<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeadAttribution extends Model
{
    use HasUuids;

    protected $fillable = [
        'lead_id',
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'utm_term',
        'utm_content',
        'landing_page',
        'referrer_url',
        'first_touch',
        'last_touch',
    ];

    protected function casts(): array
    {
        return [
            'first_touch' => 'array',
            'last_touch' => 'array',
        ];
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }
}
