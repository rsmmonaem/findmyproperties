<?php

namespace App\Modules\SellerCrm\Services;

use App\Models\Appointment;
use App\Models\CallTask;
use App\Models\CrmPipelineStage;
use App\Models\FollowUpTask;
use App\Models\Lead;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Property;
use Illuminate\Database\Eloquent\Builder;

class DashboardMetricsService
{
    /**
     * Compute real database-aggregated Seller CRM dashboard metrics strictly scoped to one organization.
     *
     * @return array<string, mixed>
     */
    public function forOrganization(Organization $organization, OrganizationMember $member): array
    {
        $orgId = $organization->id;
        $viewAllLeads = $member->hasPermission('leads.view_all');

        // Property aggregations
        $propertyBase = Property::forOrganization($orgId);
        $totalProperties = (clone $propertyBase)->count();
        $publishedProperties = (clone $propertyBase)->where('status', 'published')->count();
        $pendingProperties = (clone $propertyBase)->where('status', 'pending_review')->count();
        $draftProperties = (clone $propertyBase)->where('status', 'draft')->count();
        $closedProperties = (clone $propertyBase)->whereIn('status', ['sold', 'rented'])->count();

        // Lead aggregations (scoped to assigned employee when user lacks leads.view_all)
        $leadBase = Lead::forOrganization($orgId);
        if (! $viewAllLeads) {
            $leadBase->where('assigned_employee_id', $member->id);
        }

        $newStageIds = CrmPipelineStage::query()
            ->where(fn (Builder $q) => $q->whereNull('organization_id')->orWhere('organization_id', $orgId))
            ->whereIn('slug', ['new', 'contact_pending'])
            ->pluck('id');

        $totalLeads = (clone $leadBase)->count();
        $newLeads = $newStageIds->isNotEmpty()
            ? (clone $leadBase)->whereIn('stage_id', $newStageIds)->count()
            : 0;
        $openLeads = (clone $leadBase)->where('status', 'open')->count();
        $convertedLeads = (clone $leadBase)->where('status', 'converted')->count();
        $lostLeads = (clone $leadBase)->where('status', 'lost')->count();
        $conversionRate = $totalLeads > 0 ? round(($convertedLeads / $totalLeads) * 100, 1) : 0.0;

        // Call task aggregations
        $callBase = CallTask::forOrganization($orgId);
        if (! $viewAllLeads) {
            $callBase->where(function (Builder $q) use ($member): void {
                $q->where('assigned_employee_id', $member->id)
                    ->orWhereHas('lead', fn (Builder $lq) => $lq->where('assigned_employee_id', $member->id));
            });
        }

        $todaysCalls = (clone $callBase)->today()->count();
        $pendingCalls = (clone $callBase)->pending()->count();
        $tomorrowsCalls = (clone $callBase)->tomorrow()->count();
        $scheduledCalls = (clone $callBase)->where('status', 'scheduled')->where('scheduled_at', '>=', now())->count();
        $overdueCalls = (clone $callBase)->overdue()->count();
        $completedCalls = (clone $callBase)->completed()->count();
        $missedCalls = (clone $callBase)->missed()->count();

        // Pipeline funnel stages
        $stages = CrmPipelineStage::query()
            ->where(fn (Builder $q) => $q->whereNull('organization_id')->orWhere('organization_id', $orgId))
            ->orderBy('sort_order')
            ->get();

        $leadCountsByStage = (clone $leadBase)
            ->selectRaw('stage_id, COUNT(*) as aggregate')
            ->groupBy('stage_id')
            ->pluck('aggregate', 'stage_id');

        $pipelineFunnel = $stages->map(fn (CrmPipelineStage $stage): array => [
            'id' => $stage->id,
            'name' => $stage->name,
            'slug' => $stage->slug,
            'color_hex' => $stage->color_hex,
            'count' => (int) ($leadCountsByStage[$stage->id] ?? 0),
        ]);

        // Recent leads & upcoming calls/appointments
        $recentLeads = (clone $leadBase)
            ->with(['property.area', 'stage', 'assignedEmployee.user'])
            ->latest()
            ->limit(6)
            ->get();

        $upcomingAppointments = Appointment::forOrganization($orgId)
            ->when(! $viewAllLeads, fn (Builder $q) => $q->where('assigned_employee_id', $member->id))
            ->whereIn('status', ['scheduled', 'confirmed', 'rescheduled'])
            ->where('scheduled_at', '>=', now()->subHours(2))
            ->with(['lead', 'property', 'assignedEmployee.user'])
            ->orderBy('scheduled_at')
            ->limit(5)
            ->get();

        $pendingFollowUps = FollowUpTask::forOrganization($orgId)
            ->when(! $viewAllLeads, fn (Builder $q) => $q->where('assigned_employee_id', $member->id))
            ->whereIn('status', ['pending', 'overdue'])
            ->with(['lead', 'assignedEmployee.user'])
            ->orderBy('due_at')
            ->limit(5)
            ->get();

        return [
            'properties' => [
                'total' => $totalProperties,
                'published' => $publishedProperties,
                'pending' => $pendingProperties,
                'draft' => $draftProperties,
                'closed' => $closedProperties,
            ],
            'leads' => [
                'total' => $totalLeads,
                'new' => $newLeads,
                'open' => $openLeads,
                'converted' => $convertedLeads,
                'lost' => $lostLeads,
                'conversion_rate' => $conversionRate,
            ],
            'calls' => [
                'todays' => $todaysCalls,
                'pending' => $pendingCalls,
                'tomorrows' => $tomorrowsCalls,
                'scheduled' => $scheduledCalls,
                'overdue' => $overdueCalls,
                'completed' => $completedCalls,
                'missed' => $missedCalls,
            ],
            'pipeline_funnel' => $pipelineFunnel,
            'recent_leads' => $recentLeads,
            'upcoming_appointments' => $upcomingAppointments,
            'pending_follow_ups' => $pendingFollowUps,
            'scope_mode' => $viewAllLeads ? 'organization' : 'assigned_only',
        ];
    }
}
