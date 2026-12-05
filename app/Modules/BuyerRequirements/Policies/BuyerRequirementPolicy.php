<?php

namespace App\Modules\BuyerRequirements\Policies;

use App\Models\BuyerRequirement;
use App\Models\User;

class BuyerRequirementPolicy
{
    public function view(User $user, BuyerRequirement $requirement): bool
    {
        if ($requirement->user_id === $user->id) {
            return true;
        }

        if ($requirement->status !== 'active') {
            return false;
        }

        return $user->active_persona === 'agent' || $user->active_persona === 'seller';
    }

    public function update(User $user, BuyerRequirement $requirement): bool
    {
        return $requirement->user_id === $user->id;
    }

    public function delete(User $user, BuyerRequirement $requirement): bool
    {
        return $requirement->user_id === $user->id;
    }
}
