<?php

namespace App\Modules\Billing\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Modules\Billing\Services\BillingOverviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminSubscriptionsController extends Controller
{
    public function __construct(
        private readonly BillingOverviewService $billing,
    ) {}

    public function index(Request $request): View
    {
        $status = $request->string('status')->toString();
        $cycle = $request->string('billing_cycle')->toString();

        $query = Subscription::query()
            ->with(['plan:id,name,slug,target_persona', 'user:id,name,email,phone', 'organization:id,name,type'])
            ->orderByDesc('created_at');

        if (in_array($status, ['trialing', 'active', 'past_due', 'cancelled', 'expired'], true)) {
            $query->where('status', $status);
        }

        if (in_array($cycle, ['monthly', 'yearly'], true)) {
            $query->where('billing_cycle', $cycle);
        }

        return view('admin.subscriptions', [
            'plans' => $this->billing->getPlansWithStats(),
            'summary' => $this->billing->summaryMetrics(),
            'subscriptions' => $query->paginate(15)->withQueryString(),
            'filters' => [
                'status' => $status,
                'billing_cycle' => $cycle,
            ],
        ]);
    }

    public function updatePlan(Request $request, SubscriptionPlan $plan): RedirectResponse
    {
        $validated = $request->validate([
            'price_monthly_bdt' => ['nullable', 'numeric', 'min:0', 'max:500000'],
            'price_yearly_bdt' => ['nullable', 'numeric', 'min:0', 'max:5000000'],
            'max_listings' => ['nullable', 'integer', 'min:1'],
            'max_employees' => ['nullable', 'integer', 'min:1'],
            'monthly_ad_credits_bdt' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['required', Rule::in([0, 1, '0', '1', true, false])],
        ]);

        $attributes = [
            'is_active' => filter_var($validated['is_active'], FILTER_VALIDATE_BOOLEAN),
        ];

        foreach (['price_monthly_bdt', 'price_yearly_bdt', 'max_listings', 'max_employees', 'monthly_ad_credits_bdt'] as $field) {
            if (array_key_exists($field, $validated) && $validated[$field] !== null) {
                $attributes[$field] = $validated[$field];
            }
        }

        /** @var User $actor */
        $actor = $request->user();
        $this->billing->updatePlan($plan, $attributes, $actor, $request);

        return back()->with('success', "Subscription plan \"{$plan->name}\" updated.");
    }
}
