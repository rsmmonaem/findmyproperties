<?php

namespace App\Modules\Deals\Services;

use App\Models\AuditLog;
use App\Models\CommissionAgreement;
use App\Models\Deal;
use App\Models\Lead;
use App\Models\PlatformNotification;
use App\Models\Property;
use App\Models\User;
use App\Modules\Commissions\Services\CommissionCalculationService;
use App\Modules\Commissions\Services\CommissionLedgerService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DealService
{
    public function __construct(
        private readonly CommissionCalculationService $calculationService,
        private readonly CommissionLedgerService $ledgerService,
    ) {}

    /**
     * Create a Deal and append an immutable accrual entry to CommissionLedger.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws AuthorizationException
     */
    public function createDeal(User $agent, array $data, ?Request $request = null): Deal
    {
        return DB::transaction(function () use ($agent, $data, $request): Deal {
            $property = Property::with('organization')->findOrFail($data['property_id']);
            $organizationId = $property->organization_id;

            $agreement = null;
            if (! empty($data['agreement_id'])) {
                $agreement = CommissionAgreement::query()
                    ->where('id', $data['agreement_id'])
                    ->where('agent_user_id', $agent->id)
                    ->where('organization_id', $organizationId)
                    ->first();

                if (! $agreement) {
                    throw new AuthorizationException('Selected commission agreement is invalid for this agent or property.');
                }

                if ($agreement->property_id !== null && $agreement->property_id !== $property->id) {
                    throw new AuthorizationException('Selected commission agreement is restricted to a different property.');
                }
            } else {
                $agreement = CommissionAgreement::query()
                    ->where('agent_user_id', $agent->id)
                    ->where('organization_id', $organizationId)
                    ->where('status', 'active')
                    ->where(fn ($q) => $q->where('property_id', $property->id)->orWhereNull('property_id'))
                    ->get()
                    ->sortBy(fn (CommissionAgreement $a) => $a->property_id !== null ? 0 : 1)
                    ->first();
            }

            if (! empty($data['lead_id'])) {
                $lead = Lead::forOrganization($organizationId)->find($data['lead_id']);
                if (! $lead) {
                    throw new AuthorizationException('Selected lead does not belong to the property organization.');
                }
            }

            do {
                $dealCode = 'DEAL-'.now()->format('Y').'-'.strtoupper(Str::random(4));
            } while (Deal::where('deal_code', $dealCode)->exists());

            $transactionAmount = (int) $data['transaction_amount'];
            $status = $data['status'];

            $deal = Deal::create([
                'deal_code' => $dealCode,
                'property_id' => $property->id,
                'organization_id' => $organizationId,
                'buyer_user_id' => $data['buyer_user_id'] ?? null,
                'agent_user_id' => $agent->id,
                'lead_id' => $data['lead_id'] ?? null,
                'agreement_id' => $agreement?->id,
                'transaction_amount' => $transactionAmount,
                'currency' => 'BDT',
                'deal_type' => $data['deal_type'],
                'status' => $status,
                'closing_notes' => $data['closing_notes'] ?? null,
                'closed_at' => $status === 'completed' ? now() : null,
            ]);

            $calc = $this->calculationService->calculate(
                $transactionAmount,
                $agreement,
                $data['commission_type'] ?? 'percentage',
                (float) ($data['commission_rate_or_amount'] ?? 1.00)
            );

            $ledgerNotes = sprintf(
                '%s (%s) on %s.',
                $calc['formula_summary'],
                $agreement ? "Agreement {$agreement->agreement_code}" : 'Standard Brokerage Rate',
                $deal->deal_code
            );

            $this->ledgerService->recordAccrual(
                $deal,
                $agreement,
                $agent,
                $calc['amount'],
                $ledgerNotes,
                $request
            );

            if ($status === 'completed' && $agent->agentProfile) {
                $agent->agentProfile->increment('deals_closed_count');
            }

            AuditLog::create([
                'actor_user_id' => $agent->id,
                'organization_id' => $organizationId,
                'action' => 'deal.created',
                'auditable_type' => Deal::class,
                'auditable_id' => $deal->id,
                'new_values' => [
                    'deal_code' => $deal->deal_code,
                    'transaction_amount' => $transactionAmount,
                    'commission_accrued' => $calc['amount'],
                    'status' => $status,
                ],
                'ip_address' => $request?->ip(),
                'user_agent' => $request?->userAgent(),
            ]);

            if ($property->organization) {
                PlatformNotification::create([
                    'type' => 'App\\Notifications\\DealSubmittedNotification',
                    'notifiable_type' => User::class,
                    'notifiable_id' => $property->organization->owner_user_id,
                    'organization_id' => $organizationId,
                    'channel' => 'in_app',
                    'data' => [
                        'title' => "New Broker Deal: {$deal->deal_code}",
                        'body' => "{$agent->name} submitted a ৳".number_format($transactionAmount)." deal (Accrual: ৳".number_format($calc['amount']).').',
                        'action_url' => route('crm.commissions.index'),
                    ],
                ]);
            }

            return $deal->fresh(['property', 'organization', 'agreement', 'commissionLedgerEntries']);
        });
    }
}
