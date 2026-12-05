<?php

namespace App\Modules\CallsFollowups\Services;

use App\Models\Appointment;
use App\Models\CallTask;
use App\Models\CrmPipelineStage;
use App\Models\FollowUpTask;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Property;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class CallConsoleService
{
    public const TABS = [
        'todays' => "Today's",
        'pending' => 'Pending',
        'tomorrows' => "Tomorrow's",
        'scheduled' => 'Scheduled',
        'overdue' => 'Overdue',
        'completed' => 'Completed',
        'missed' => 'Missed',
    ];

    /**
     * Get live tab counts for all 7 Call Console tabs scoped by tenant and RBAC.
     *
     * @return array<string, int>
     */
    public function tabCounts(Organization $organization, OrganizationMember $member): array
    {
        $counts = [];
        foreach (array_keys(self::TABS) as $tab) {
            $counts[$tab] = $this->queryForTab($organization, $member, $tab)->count();
        }

        return $counts;
    }

    public function paginateTab(Organization $organization, OrganizationMember $member, string $tab, int $perPage = 15): LengthAwarePaginator
    {
        $resolvedTab = array_key_exists($tab, self::TABS) ? $tab : 'todays';

        $query = $this->queryForTab($organization, $member, $resolvedTab)
            ->with(['lead.property.area', 'lead.stage', 'assignedEmployee.user']);

        if (in_array($resolvedTab, ['completed', 'missed'], true)) {
            $query->orderByDesc('scheduled_at');
        } else {
            $query->orderBy('scheduled_at');
        }

        return $query->paginate($perPage)->withQueryString();
    }

    public function queryForTab(Organization $organization, OrganizationMember $member, string $tab): Builder
    {
        $query = CallTask::forOrganization($organization->id);

        if (! $member->hasPermission('leads.view_all')) {
            $query->where(function (Builder $q) use ($member): void {
                $q->where('assigned_employee_id', $member->id)
                    ->orWhereHas('lead', fn (Builder $lq) => $lq->where('assigned_employee_id', $member->id));
            });
        }

        return match ($tab) {
            'todays' => $query->today(),
            'pending' => $query->pending(),
            'tomorrows' => $query->tomorrow(),
            'scheduled' => $query->where('status', 'scheduled')->where('scheduled_at', '>=', now()),
            'overdue' => $query->overdue(),
            'completed' => $query->completed(),
            'missed' => $query->missed(),
            default => $query->today(),
        };
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws AuthorizationException
     */
    public function createCallTask(
        Organization $organization,
        OrganizationMember $actorMember,
        User $actor,
        array $data
    ): CallTask {
        return DB::transaction(function () use ($organization, $actorMember, $actor, $data): CallTask {
            $lead = Lead::forOrganization($organization->id)->find($data['lead_id']);
            if (! $lead) {
                throw new AuthorizationException('Lead does not belong to your organization.');
            }

            if (! $actorMember->hasPermission('leads.view_all') && $lead->assigned_employee_id !== $actorMember->id) {
                throw new AuthorizationException('You can only schedule calls for leads assigned to you.');
            }

            $assignedMemberId = $lead->assigned_employee_id ?? $actorMember->id;
            if (! empty($data['assigned_employee_id'])) {
                $targetMember = OrganizationMember::forOrganization($organization->id)
                    ->where('status', 'active')
                    ->find($data['assigned_employee_id']);

                if (! $targetMember) {
                    throw new AuthorizationException('Assigned employee must belong to your organization.');
                }
                $assignedMemberId = $targetMember->id;
            }

            $scheduledAt = Carbon::parse($data['scheduled_at']);
            $status = $data['status'] ?? 'scheduled';

            $callTask = CallTask::create([
                'organization_id' => $organization->id,
                'lead_id' => $lead->id,
                'assigned_employee_id' => $assignedMemberId,
                'scheduled_at' => $scheduledAt,
                'status' => $status,
                'notes' => $data['notes'] ?? null,
                'next_action' => $data['next_action'] ?? null,
            ]);

            if ($lead->next_follow_up_at === null || $scheduledAt->lt($lead->next_follow_up_at)) {
                $lead->update(['next_follow_up_at' => $scheduledAt]);
            }

            LeadActivity::create([
                'lead_id' => $lead->id,
                'organization_id' => $organization->id,
                'actor_user_id' => $actor->id,
                'type' => 'call_scheduled',
                'payload' => [
                    'call_task_id' => $callTask->id,
                    'scheduled_at' => $scheduledAt->toIso8601String(),
                    'status' => $status,
                    'next_action' => $callTask->next_action,
                ],
            ]);

            return $callTask->fresh(['lead', 'assignedEmployee.user']);
        });
    }

    /**
     * Log call outcome, optionally advance lead stage, and schedule follow-up or property visit appointment.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws AuthorizationException
     */
    public function updateCallTask(CallTask $callTask, OrganizationMember $actorMember, User $actor, array $data): CallTask
    {
        return DB::transaction(function () use ($callTask, $actorMember, $actor, $data): CallTask {
            $status = $data['status'];
            $completedAt = $status === 'completed' ? ($callTask->completed_at ?? now()) : null;

            $callTask->update([
                'status' => $status,
                'outcome' => $data['outcome'] ?? $callTask->outcome,
                'duration_seconds' => $data['duration_seconds'] ?? $callTask->duration_seconds,
                'notes' => $data['notes'] ?? $callTask->notes,
                'next_action' => $data['next_action'] ?? $callTask->next_action,
                'completed_at' => $completedAt,
            ]);

            $lead = $callTask->lead;
            if ($lead) {
                $leadUpdates = [];
                if ($status === 'completed') {
                    $leadUpdates['last_contacted_at'] = now();
                }

                if (! empty($data['stage_id'])) {
                    $stage = CrmPipelineStage::query()
                        ->where(fn (Builder $q) => $q->whereNull('organization_id')->orWhere('organization_id', $lead->organization_id))
                        ->find($data['stage_id']);

                    if (! $stage) {
                        throw new AuthorizationException('Pipeline stage does not belong to this organization.');
                    }

                    $leadUpdates['stage_id'] = $stage->id;
                    $leadUpdates['status'] = $stage->is_won ? 'converted' : ($stage->is_terminal ? 'lost' : 'open');
                }

                $followUpTask = null;
                if (! empty($data['schedule_follow_up_at'])) {
                    $followUpAt = Carbon::parse($data['schedule_follow_up_at']);
                    $followUpTask = FollowUpTask::create([
                        'organization_id' => $lead->organization_id,
                        'lead_id' => $lead->id,
                        'assigned_employee_id' => $callTask->assigned_employee_id ?? $actorMember->id,
                        'title' => $data['follow_up_title'] ?: ('Follow-up: '.($lead->customer_name)),
                        'channel' => $data['follow_up_channel'] ?? 'call',
                        'due_at' => $followUpAt,
                        'priority' => $lead->priority,
                        'status' => 'pending',
                        'notes' => $data['next_action'] ?? $data['notes'] ?? null,
                    ]);

                    if (($data['follow_up_channel'] ?? 'call') === 'call') {
                        CallTask::create([
                            'organization_id' => $lead->organization_id,
                            'lead_id' => $lead->id,
                            'assigned_employee_id' => $callTask->assigned_employee_id ?? $actorMember->id,
                            'scheduled_at' => $followUpAt,
                            'status' => 'scheduled',
                            'notes' => $data['follow_up_title'] ?? $data['next_action'] ?? 'Follow-up call scheduled from Call Console',
                            'next_action' => $data['next_action'] ?? 'Follow-up call',
                        ]);
                    }

                    $leadUpdates['next_follow_up_at'] = $followUpAt;
                }

                $appointment = null;
                if (! empty($data['schedule_appointment_at'])) {
                    $visitAt = Carbon::parse($data['schedule_appointment_at']);
                    $appointment = Appointment::create([
                        'organization_id' => $lead->organization_id,
                        'lead_id' => $lead->id,
                        'property_id' => $lead->property_id,
                        'assigned_employee_id' => $callTask->assigned_employee_id ?? $actorMember->id,
                        'type' => $data['appointment_type'] ?? 'property_visit',
                        'scheduled_at' => $visitAt,
                        'location' => $data['appointment_location'] ?? ($lead->property?->address ?? 'Site Visit'),
                        'status' => 'scheduled',
                        'notes' => $data['notes'] ?? null,
                    ]);
                }

                if ($leadUpdates !== []) {
                    $lead->update($leadUpdates);
                }

                LeadActivity::create([
                    'lead_id' => $lead->id,
                    'organization_id' => $lead->organization_id,
                    'actor_user_id' => $actor->id,
                    'type' => 'call_logged',
                    'payload' => [
                        'call_task_id' => $callTask->id,
                        'status' => $status,
                        'outcome' => $callTask->outcome,
                        'duration_seconds' => $callTask->duration_seconds,
                        'notes' => $callTask->notes,
                        'next_action' => $callTask->next_action,
                        'follow_up_id' => $followUpTask?->id,
                        'appointment_id' => $appointment?->id,
                    ],
                ]);
            }

            return $callTask->fresh(['lead.stage', 'assignedEmployee.user']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws AuthorizationException
     */
    public function createAppointment(
        Organization $organization,
        OrganizationMember $actorMember,
        User $actor,
        array $data
    ): Appointment {
        return DB::transaction(function () use ($organization, $actorMember, $actor, $data): Appointment {
            $lead = Lead::forOrganization($organization->id)->find($data['lead_id']);
            if (! $lead) {
                throw new AuthorizationException('Lead does not belong to your organization.');
            }

            if (! $actorMember->hasPermission('leads.view_all') && $lead->assigned_employee_id !== $actorMember->id) {
                throw new AuthorizationException('You can only book appointments for assigned leads.');
            }

            $propertyId = $lead->property_id;
            if (! empty($data['property_id'])) {
                $property = Property::forOrganization($organization->id)->find($data['property_id']);
                if (! $property) {
                    throw new AuthorizationException('Property does not belong to your organization.');
                }
                $propertyId = $property->id;
            }

            $assignedMemberId = $lead->assigned_employee_id ?? $actorMember->id;
            if (! empty($data['assigned_employee_id'])) {
                $targetMember = OrganizationMember::forOrganization($organization->id)
                    ->where('status', 'active')
                    ->find($data['assigned_employee_id']);

                if (! $targetMember) {
                    throw new AuthorizationException('Employee does not belong to your organization.');
                }
                $assignedMemberId = $targetMember->id;
            }

            $appointment = Appointment::create([
                'organization_id' => $organization->id,
                'lead_id' => $lead->id,
                'property_id' => $propertyId,
                'assigned_employee_id' => $assignedMemberId,
                'type' => $data['type'],
                'scheduled_at' => Carbon::parse($data['scheduled_at']),
                'location' => $data['location'] ?? null,
                'status' => 'scheduled',
                'notes' => $data['notes'] ?? null,
            ]);

            LeadActivity::create([
                'lead_id' => $lead->id,
                'organization_id' => $organization->id,
                'actor_user_id' => $actor->id,
                'type' => 'appointment_scheduled',
                'payload' => [
                    'appointment_id' => $appointment->id,
                    'type' => $appointment->type,
                    'scheduled_at' => $appointment->scheduled_at->toIso8601String(),
                    'location' => $appointment->location,
                ],
            ]);

            return $appointment;
        });
    }
}
