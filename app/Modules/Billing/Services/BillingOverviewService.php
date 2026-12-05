<?php

namespace App\Modules\Billing\Services;

use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Modules\AuditSecurity\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class BillingOverviewService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @return Collection<int, SubscriptionPlan>
     */
    public function getPlansWithStats(): Collection
    {
        return SubscriptionPlan::query()
            ->withCount([
                'subscriptions as active_subscriptions_count' => fn ($q) => $q->whereIn('status', ['active', 'trialing']),
            ])
            ->orderBy('sort_order')
            ->get();
    }

    /**
     * @return array<string, float|int>
     */
    public function summaryMetrics(): array
    {
        $activeSubscriptions = Subscription::query()
            ->whereIn('status', ['active', 'trialing'])
            ->get(['billing_cycle', 'amount_bdt']);

        $monthlyRecurring = $activeSubscriptions->sum(function (Subscription $sub): float {
            $amount = (float) $sub->amount_bdt;

            return $sub->billing_cycle === 'yearly' ? round($amount / 12, 2) : $amount;
        });

        return [
            'active_count' => $activeSubscriptions->count(),
            'past_due_count' => Subscription::query()->where('status', 'past_due')->count(),
            'mrr_bdt' => $monthlyRecurring,
        ];
    }

    /**
     * Update subscription plan activation or commercial pricing with audit trail.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function updatePlan(SubscriptionPlan $plan, array $attributes, User $actor, ?Request $request = null): SubscriptionPlan
    {
        $oldValues = $plan->only(['price_monthly_bdt', 'price_yearly_bdt', 'max_listings', 'max_employees', 'monthly_ad_credits_bdt', 'is_active']);

        $plan->update($attributes);

        $this->auditLogger->log(
            action: 'subscription_plan.updated',
            auditable: $plan,
            oldValues: $oldValues,
            newValues: $plan->only(['price_monthly_bdt', 'price_yearly_bdt', 'max_listings', 'max_employees', 'monthly_ad_credits_bdt', 'is_active']),
            actor: $actor,
            request: $request,
        );

        return $plan;
    }
}
