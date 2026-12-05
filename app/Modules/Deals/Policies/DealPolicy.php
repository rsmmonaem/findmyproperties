<?php

namespace App\Modules\Deals\Policies;

use App\Models\Deal;
use App\Models\OrganizationMember;
use App\Models\User;

class DealPolicy
{
    public function view(User $user, Deal $deal): bool
    {
        if ($deal->agent_user_id === $user->id || $deal->buyer_user_id === $user->id) {
            return true;
        }

        return OrganizationMember::query()
            ->where('organization_id', $deal->organization_id)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->exists();
    }

    public function update(User $user, Deal $deal): bool
    {
        if ($deal->agent_user_id === $user->id) {
            return true;
        }

        $member = OrganizationMember::query()
            ->where('organization_id', $deal->organization_id)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->with('role.permissions')
            ->first();

        return $member !== null && $member->hasPermission('commissions.approve');
    }
}
