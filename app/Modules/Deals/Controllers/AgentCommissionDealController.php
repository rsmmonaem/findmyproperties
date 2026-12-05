<?php

namespace App\Modules\Deals\Controllers;

use App\Http\Controllers\Controller;
use App\Models\CommissionAgreement;
use App\Models\CommissionLedger;
use App\Models\Deal;
use App\Models\Property;
use App\Modules\Deals\Requests\StoreDealRequest;
use App\Modules\Deals\Services\DealService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AgentCommissionDealController extends Controller
{
    public function __construct(
        private readonly DealService $dealService,
    ) {}

    public function index(Request $request): View
    {
        $agent = $request->user();

        $deals = Deal::query()
            ->where('agent_user_id', $agent->id)
            ->with(['property.area', 'organization', 'agreement', 'commissionLedgerEntries'])
            ->latest()
            ->get();

        $ledgerEntries = CommissionLedger::query()
            ->where('agent_user_id', $agent->id)
            ->with(['deal.property', 'organization', 'agreement', 'approver'])
            ->orderByDesc('created_at')
            ->paginate(15);

        $agreements = CommissionAgreement::query()
            ->where('agent_user_id', $agent->id)
            ->where('status', 'active')
            ->with(['organization', 'property'])
            ->get();

        $properties = Property::published()
            ->with(['organization', 'area'])
            ->orderBy('title')
            ->get(['id', 'reference_code', 'title', 'asking_price', 'organization_id', 'area_id']);

        $summary = [
            'deal_volume_bdt' => (int) $deals->where('status', 'completed')->sum('transaction_amount'),
            'total_accrued_bdt' => (float) CommissionLedger::where('agent_user_id', $agent->id)->where('entry_type', 'accrual')->sum('amount'),
            'pending_bdt' => (float) CommissionLedger::where('agent_user_id', $agent->id)->where('entry_type', 'accrual')->where('status', 'pending')->sum('amount'),
            'approved_bdt' => (float) CommissionLedger::where('agent_user_id', $agent->id)->where('entry_type', 'accrual')->where('status', 'approved')->sum('amount'),
            'paid_bdt' => (float) CommissionLedger::where('agent_user_id', $agent->id)->where('entry_type', 'payout')->where('status', 'paid')->sum('amount'),
        ];

        return view('agent.commissions.index', [
            'deals' => $deals,
            'ledgerEntries' => $ledgerEntries,
            'agreements' => $agreements,
            'properties' => $properties,
            'summary' => $summary,
        ]);
    }

    public function storeDeal(StoreDealRequest $request): RedirectResponse
    {
        $deal = $this->dealService->createDeal(
            $request->user(),
            $request->validated(),
            $request
        );

        return redirect()->route('agent.commissions.index')
            ->with('status', "Deal {$deal->deal_code} created with append-only commission accrual entry.");
    }

    public function updateDealStatus(Request $request, Deal $deal): RedirectResponse
    {
        Gate::authorize('update', $deal);

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(['open', 'negotiation', 'completed', 'cancelled'])],
            'closing_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $wasCompleted = $deal->status === 'completed';

        $deal->update([
            'status' => $validated['status'],
            'closing_notes' => $validated['closing_notes'] ?? $deal->closing_notes,
            'closed_at' => $validated['status'] === 'completed' ? ($deal->closed_at ?? now()) : $deal->closed_at,
        ]);

        if (! $wasCompleted && $validated['status'] === 'completed' && $deal->agent?->agentProfile) {
            $deal->agent->agentProfile->increment('deals_closed_count');
        }

        return back()->with('status', "Deal {$deal->deal_code} updated to ".ucfirst($validated['status']).'.');
    }
}
