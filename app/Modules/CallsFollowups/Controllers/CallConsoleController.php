<?php

namespace App\Modules\CallsFollowups\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\CallTask;
use App\Models\FollowUpTask;
use App\Models\Lead;
use App\Models\OrganizationMember;
use App\Modules\CallsFollowups\Requests\StoreAppointmentRequest;
use App\Modules\CallsFollowups\Requests\StoreCallTaskRequest;
use App\Modules\CallsFollowups\Requests\UpdateCallTaskRequest;
use App\Modules\CallsFollowups\Services\CallConsoleService;
use App\Modules\Leads\Services\LeadPipelineService;
use App\Modules\Organizations\Support\HasTenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CallConsoleController extends Controller
{
    use HasTenantContext;

    public function __construct(
        private readonly CallConsoleService $callConsoleService,
        private readonly LeadPipelineService $leadPipelineService,
    ) {}

    public function index(Request $request): View
    {
        $organization = $this->tenantOrganization($request);
        $member = $this->tenantMember($request);

        Gate::authorize('viewAny', [CallTask::class, $organization]);

        $activeTab = (string) $request->query('tab', 'todays');
        if (! array_key_exists($activeTab, CallConsoleService::TABS)) {
            $activeTab = 'todays';
        }

        $tabCounts = $this->callConsoleService->tabCounts($organization, $member);
        $calls = $this->callConsoleService->paginateTab($organization, $member, $activeTab);

        $viewAll = $member->hasPermission('leads.view_all');
        $leads = Lead::forOrganization($organization->id)
            ->when(! $viewAll, fn ($q) => $q->where('assigned_employee_id', $member->id))
            ->orderByDesc('created_at')
            ->limit(100)
            ->get(['id', 'customer_name', 'customer_phone', 'property_id', 'stage_id']);

        $employees = OrganizationMember::forOrganization($organization->id)
            ->where('status', 'active')
            ->with('user')
            ->get();

        $stages = $this->leadPipelineService->stagesForOrganization($organization);

        $upcomingAppointments = Appointment::forOrganization($organization->id)
            ->when(! $viewAll, fn ($q) => $q->where('assigned_employee_id', $member->id))
            ->with(['lead', 'property', 'assignedEmployee.user'])
            ->orderBy('scheduled_at')
            ->limit(8)
            ->get();

        $followUps = FollowUpTask::forOrganization($organization->id)
            ->when(! $viewAll, fn ($q) => $q->where('assigned_employee_id', $member->id))
            ->whereIn('status', ['pending', 'overdue'])
            ->with(['lead', 'assignedEmployee.user'])
            ->orderBy('due_at')
            ->limit(8)
            ->get();

        return view('crm.calls.index', [
            'organization' => $organization,
            'member' => $member,
            'tabs' => CallConsoleService::TABS,
            'activeTab' => $activeTab,
            'tabCounts' => $tabCounts,
            'calls' => $calls,
            'leads' => $leads,
            'employees' => $employees,
            'stages' => $stages,
            'upcomingAppointments' => $upcomingAppointments,
            'followUps' => $followUps,
        ]);
    }

    public function store(StoreCallTaskRequest $request): RedirectResponse
    {
        $organization = $this->tenantOrganization($request);
        $member = $this->tenantMember($request);

        Gate::authorize('create', [CallTask::class, $organization]);

        $callTask = $this->callConsoleService->createCallTask(
            $organization,
            $member,
            $request->user(),
            $request->validated()
        );

        return back()->with('status', 'Call task scheduled for '.($callTask->lead?->customer_name ?? 'lead').'.');
    }

    public function update(UpdateCallTaskRequest $request, CallTask $callTask): RedirectResponse
    {
        $member = $this->tenantMember($request);

        Gate::authorize('update', $callTask);

        $updated = $this->callConsoleService->updateCallTask(
            $callTask,
            $member,
            $request->user(),
            $request->validated()
        );

        return back()->with('status', 'Call task updated ('.ucfirst($updated->status).').');
    }

    public function storeAppointment(StoreAppointmentRequest $request): RedirectResponse
    {
        $organization = $this->tenantOrganization($request);
        $member = $this->tenantMember($request);

        Gate::authorize('create', [CallTask::class, $organization]);

        $this->callConsoleService->createAppointment(
            $organization,
            $member,
            $request->user(),
            $request->validated()
        );

        return back()->with('status', 'Appointment scheduled successfully.');
    }

    public function updateAppointment(Request $request, Appointment $appointment): RedirectResponse
    {
        Gate::authorize('update', $appointment);

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(['scheduled', 'confirmed', 'completed', 'rescheduled', 'cancelled', 'no_show'])],
        ]);

        $appointment->update([
            'status' => $validated['status'],
            'completed_at' => $validated['status'] === 'completed' ? now() : $appointment->completed_at,
        ]);

        return back()->with('status', 'Appointment status updated.');
    }

    public function updateFollowUp(Request $request, FollowUpTask $followUpTask): RedirectResponse
    {
        Gate::authorize('update', $followUpTask);

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(['pending', 'completed', 'overdue', 'cancelled'])],
        ]);

        $followUpTask->update([
            'status' => $validated['status'],
            'completed_at' => $validated['status'] === 'completed' ? now() : null,
        ]);

        return back()->with('status', 'Follow-up task updated.');
    }
}
