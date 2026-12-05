<?php

namespace App\Modules\Leads\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\OrganizationMember;
use App\Models\Property;
use App\Modules\Leads\Requests\ReassignLeadRequest;
use App\Modules\Leads\Requests\StoreLeadNoteRequest;
use App\Modules\Leads\Requests\StoreLeadRequest;
use App\Modules\Leads\Requests\UpdateLeadPriorityRequest;
use App\Modules\Leads\Requests\UpdateLeadStageRequest;
use App\Modules\Leads\Services\LeadPipelineService;
use App\Modules\Organizations\Support\HasTenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class LeadController extends Controller
{
    use HasTenantContext;

    public function __construct(
        private readonly LeadPipelineService $pipelineService,
    ) {}

    public function index(Request $request): View
    {
        $organization = $this->tenantOrganization($request);
        $member = $this->tenantMember($request);

        Gate::authorize('viewAny', [Lead::class, $organization]);

        $viewMode = $request->query('view', 'table') === 'kanban' ? 'kanban' : 'table';
        $filters = $request->only(['search', 'stage_id', 'status', 'priority', 'source', 'assigned_employee_id']);

        $stages = $this->pipelineService->stagesForOrganization($organization);
        $employees = OrganizationMember::forOrganization($organization->id)
            ->where('status', 'active')
            ->with('user')
            ->get();
        $properties = Property::forOrganization($organization->id)
            ->orderByDesc('created_at')
            ->get(['id', 'reference_code', 'title']);

        $leads = $this->pipelineService->paginate($organization, $member, $filters);
        $kanbanColumns = $viewMode === 'kanban'
            ? $this->pipelineService->kanbanColumns($organization, $member, $filters)
            : collect();

        return view('crm.leads.index', [
            'organization' => $organization,
            'member' => $member,
            'viewMode' => $viewMode,
            'filters' => $filters,
            'stages' => $stages,
            'employees' => $employees,
            'properties' => $properties,
            'leads' => $leads,
            'kanbanColumns' => $kanbanColumns,
        ]);
    }

    public function store(StoreLeadRequest $request): RedirectResponse
    {
        $organization = $this->tenantOrganization($request);
        $member = $this->tenantMember($request);

        Gate::authorize('create', [Lead::class, $organization]);

        $lead = $this->pipelineService->createLead(
            $organization,
            $member,
            $request->user(),
            $request->validated(),
            $request
        );

        return redirect()->route('crm.leads.show', $lead)
            ->with('status', "Lead for {$lead->customer_name} added to CRM pipeline.");
    }

    public function show(Request $request, Lead $lead): View
    {
        $organization = $this->tenantOrganization($request);
        $member = $this->tenantMember($request);

        Gate::authorize('view', $lead);

        $lead->load([
            'property.area',
            'stage',
            'assignedEmployee.user',
            'assignedAgent',
            'attribution',
            'activities.actor',
            'callTasks.assignedEmployee.user',
            'followUpTasks.assignedEmployee.user',
            'appointments.assignedEmployee.user',
        ]);

        $stages = $this->pipelineService->stagesForOrganization($organization);
        $employees = OrganizationMember::forOrganization($organization->id)
            ->where('status', 'active')
            ->with('user')
            ->get();

        return view('crm.leads.show', [
            'organization' => $organization,
            'member' => $member,
            'lead' => $lead,
            'stages' => $stages,
            'employees' => $employees,
        ]);
    }

    public function updateStage(UpdateLeadStageRequest $request, Lead $lead): RedirectResponse
    {
        Gate::authorize('update', $lead);

        $updated = $this->pipelineService->updateStage(
            $lead,
            $request->user(),
            $request->validated('stage_id'),
            $request->validated('note'),
            $request
        );

        return back()->with('status', "Lead stage updated to {$updated->stage?->name}.");
    }

    public function updatePriority(UpdateLeadPriorityRequest $request, Lead $lead): RedirectResponse
    {
        Gate::authorize('update', $lead);

        $updated = $this->pipelineService->updatePriority(
            $lead,
            $request->user(),
            $request->validated('priority')
        );

        return back()->with('status', 'Lead priority updated to '.ucfirst($updated->priority).'.');
    }

    public function reassign(ReassignLeadRequest $request, Lead $lead): RedirectResponse
    {
        Gate::authorize('reassign', $lead);

        $updated = $this->pipelineService->reassign(
            $lead,
            $request->user(),
            $request->validated('assigned_employee_id'),
            $request->validated('reason'),
            $request
        );

        return back()->with('status', 'Lead reassigned to '.($updated->assignedEmployee?->user?->name ?? 'team member').'.');
    }

    public function addNote(StoreLeadNoteRequest $request, Lead $lead): RedirectResponse
    {
        Gate::authorize('update', $lead);

        $this->pipelineService->addNote(
            $lead,
            $request->user(),
            $request->validated('note')
        );

        return back()->with('status', 'Activity note logged to timeline.');
    }
}
