<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CommissionAgreement extends Model
{
    use HasUuids;

    protected $fillable = [
        'agreement_code',
        'relationship_id',
        'organization_id',
        'agent_user_id',
        'property_id',
        'agreement_type',
        'rate_or_amount',
        'currency',
        'starts_at',
        'ends_at',
        'status',
        'terms_summary',
        'signed_by_seller_id',
        'signed_at',
    ];

    protected function casts(): array
    {
        return [
            'rate_or_amount' => 'decimal:2',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'signed_at' => 'datetime',
        ];
    }

    public function relationship(): BelongsTo
    {
        return $this->belongsTo(SellerAgentRelationship::class, 'relationship_id');
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agent_user_id');
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function signedBySeller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'signed_by_seller_id');
    }

    public function deals(): HasMany
    {
        return $this->hasMany(Deal::class, 'agreement_id');
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(CommissionLedger::class, 'agreement_id');
    }
}
