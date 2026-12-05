<?php

namespace App\Modules\Organizations\Policies;

use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;

class OrganizationPolicy
{
    public function view(User $user, Organization $organization): bool
    {
        return $this->activeMember($user, $organization) !== null;
    }

    public function viewReports(User $user, Organization $organization): bool
    {
        $member = $this->activeMember($user, $organization);
        if (! $member) {
            return false;
        }

        return $member->hasPermission('reports.view')
            || $member->hasPermission('leads.view_all')
            || $member->hasPermission('leads.view_assigned');
    }

    public function update(User $user, Organization $organization): bool
    {
        $member = $this->activeMember($user, $organization);
        if (! $member) {
            return false;
        }

        return $organization->owner_user_id === $user->id || $member->hasPermission('employees.manage');
    }

    public function manageEmployees(User $user, Organization $organization): bool
    {
        $member = $this->activeMember($user, $organization);
        if (! $member) {
            return false;
        }

        return $member->hasPermission('employees.manage');
    }

    public function approveCommission(User $user, Organization $organization): bool
    {
        $member = $this->activeMember($user, $organization);
        if (! $member) {
            return false;
        }

        return $member->hasPermission('commissions.approve');
    }

    private function activeMember(User $user, Organization $organization): ?OrganizationMember
    {
        if ($organization->status !== 'active') {
            return null;
        }

        return OrganizationMember::query()
            ->where('organization_id', $organization->id)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->with('role.permissions')
            ->first();
    }
}
