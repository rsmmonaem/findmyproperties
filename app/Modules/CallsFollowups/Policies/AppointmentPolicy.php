<?php

namespace App\Modules\CallsFollowups\Policies;

use App\Models\Appointment;
use App\Models\OrganizationMember;
use App\Models\User;

class AppointmentPolicy
{
    public function update(User $user, Appointment $appointment): bool
    {
        $member = OrganizationMember::query()
            ->where('organization_id', $appointment->organization_id)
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

        return $appointment->assigned_employee_id === $member->id
            || $appointment->lead?->assigned_employee_id === $member->id;
    }
}
