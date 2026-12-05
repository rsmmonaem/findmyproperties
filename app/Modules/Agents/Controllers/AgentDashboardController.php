<?php

namespace App\Modules\Agents\Controllers;

use App\Http\Controllers\Controller;
use App\Models\AgentCustomer;
use App\Models\AgentProfile;
use App\Models\CommissionAgreement;
use App\Models\CommissionLedger;
use App\Models\Deal;
use App\Models\District;
use App\Models\SellerAgentRelationship;
use App\Modules\Matching\Services\MatchingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AgentDashboardController extends Controller
{
    public function __construct(
        private readonly MatchingService $matchingService,
    ) {}

    public function index(Request $request): View
    {
        $agent = $request->user();

        $profile = AgentProfile::firstOrCreate(
            ['user_id' => $agent->id],
            [
                'agency_name' => $agent->name.' Advisory',
                'verification_status' => 'pending',
            ]
        );
        $profile->load('primaryDistrict');

        $customersCount = AgentCustomer::where('agent_user_id', $agent->id)->count();
        $activeRelationshipsCount = SellerAgentRelationship::where('agent_user_id', $agent->id)
            ->where('status', 'active')
            ->count();
        $activeAgreementsCount = CommissionAgreement::where('agent_user_id', $agent->id)
            ->where('status', 'active')
            ->count();

        $dealsBase = Deal::where('agent_user_id', $agent->id);
        $openDealsCount = (clone $dealsBase)->whereIn('status', ['open', 'negotiation'])->count();
        $completedDealsCount = (clone $dealsBase)->where('status', 'completed')->count();

        $ledgerBase = CommissionLedger::where('agent_user_id', $agent->id);
        $pendingCommission = (float) (clone $ledgerBase)->where('entry_type', 'accrual')->where('status', 'pending')->sum('amount');
        $approvedCommission = (float) (clone $ledgerBase)->where('entry_type', 'accrual')->where('status', 'approved')->sum('amount');
        $paidCommission = (float) (clone $ledgerBase)->where('entry_type', 'payout')->where('status', 'paid')->sum('amount');

        $topMatches = $this->matchingService->findMatchesForAgent($agent, null, 55, 4);
        $recentCustomers = AgentCustomer::where('agent_user_id', $agent->id)
            ->with('preferredArea')
            ->latest()
            ->limit(5)
            ->get();
        $recentDeals = Deal::where('agent_user_id', $agent->id)
            ->with(['property.area', 'organization'])
            ->latest()
            ->limit(5)
            ->get();

        $districts = District::where('is_active', true)->orderBy('sort_order')->get();

        return view('agent.dashboard', [
            'agent' => $agent,
            'profile' => $profile,
            'districts' => $districts,
            'stats' => [
                'customers' => $customersCount,
                'relationships' => $activeRelationshipsCount,
                'agreements' => $activeAgreementsCount,
                'open_deals' => $openDealsCount,
                'completed_deals' => $completedDealsCount,
                'matches_count' => $topMatches->count(),
                'pending_commission' => $pendingCommission,
                'approved_commission' => $approvedCommission,
                'paid_commission' => $paidCommission,
            ],
            'topMatches' => $topMatches,
            'recentCustomers' => $recentCustomers,
            'recentDeals' => $recentDeals,
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'agency_name' => ['nullable', 'string', 'max:255'],
            'license_number' => ['nullable', 'string', 'max:80'],
            'primary_district_id' => ['nullable', 'uuid', Rule::exists('districts', 'id')],
            'years_experience' => ['nullable', 'integer', 'min:0', 'max:80'],
            'bio' => ['nullable', 'string', 'max:2000'],
        ]);

        $profile = AgentProfile::firstOrCreate(['user_id' => $request->user()->id]);
        $profile->update($validated);

        return back()->with('status', 'Agent broker profile updated.');
    }
}
