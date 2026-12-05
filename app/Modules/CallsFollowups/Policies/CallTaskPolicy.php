<?php

namespace App\Modules\CallsFollowups\Policies;

use App\Models\CallTask;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;

class CallTaskPolicy
{
    public function viewAny(User $user, Organization $organization): bool
    {
        $member = $this->activeMember($user, $organization->id);
        if (! $member) {
            return false;
        }

        return $member->hasPermission('calls.log')
            || $member->hasPermission('leads.view_all')
            || $member->hasPermission('leads.view_assigned');
    }

    public function view(User $user, CallTask $callTask): bool
    {
        $member = $this->activeMember($user, $callTask->organization_id);
        if (! $member) {
            return false;
        }

        if ($member->hasPermission('leads.view_all')) {
            return true;
        }

        if (! $member->hasPermission('calls.log') && ! $member->hasPermission('leads.view_assigned')) {
            return false;
        }

        return $callTask->assigned_employee_id === $member->id
            || $callTask->lead?->assigned_employee_id === $member->id;
    }

    public function create(User $user, Organization $organization): bool
    {
        $member = $this->activeMember($user, $organization->id);
        if (! $member) {
            return false;
        }

        return $member->hasPermission('calls.log') || $member->hasPermission('leads.view_all');
    }

    public function update(User $user, CallTask $callTask): bool
    {
        $member = $this->activeMember($user, $callTask->organization_id);
        if (! $member || ! $member->hasPermission('calls.log')) {
            return false;
        }

        if ($member->hasPermission('leads.view_all')) {
            return true;
        }

        return $callTask->assigned_employee_id === $member->id
            || $callTask->lead?->assigned_employee_id === $member->id;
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
