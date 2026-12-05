<?php

namespace App\Modules\Commissions\Policies;

use App\Models\CommissionAgreement;
use App\Models\OrganizationMember;
use App\Models\User;

class CommissionAgreementPolicy
{
    public function view(User $user, CommissionAgreement $agreement): bool
    {
        if ($agreement->agent_user_id === $user->id) {
            return true;
        }

        return OrganizationMember::query()
            ->where('organization_id', $agreement->organization_id)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->exists();
    }

    public function approve(User $user, CommissionAgreement $agreement): bool
    {
        $member = OrganizationMember::query()
            ->where('organization_id', $agreement->organization_id)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->with('role.permissions')
            ->first();

        return $member !== null && $member->hasPermission('commissions.approve');
    }
}
