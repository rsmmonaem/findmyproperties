<?php

namespace App\Modules\Leads\Services;

use App\Models\AuditLog;
use App\Models\CrmPipelineStage;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\PlatformNotification;
use App\Models\Property;
use App\Models\User;
use App\Modules\Organizations\Services\OrganizationProvisioningService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LeadPipelineService
{
    public function __construct(
        private readonly OrganizationProvisioningService $provisioningService,
    ) {}

    /**
     * Get pipeline stages visible to an organization.
     *
     * @return Collection<int, CrmPipelineStage>
     */
    public function stagesForOrganization(Organization $organization): Collection
    {
        $this->provisioningService->ensureDefaultPipelineStagesExist();

        return CrmPipelineStage::query()
            ->where(fn (Builder $q) => $q->whereNull('organization_id')->orWhere('organization_id', $organization->id))
            ->orderBy('sort_order')
            ->get();
    }

    /**
     * Build a tenant-scoped filtered lead query.
     *
     * @param  array<string, mixed>  $filters
     */
    public function filteredQuery(Organization $organization, OrganizationMember $member, array $filters = []): Builder
    {
        $query = Lead::forOrganization($organization->id)
            ->with(['property.area', 'stage', 'assignedEmployee.user', 'assignedAgent']);

        if (! $member->hasPermission('leads.view_all')) {
            $query->where('assigned_employee_id', $member->id);
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $query->where(function (Builder $q) use ($search): void {
                $q->where('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_phone', 'like', "%{$search}%")
                    ->orWhere('customer_email', 'like', "%{$search}%")
                    ->orWhere('message', 'like', "%{$search}%")
                    ->orWhereHas('property', fn (Builder $pq) => $pq->where('title', 'like', "%{$search}%")->orWhere('reference_code', 'like', "%{$search}%"));
            });
        }

        if (! empty($filters['stage_id'])) {
            $query->where('stage_id', $filters['stage_id']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['priority'])) {
            $query->where('priority', $filters['priority']);
        }

        if (! empty($filters['source'])) {
            $query->where('source', $filters['source']);
        }

        if (! empty($filters['assigned_employee_id']) && $member->hasPermission('leads.view_all')) {
            $query->where('assigned_employee_id', $filters['assigned_employee_id']);
        }

        return $query->latest();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(Organization $organization, OrganizationMember $member, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->filteredQuery($organization, $member, $filters)
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<string, Collection<int, Lead>>
     */
    public function kanbanColumns(Organization $organization, OrganizationMember $member, array $filters = []): Collection
    {
        return $this->filteredQuery($organization, $member, $filters)
            ->limit(150)
            ->get()
            ->groupBy('stage_id');
    }

    /**
     * Create a lead inside the tenant organization and record an immutable activity entry.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws AuthorizationException
     */
    public function createLead(
        Organization $organization,
        OrganizationMember $actorMember,
        User $actor,
        array $data,
        Request $request
    ): Lead {
        $this->provisioningService->ensureDefaultPipelineStagesExist();

        return DB::transaction(function () use ($organization, $actorMember, $actor, $data, $request): Lead {
            if (! empty($data['property_id'])) {
                $property = Property::forOrganization($organization->id)->find($data['property_id']);
                if (! $property) {
                    throw new AuthorizationException('Selected property does not belong to your organization.');
                }
            }

            $assignedMemberId = $actorMember->id;
            if (! empty($data['assigned_employee_id'])) {
                if (! $actorMember->hasPermission('leads.reassign') && $data['assigned_employee_id'] !== $actorMember->id) {
                    throw new AuthorizationException('You do not have permission to assign leads to other team members.');
                }

                $targetMember = OrganizationMember::forOrganization($organization->id)
                    ->where('status', 'active')
                    ->find($data['assigned_employee_id']);

                if (! $targetMember) {
                    throw new AuthorizationException('Selected employee does not belong to your organization.');
                }
                $assignedMemberId = $targetMember->id;
            }

            $stage = ! empty($data['stage_id'])
                ? CrmPipelineStage::query()
                    ->where(fn (Builder $q) => $q->whereNull('organization_id')->orWhere('organization_id', $organization->id))
                    ->findOrFail($data['stage_id'])
                : CrmPipelineStage::query()
                    ->where(fn (Builder $q) => $q->whereNull('organization_id')->orWhere('organization_id', $organization->id))
                    ->where('is_default', true)
                    ->firstOrFail();

            $lead = Lead::create([
                'organization_id' => $organization->id,
                'property_id' => $data['property_id'] ?? null,
                'assigned_employee_id' => $assignedMemberId,
                'customer_name' => $data['customer_name'],
                'customer_phone' => $data['customer_phone'],
                'customer_email' => $data['customer_email'] ?? null,
                'message' => $data['message'] ?? null,
                'preferred_contact' => $data['preferred_contact'] ?? 'phone',
                'source' => $data['source'] ?? 'walk_in',
                'stage_id' => $stage->id,
                'priority' => $data['priority'] ?? 'medium',
                'estimated_budget' => $data['estimated_budget'] ?? null,
                'consent_given' => true,
                'consent_given_at' => now(),
                'status' => $this->resolveStatusFromStage($stage),
            ]);

            LeadActivity::create([
                'lead_id' => $lead->id,
                'organization_id' => $organization->id,
                'actor_user_id' => $actor->id,
                'type' => 'created',
                'payload' => [
                    'source' => $lead->source,
                    'stage' => $stage->name,
                    'priority' => $lead->priority,
                ],
            ]);

            return $lead->fresh(['property', 'stage', 'assignedEmployee.user']);
        });
    }

    /**
     * @throws AuthorizationException
     */
    public function updateStage(Lead $lead, User $actor, string $stageId, ?string $note, Request $request): Lead
    {
        return DB::transaction(function () use ($lead, $actor, $stageId, $note, $request): Lead {
            $newStage = CrmPipelineStage::query()
                ->where(fn (Builder $q) => $q->whereNull('organization_id')->orWhere('organization_id', $lead->organization_id))
                ->find($stageId);

            if (! $newStage) {
                throw new AuthorizationException('Pipeline stage is invalid for this organization.');
            }

            $previousStage = $lead->stage;
            $newStatus = $this->resolveStatusFromStage($newStage);

            $lead->update([
                'stage_id' => $newStage->id,
                'status' => $newStatus,
            ]);

            LeadActivity::create([
                'lead_id' => $lead->id,
                'organization_id' => $lead->organization_id,
                'actor_user_id' => $actor->id,
                'type' => 'stage_changed',
                'payload' => [
                    'from_stage_id' => $previousStage?->id,
                    'from_stage_name' => $previousStage?->name,
                    'to_stage_id' => $newStage->id,
                    'to_stage_name' => $newStage->name,
                    'status' => $newStatus,
                    'note' => $note,
                ],
            ]);

            AuditLog::create([
                'actor_user_id' => $actor->id,
                'organization_id' => $lead->organization_id,
                'action' => 'lead.stage_changed',
                'auditable_type' => Lead::class,
                'auditable_id' => $lead->id,
                'old_values' => ['stage' => $previousStage?->slug],
                'new_values' => ['stage' => $newStage->slug, 'status' => $newStatus],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return $lead->fresh(['stage', 'assignedEmployee.user']);
        });
    }

    public function updatePriority(Lead $lead, User $actor, string $priority): Lead
    {
        return DB::transaction(function () use ($lead, $actor, $priority): Lead {
            $previousPriority = $lead->priority;
            if ($previousPriority === $priority) {
                return $lead;
            }

            $lead->update(['priority' => $priority]);

            LeadActivity::create([
                'lead_id' => $lead->id,
                'organization_id' => $lead->organization_id,
                'actor_user_id' => $actor->id,
                'type' => 'priority_changed',
                'payload' => [
                    'from_priority' => $previousPriority,
                    'to_priority' => $priority,
                ],
            ]);

            return $lead->fresh();
        });
    }

    /**
     * Reassign a lead strictly within the same organization and log immutable LeadActivity.
     *
     * @throws AuthorizationException
     */
    public function reassign(Lead $lead, User $actor, string $targetMemberId, ?string $reason, Request $request): Lead
    {
        return DB::transaction(function () use ($lead, $actor, $targetMemberId, $reason, $request): Lead {
            $targetMember = OrganizationMember::forOrganization($lead->organization_id)
                ->where('status', 'active')
                ->with('user')
                ->find($targetMemberId);

            if (! $targetMember) {
                throw new AuthorizationException('Target employee must be an active member of this same organization.');
            }

            $previousEmployee = $lead->assignedEmployee()->with('user')->first();

            $lead->update(['assigned_employee_id' => $targetMember->id]);

            LeadActivity::create([
                'lead_id' => $lead->id,
                'organization_id' => $lead->organization_id,
                'actor_user_id' => $actor->id,
                'type' => 'reassigned',
                'payload' => [
                    'from_employee_id' => $previousEmployee?->id,
                    'from_employee_name' => $previousEmployee?->user?->name,
                    'to_employee_id' => $targetMember->id,
                    'to_employee_name' => $targetMember->user?->name,
                    'reason' => $reason,
                ],
            ]);

            AuditLog::create([
                'actor_user_id' => $actor->id,
                'organization_id' => $lead->organization_id,
                'action' => 'lead.reassigned',
                'auditable_type' => Lead::class,
                'auditable_id' => $lead->id,
                'old_values' => ['assigned_employee_id' => $previousEmployee?->id],
                'new_values' => ['assigned_employee_id' => $targetMember->id],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            if ($targetMember->user && $targetMember->user->id !== $actor->id) {
                PlatformNotification::create([
                    'type' => 'App\\Notifications\\LeadReassignedNotification',
                    'notifiable_type' => User::class,
                    'notifiable_id' => $targetMember->user->id,
                    'organization_id' => $lead->organization_id,
                    'channel' => 'in_app',
                    'data' => [
                        'title' => 'Lead Assigned: '.$lead->customer_name,
                        'body' => 'Assigned to you by '.$actor->name.($reason ? " ({$reason})" : '.'),
                        'action_url' => route('crm.leads.show', $lead),
                    ],
                ]);
            }

            return $lead->fresh(['assignedEmployee.user', 'stage']);
        });
    }

    public function addNote(Lead $lead, User $actor, string $note): LeadActivity
    {
        return LeadActivity::create([
            'lead_id' => $lead->id,
            'organization_id' => $lead->organization_id,
            'actor_user_id' => $actor->id,
            'type' => 'note_added',
            'payload' => ['note' => $note],
        ]);
    }

    private function resolveStatusFromStage(CrmPipelineStage $stage): string
    {
        if ($stage->is_won) {
            return 'converted';
        }

        if ($stage->is_terminal) {
            return 'lost';
        }

        return 'open';
    }
}
