<?php

namespace App\Modules\SellerCrm\Policies;

use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Property;
use App\Models\User;

class PropertyPolicy
{
    public function viewAny(User $user, Organization $organization): bool
    {
        return $this->activeMember($user, $organization->id)?->hasPermission('listings.view') ?? false;
    }

    public function view(User $user, Property $property): bool
    {
        return $this->activeMember($user, $property->organization_id)?->hasPermission('listings.view') ?? false;
    }

    public function create(User $user, Organization $organization): bool
    {
        return $this->activeMember($user, $organization->id)?->hasPermission('listings.create') ?? false;
    }

    public function update(User $user, Property $property): bool
    {
        return $this->activeMember($user, $property->organization_id)?->hasPermission('listings.create') ?? false;
    }

    public function publish(User $user, Property $property): bool
    {
        return $this->activeMember($user, $property->organization_id)?->hasPermission('listings.publish') ?? false;
    }

    public function delete(User $user, Property $property): bool
    {
        $member = $this->activeMember($user, $property->organization_id);
        if (! $member) {
            return false;
        }

        return $member->hasPermission('listings.publish') || $member->hasPermission('listings.create');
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
