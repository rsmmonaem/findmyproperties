<?php

namespace App\Modules\Employees\Controllers;

use App\Http\Controllers\Controller;
use App\Models\OrganizationMember;
use App\Models\OrganizationPermission;
use App\Models\OrganizationRole;
use App\Modules\Employees\Requests\StoreEmployeeRequest;
use App\Modules\Employees\Requests\UpdateEmployeeRequest;
use App\Modules\Employees\Services\EmployeeManagementService;
use App\Modules\Organizations\Services\OrganizationProvisioningService;
use App\Modules\Organizations\Support\HasTenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    use HasTenantContext;

    public function __construct(
        private readonly EmployeeManagementService $employeeService,
        private readonly OrganizationProvisioningService $provisioningService,
    ) {}

    public function index(Request $request): View
    {
        $organization = $this->tenantOrganization($request);
        $member = $this->tenantMember($request);

        Gate::authorize('viewAny', [OrganizationMember::class, $organization]);

        $this->provisioningService->ensureSystemRolesExist();

        $statusOrder = ['active' => 0, 'invited' => 1, 'deactivated' => 2];

        $members = OrganizationMember::forOrganization($organization->id)
            ->with(['user', 'role.permissions', 'inviter'])
            ->orderBy('created_at')
            ->get()
            ->sortBy(fn (OrganizationMember $m) => $statusOrder[$m->status] ?? 3)
            ->values();

        $roles = OrganizationRole::query()
            ->where(fn ($q) => $q->whereNull('organization_id')->orWhere('organization_id', $organization->id))
            ->with('permissions')
            ->orderBy('name')
            ->get();

        $permissions = OrganizationPermission::orderBy('group')->orderBy('key')->get();

        return view('crm.employees.index', [
            'organization' => $organization,
            'member' => $member,
            'members' => $members,
            'roles' => $roles,
            'permissions' => $permissions,
        ]);
    }

    public function store(StoreEmployeeRequest $request): RedirectResponse
    {
        $organization = $this->tenantOrganization($request);

        Gate::authorize('create', [OrganizationMember::class, $organization]);

        $added = $this->employeeService->addEmployee(
            $organization,
            $request->user(),
            $request->validated(),
            $request
        );

        return back()->with('status', ($added->user?->name ?? 'Employee').' added to '.$organization->name.'.');
    }

    public function update(UpdateEmployeeRequest $request, OrganizationMember $memberRecord): RedirectResponse
    {
        $organization = $this->tenantOrganization($request);

        Gate::authorize('update', $memberRecord);

        $updated = $this->employeeService->updateEmployee(
            $organization,
            $memberRecord,
            $request->user(),
            $request->validated(),
            $request
        );

        return back()->with('status', 'Updated access for '.($updated->user?->name ?? 'employee').'.');
    }
}
