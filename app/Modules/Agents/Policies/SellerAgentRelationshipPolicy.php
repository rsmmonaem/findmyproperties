<?php

namespace App\Modules\Agents\Policies;

use App\Models\OrganizationMember;
use App\Models\SellerAgentRelationship;
use App\Models\User;

class SellerAgentRelationshipPolicy
{
    public function view(User $user, SellerAgentRelationship $relationship): bool
    {
        if ($relationship->agent_user_id === $user->id) {
            return true;
        }

        return OrganizationMember::query()
            ->where('organization_id', $relationship->organization_id)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->exists();
    }
}
