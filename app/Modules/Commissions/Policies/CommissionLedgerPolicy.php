<?php

namespace App\Modules\Commissions\Policies;

use App\Models\CommissionLedger;
use App\Models\OrganizationMember;
use App\Models\User;

class CommissionLedgerPolicy
{
    public function view(User $user, CommissionLedger $entry): bool
    {
        if ($entry->agent_user_id === $user->id) {
            return true;
        }

        return OrganizationMember::query()
            ->where('organization_id', $entry->organization_id)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->exists();
    }

    public function approve(User $user, CommissionLedger $entry): bool
    {
        $member = OrganizationMember::query()
            ->where('organization_id', $entry->organization_id)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->with('role.permissions')
            ->first();

        return $member !== null && $member->hasPermission('commissions.approve');
    }
}
