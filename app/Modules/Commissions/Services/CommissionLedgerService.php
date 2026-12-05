<?php

namespace App\Modules\Commissions\Services;

use App\Models\AuditLog;
use App\Models\CommissionAgreement;
use App\Models\CommissionLedger;
use App\Models\Deal;
use App\Models\PlatformNotification;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CommissionLedgerService
{
    /**
     * Create an append-only accrual entry in commission_ledger.
     */
    public function recordAccrual(
        Deal $deal,
        ?CommissionAgreement $agreement,
        User $agent,
        float $amount,
        string $notes,
        ?Request $request = null
    ): CommissionLedger {
        $entry = CommissionLedger::create([
            'deal_id' => $deal->id,
            'agreement_id' => $agreement?->id,
            'organization_id' => $deal->organization_id,
            'agent_user_id' => $agent->id,
            'entry_type' => 'accrual',
            'amount' => $amount,
            'currency' => $deal->currency ?? 'BDT',
            'status' => 'pending',
            'notes' => $notes,
            'created_at' => now(),
        ]);

        AuditLog::create([
            'actor_user_id' => $agent->id,
            'organization_id' => $deal->organization_id,
            'action' => 'commission_ledger.accrual_created',
            'auditable_type' => CommissionLedger::class,
            'auditable_id' => $entry->id,
            'new_values' => [
                'deal_code' => $deal->deal_code,
                'entry_type' => 'accrual',
                'amount' => $amount,
                'status' => 'pending',
            ],
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
        ]);

        return $entry;
    }

    /**
     * Create an append-only adjustment or refund entry (never mutating historical amount).
     */
    public function recordAdjustment(
        Deal $deal,
        User $actor,
        float $amount,
        string $entryType,
        string $notes,
        ?Request $request = null
    ): CommissionLedger {
        return CommissionLedger::create([
            'deal_id' => $deal->id,
            'agreement_id' => $deal->agreement_id,
            'organization_id' => $deal->organization_id,
            'agent_user_id' => $deal->agent_user_id,
            'entry_type' => in_array($entryType, ['adjustment', 'refund'], true) ? $entryType : 'adjustment',
            'amount' => $amount,
            'currency' => $deal->currency ?? 'BDT',
            'status' => 'pending',
            'notes' => $notes,
            'created_at' => now(),
        ]);
    }

    public function approveEntry(CommissionLedger $entry, User $approver, ?Request $request = null): CommissionLedger
    {
        return DB::transaction(function () use ($entry, $approver, $request): CommissionLedger {
            $oldStatus = $entry->status;

            // Only mutable workflow status fields are touched; immutable ledger columns remain intact.
            $entry->update([
                'status' => 'approved',
                'approved_by' => $approver->id,
                'approved_at' => now(),
            ]);

            AuditLog::create([
                'actor_user_id' => $approver->id,
                'organization_id' => $entry->organization_id,
                'action' => 'commission_ledger.approved',
                'auditable_type' => CommissionLedger::class,
                'auditable_id' => $entry->id,
                'old_values' => ['status' => $oldStatus],
                'new_values' => ['status' => 'approved', 'amount' => $entry->amount],
                'ip_address' => $request?->ip(),
                'user_agent' => $request?->userAgent(),
            ]);

            PlatformNotification::create([
                'type' => 'App\\Notifications\\CommissionApprovedNotification',
                'notifiable_type' => User::class,
                'notifiable_id' => $entry->agent_user_id,
                'organization_id' => $entry->organization_id,
                'channel' => 'in_app',
                'data' => [
                    'title' => 'Commission Approved: ৳'.number_format((float) $entry->amount),
                    'body' => 'Your commission entry for deal '.($entry->deal?->deal_code ?? '').' has been approved.',
                    'action_url' => route('agent.commissions.index'),
                ],
            ]);

            return $entry->fresh();
        });
    }

    /**
     * Record a payout by marking the accrual paid and appending an immutable payout ledger row.
     */
    public function recordPayout(
        CommissionLedger $accrualEntry,
        User $approver,
        string $payoutReference,
        ?string $notes,
        ?Request $request = null
    ): CommissionLedger {
        return DB::transaction(function () use ($accrualEntry, $approver, $payoutReference, $notes, $request): CommissionLedger {
            $accrualEntry->update([
                'status' => 'paid',
                'approved_by' => $accrualEntry->approved_by ?? $approver->id,
                'approved_at' => $accrualEntry->approved_at ?? now(),
                'paid_at' => now(),
                'payout_reference' => $payoutReference,
            ]);

            $payoutEntry = CommissionLedger::create([
                'deal_id' => $accrualEntry->deal_id,
                'agreement_id' => $accrualEntry->agreement_id,
                'organization_id' => $accrualEntry->organization_id,
                'agent_user_id' => $accrualEntry->agent_user_id,
                'entry_type' => 'payout',
                'amount' => $accrualEntry->amount,
                'currency' => $accrualEntry->currency,
                'status' => 'paid',
                'approved_by' => $approver->id,
                'approved_at' => now(),
                'paid_at' => now(),
                'payout_reference' => $payoutReference,
                'notes' => $notes ?: "Payout settled against accrual {$accrualEntry->id}.",
                'created_at' => now(),
            ]);

            AuditLog::create([
                'actor_user_id' => $approver->id,
                'organization_id' => $accrualEntry->organization_id,
                'action' => 'commission_ledger.paid',
                'auditable_type' => CommissionLedger::class,
                'auditable_id' => $payoutEntry->id,
                'new_values' => [
                    'payout_reference' => $payoutReference,
                    'amount' => $payoutEntry->amount,
                ],
                'ip_address' => $request?->ip(),
                'user_agent' => $request?->userAgent(),
            ]);

            PlatformNotification::create([
                'type' => 'App\\Notifications\\CommissionPaidNotification',
                'notifiable_type' => User::class,
                'notifiable_id' => $accrualEntry->agent_user_id,
                'organization_id' => $accrualEntry->organization_id,
                'channel' => 'in_app',
                'data' => [
                    'title' => 'Commission Paid: ৳'.number_format((float) $payoutEntry->amount),
                    'body' => "Payout reference {$payoutReference} has been recorded.",
                    'action_url' => route('agent.commissions.index'),
                ],
            ]);

            return $payoutEntry;
        });
    }
}
