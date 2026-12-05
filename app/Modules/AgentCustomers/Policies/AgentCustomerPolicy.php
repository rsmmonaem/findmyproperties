<?php

namespace App\Modules\AgentCustomers\Policies;

use App\Models\AgentCustomer;
use App\Models\User;

class AgentCustomerPolicy
{
    public function view(User $user, AgentCustomer $customer): bool
    {
        return $customer->agent_user_id === $user->id;
    }

    public function update(User $user, AgentCustomer $customer): bool
    {
        return $customer->agent_user_id === $user->id;
    }

    public function delete(User $user, AgentCustomer $customer): bool
    {
        return $customer->agent_user_id === $user->id;
    }
}
