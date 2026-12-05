<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class CommissionLedger extends Model
{
    use HasUuids;

    protected $table = 'commission_ledger';

    public $timestamps = false;

    protected $fillable = [
        'deal_id',
        'agreement_id',
        'organization_id',
        'agent_user_id',
        'entry_type',
        'amount',
        'currency',
        'status',
        'approved_by',
        'approved_at',
        'paid_at',
        'payout_reference',
        'notes',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'approved_at' => 'datetime',
            'paid_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $entry): void {
            if ($entry->created_at === null) {
                $entry->created_at = now();
            }
        });

        static::updating(function (self $entry): void {
            $immutable = ['deal_id', 'agreement_id', 'organization_id', 'agent_user_id', 'entry_type', 'amount', 'currency', 'created_at'];
            foreach ($immutable as $field) {
                if ($entry->isDirty($field)) {
                    throw new LogicException("CommissionLedger field [{$field}] is immutable; create an adjustment entry instead.");
                }
            }
        });

        static::deleting(function (): void {
            throw new LogicException('CommissionLedger entries are append-only and cannot be deleted.');
        });
    }

    public function deal(): BelongsTo
    {
        return $this->belongsTo(Deal::class);
    }

    public function agreement(): BelongsTo
    {
        return $this->belongsTo(CommissionAgreement::class, 'agreement_id');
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
}
