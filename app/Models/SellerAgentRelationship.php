<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SellerAgentRelationship extends Model
{
    use HasUuids;

    protected $fillable = [
        'organization_id',
        'agent_user_id',
        'status',
        'can_publish_listings',
        'can_receive_leads',
        'approved_by',
        'approved_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'can_publish_listings' => 'boolean',
            'can_receive_leads' => 'boolean',
            'approved_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agent_user_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function commissionAgreements(): HasMany
    {
        return $this->hasMany(CommissionAgreement::class, 'relationship_id');
    }
}
