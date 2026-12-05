<?php

namespace App\Modules\Leads\Policies;

use App\Models\Lead;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;

class LeadPolicy
{
    public function viewAny(User $user, Organization $organization): bool
    {
        $member = $this->activeMember($user, $organization->id);
        if (! $member) {
            return false;
        }

        return $member->hasPermission('leads.view_all') || $member->hasPermission('leads.view_assigned');
    }

    public function view(User $user, Lead $lead): bool
    {
        $member = $this->activeMember($user, $lead->organization_id);
        if (! $member) {
            return false;
        }

        if ($member->hasPermission('leads.view_all')) {
            return true;
        }

        return $member->hasPermission('leads.view_assigned') && $lead->assigned_employee_id === $member->id;
    }

    public function create(User $user, Organization $organization): bool
    {
        $member = $this->activeMember($user, $organization->id);
        if (! $member) {
            return false;
        }

        return $member->hasPermission('leads.view_all')
            || $member->hasPermission('leads.view_assigned')
            || $member->hasPermission('calls.log');
    }

    public function update(User $user, Lead $lead): bool
    {
        if (! $this->view($user, $lead)) {
            return false;
        }

        $member = $this->activeMember($user, $lead->organization_id);

        return $member !== null && ($member->hasPermission('leads.view_all') || $member->hasPermission('calls.log'));
    }

    public function reassign(User $user, Lead $lead): bool
    {
        $member = $this->activeMember($user, $lead->organization_id);

        return $member !== null && $member->hasPermission('leads.reassign');
    }

    private function activeMember(User $user, string $organizationId): ?OrganizationMember
    {
        return OrganizationMember::query()
            ->where('organization_id', $organizationId)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->whereHas('organization', fn ($q) => $q->where('status', 'active'))
            ->with('role.permissions')
            ->first();
    }
}
