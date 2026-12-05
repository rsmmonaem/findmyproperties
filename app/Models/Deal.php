<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Deal extends Model
{
    use HasUuids;

    protected $fillable = [
        'deal_code',
        'property_id',
        'organization_id',
        'buyer_user_id',
        'agent_user_id',
        'lead_id',
        'agreement_id',
        'transaction_amount',
        'currency',
        'deal_type',
        'status',
        'closing_notes',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'transaction_amount' => 'integer',
            'closed_at' => 'datetime',
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_user_id');
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agent_user_id');
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function agreement(): BelongsTo
    {
        return $this->belongsTo(CommissionAgreement::class, 'agreement_id');
    }

    public function commissionLedgerEntries(): HasMany
    {
        return $this->hasMany(CommissionLedger::class)->orderBy('created_at');
    }
}
