<?php

namespace App\Modules\Admin\Services;

use App\Models\BusinessTransaction;
use App\Models\FinancialLedgerEntry;
use App\Models\IdempotencyRecord;
use App\Models\TransactionReversal;
use App\Models\User;
use App\Modules\AuditSecurity\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TransactionGovernanceService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Atomically record a committed business transaction + double-entry ledger entries.
     *
     * @param  array<string, mixed>  $data
     */
    public function recordTransaction(array $data, ?User $actor = null, ?string $idempotencyKey = null): BusinessTransaction
    {
        if ($idempotencyKey) {
            $existing = IdempotencyRecord::where('idempotency_key', $idempotencyKey)->first();
            if ($existing && ! empty($existing->response_payload['transaction_id'])) {
                return BusinessTransaction::findOrFail($existing->response_payload['transaction_id']);
            }
        }

        return DB::transaction(function () use ($data, $actor, $idempotencyKey) {
            $tx = BusinessTransaction::create([
                'reference' => $data['reference'] ?? 'TXN-'.strtoupper(Str::random(10)),
                'transaction_type' => $data['transaction_type'],
                'source_module' => $data['source_module'],
                'user_id' => $data['user_id'] ?? null,
                'organization_id' => $data['organization_id'] ?? null,
                'deal_id' => $data['deal_id'] ?? null,
                'amount' => $data['amount'],
                'currency' => $data['currency'] ?? 'BDT',
                'direction' => $data['direction'] ?? 'credit',
                'status' => $data['status'] ?? 'succeeded',
                'initiated_by' => $actor?->id,
                'approved_by' => $data['approved_by'] ?? $actor?->id,
                'provider_reference' => $data['provider_reference'] ?? null,
                'reason' => $data['reason'] ?? null,
                'metadata' => $data['metadata'] ?? null,
                'transacted_at' => now(),
            ]);

            FinancialLedgerEntry::create([
                'business_transaction_id' => $tx->id,
                'account_code' => $data['debit_account'] ?? 'cash_clearing',
                'entry_type' => 'debit',
                'amount' => $tx->amount,
                'currency' => $tx->currency,
                'memo' => $tx->reason ?? $tx->transaction_type,
            ]);

            FinancialLedgerEntry::create([
                'business_transaction_id' => $tx->id,
                'account_code' => $data['credit_account'] ?? 'platform_revenue',
                'entry_type' => 'credit',
                'amount' => $tx->amount,
                'currency' => $tx->currency,
                'memo' => $tx->reason ?? $tx->transaction_type,
            ]);

            if ($idempotencyKey) {
                IdempotencyRecord::create([
                    'idempotency_key' => $idempotencyKey,
                    'scope' => 'business_transaction',
                    'user_id' => $actor?->id,
                    'response_payload' => ['transaction_id' => $tx->id],
                    'expires_at' => now()->addDays(7),
                ]);
            }

            return $tx;
        });
    }

    /**
     * Business-level reversal for a committed transaction (never deletes original transaction).
     */
    public function reverseTransaction(
        BusinessTransaction $original,
        string $reason,
        User $admin,
        ?Request $request = null,
    ): TransactionReversal {
        if (in_array($original->status, ['reversed', 'refunded', 'cancelled'], true) || $original->reversal_transaction_id !== null) {
            throw ValidationException::withMessages([
                'transaction' => 'This transaction has already been reversed or is ineligible for reversal.',
            ]);
        }

        if ($original->status !== 'succeeded') {
            throw ValidationException::withMessages([
                'transaction' => 'Only succeeded transactions can be reversed.',
            ]);
        }

        return DB::transaction(function () use ($original, $reason, $admin, $request) {
            // Re-check with row lock inside transaction to prevent duplicate concurrent reversals
            $locked = BusinessTransaction::where('id', $original->id)->lockForUpdate()->firstOrFail();
            if ($locked->reversal_transaction_id !== null || $locked->status === 'reversed') {
                throw ValidationException::withMessages([
                    'transaction' => 'Duplicate reversal prevented: transaction is already reversed.',
                ]);
            }

            $reversalTx = BusinessTransaction::create([
                'reference' => 'REV-'.$locked->reference,
                'transaction_type' => 'reversal',
                'source_module' => $locked->source_module,
                'user_id' => $locked->user_id,
                'organization_id' => $locked->organization_id,
                'deal_id' => $locked->deal_id,
                'amount' => $locked->amount,
                'currency' => $locked->currency,
                'direction' => $locked->direction === 'credit' ? 'debit' : 'credit',
                'status' => 'succeeded',
                'original_transaction_id' => $locked->id,
                'initiated_by' => $admin->id,
                'approved_by' => $admin->id,
                'reason' => $reason,
                'transacted_at' => now(),
            ]);

            // Compensating double-entry ledger entries (flip debit/credit)
            FinancialLedgerEntry::create([
                'business_transaction_id' => $reversalTx->id,
                'account_code' => 'platform_revenue',
                'entry_type' => 'debit',
                'amount' => $locked->amount,
                'currency' => $locked->currency,
                'memo' => "Reversal of {$locked->reference}: {$reason}",
            ]);

            FinancialLedgerEntry::create([
                'business_transaction_id' => $reversalTx->id,
                'account_code' => 'refund_reserve',
                'entry_type' => 'credit',
                'amount' => $locked->amount,
                'currency' => $locked->currency,
                'memo' => "Reversal of {$locked->reference}: {$reason}",
            ]);

            $locked->update([
                'status' => 'reversed',
                'reversal_transaction_id' => $reversalTx->id,
            ]);

            $reversal = TransactionReversal::create([
                'original_transaction_id' => $locked->id,
                'reversal_transaction_id' => $reversalTx->id,
                'amount' => $locked->amount,
                'reason' => $reason,
                'status' => 'completed',
                'requested_by' => $admin->id,
                'approved_by' => $admin->id,
                'approved_at' => now(),
            ]);

            $this->auditLogger->log(
                action: 'transaction.reversed',
                auditable: $locked,
                oldValues: ['status' => 'succeeded'],
                newValues: ['status' => 'reversed', 'reversal_transaction_id' => $reversalTx->id, 'reason' => $reason],
                organizationId: $locked->organization_id,
                actor: $admin,
                request: $request,
            );

            return $reversal;
        });
    }
}
