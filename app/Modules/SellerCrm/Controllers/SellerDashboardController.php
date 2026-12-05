<?php

namespace App\Modules\SellerCrm\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Organizations\Support\HasTenantContext;
use App\Modules\SellerCrm\Services\DashboardMetricsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SellerDashboardController extends Controller
{
    use HasTenantContext;

    public function __construct(
        private readonly DashboardMetricsService $metricsService,
    ) {}

    public function index(Request $request): View
    {
        $organization = $this->tenantOrganization($request);
        $member = $this->tenantMember($request);

        Gate::authorize('viewReports', $organization);

        $metrics = $this->metricsService->forOrganization($organization, $member);

        return view('crm.dashboard', [
            'organization' => $organization,
            'member' => $member,
            'metrics' => $metrics,
        ]);
    }
}
