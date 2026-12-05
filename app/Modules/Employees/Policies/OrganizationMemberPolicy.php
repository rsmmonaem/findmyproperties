<?php

namespace App\Modules\Employees\Policies;

use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;

class OrganizationMemberPolicy
{
    public function viewAny(User $user, Organization $organization): bool
    {
        $member = $this->activeMember($user, $organization->id);
        if (! $member) {
            return false;
        }

        return $member->hasPermission('employees.manage')
            || $member->hasPermission('leads.view_all')
            || $member->hasPermission('reports.view');
    }

    public function create(User $user, Organization $organization): bool
    {
        return $this->activeMember($user, $organization->id)?->hasPermission('employees.manage') ?? false;
    }

    public function update(User $user, OrganizationMember $targetMember): bool
    {
        return $this->activeMember($user, $targetMember->organization_id)?->hasPermission('employees.manage') ?? false;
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
