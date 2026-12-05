<?php

namespace App\Modules\CallsFollowups\Policies;

use App\Models\FollowUpTask;
use App\Models\OrganizationMember;
use App\Models\User;

class FollowUpTaskPolicy
{
    public function update(User $user, FollowUpTask $followUpTask): bool
    {
        $member = OrganizationMember::query()
            ->where('organization_id', $followUpTask->organization_id)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->whereHas('organization', fn ($q) => $q->where('status', 'active'))
            ->with('role.permissions')
            ->first();

        if (! $member || ! $member->hasPermission('calls.log')) {
            return false;
        }

        if ($member->hasPermission('leads.view_all')) {
            return true;
        }

        return $followUpTask->assigned_employee_id === $member->id
            || $followUpTask->lead?->assigned_employee_id === $member->id;
    }
}
