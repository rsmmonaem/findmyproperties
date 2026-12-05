<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransactionReversal extends Model
{
    use HasUuids;

    protected $fillable = [
        'original_transaction_id',
        'reversal_transaction_id',
        'amount',
        'reason',
        'status',
        'requested_by',
        'approved_by',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'approved_at' => 'datetime',
        ];
    }

    public function originalTransaction(): BelongsTo
    {
        return $this->belongsTo(BusinessTransaction::class, 'original_transaction_id');
    }

    public function reversalTransaction(): BelongsTo
    {
        return $this->belongsTo(BusinessTransaction::class, 'reversal_transaction_id');
    }
}
