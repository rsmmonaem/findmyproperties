<?php

namespace App\Modules\SellerCrm\Controllers;

use App\Http\Controllers\Controller;
use App\Models\CommissionAgreement;
use App\Models\CommissionLedger;
use App\Modules\Commissions\Services\CommissionLedgerService;
use App\Modules\Organizations\Support\HasTenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SellerCommissionController extends Controller
{
    use HasTenantContext;

    public function __construct(
        private readonly CommissionLedgerService $ledgerService,
    ) {}

    public function index(Request $request): View
    {
        $organization = $this->tenantOrganization($request);
        $member = $this->tenantMember($request);

        Gate::authorize('viewReports', $organization);

        $agreements = CommissionAgreement::query()
            ->where('organization_id', $organization->id)
            ->with(['agent.agentProfile', 'property', 'signedBySeller'])
            ->latest()
            ->get();

        $ledgerEntries = CommissionLedger::query()
            ->where('organization_id', $organization->id)
            ->with(['deal.property', 'agent', 'agreement', 'approver'])
            ->orderByDesc('created_at')
            ->paginate(15);

        $summary = [
            'pending_bdt' => (float) CommissionLedger::where('organization_id', $organization->id)->where('status', 'pending')->sum('amount'),
            'approved_bdt' => (float) CommissionLedger::where('organization_id', $organization->id)->where('status', 'approved')->sum('amount'),
            'paid_bdt' => (float) CommissionLedger::where('organization_id', $organization->id)->where('entry_type', 'payout')->where('status', 'paid')->sum('amount'),
        ];

        return view('crm.commissions.index', [
            'organization' => $organization,
            'member' => $member,
            'agreements' => $agreements,
            'ledgerEntries' => $ledgerEntries,
            'summary' => $summary,
        ]);
    }

    public function approveAgreement(Request $request, CommissionAgreement $agreement): RedirectResponse
    {
        $organization = $this->tenantOrganization($request);
        Gate::authorize('approveCommission', $organization);

        if ($agreement->organization_id !== $organization->id) {
            abort(403, 'Cross-organization agreement access denied.');
        }

        $agreement->update([
            'status' => 'active',
            'signed_by_seller_id' => $request->user()->id,
            'signed_at' => now(),
        ]);

        if ($agreement->relationship && $agreement->relationship->status !== 'active') {
            $agreement->relationship->update([
                'status' => 'active',
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
            ]);
        }

        return back()->with('status', "Agreement {$agreement->agreement_code} signed & activated.");
    }

    public function approveLedger(Request $request, CommissionLedger $entry): RedirectResponse
    {
        $organization = $this->tenantOrganization($request);
        Gate::authorize('approveCommission', $organization);

        if ($entry->organization_id !== $organization->id) {
            abort(403, 'Cross-organization ledger access denied.');
        }

        $this->ledgerService->approveEntry($entry, $request->user(), $request);

        return back()->with('status', 'Commission accrual approved.');
    }

    public function markPaidLedger(Request $request, CommissionLedger $entry): RedirectResponse
    {
        $organization = $this->tenantOrganization($request);
        Gate::authorize('approveCommission', $organization);

        if ($entry->organization_id !== $organization->id) {
            abort(403, 'Cross-organization ledger access denied.');
        }

        $validated = $request->validate([
            'payout_reference' => ['required', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $this->ledgerService->recordPayout(
            $entry,
            $request->user(),
            $validated['payout_reference'],
            $validated['notes'] ?? null,
            $request
        );

        return back()->with('status', "Payout {$validated['payout_reference']} recorded in append-only ledger.");
    }
}
