<?php

namespace App\Modules\Organizations\Services;

use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;
use Illuminate\Http\Request;

class TenantContext
{
    public const SESSION_KEY = 'current_organization_id';

    /**
     * Resolve the active organization and membership for the given user.
     * Enforces strict membership validation so users can never bind to foreign tenants.
     *
     * @return array{organization: Organization, member: OrganizationMember}|null
     */
    public function resolve(User $user, ?Request $request = null): ?array
    {
        $requestedOrgId = $request?->session()->get(self::SESSION_KEY);

        if (is_string($requestedOrgId) && $requestedOrgId !== '') {
            $membership = $this->findActiveMembership($user, $requestedOrgId);
            if ($membership && $membership->organization) {
                return [
                    'organization' => $membership->organization,
                    'member' => $membership,
                ];
            }
        }

        $membership = OrganizationMember::query()
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->whereHas('organization', fn ($query) => $query->where('status', 'active'))
            ->with(['organization', 'role.permissions'])
            ->orderBy('created_at')
            ->get()
            ->sortBy(fn (OrganizationMember $member) => $member->organization?->owner_user_id === $user->id ? 0 : 1)
            ->first();

        if (! $membership || ! $membership->organization) {
            return null;
        }

        if ($request && $request->hasSession()) {
            $request->session()->put(self::SESSION_KEY, $membership->organization->id);
        }

        return [
            'organization' => $membership->organization,
            'member' => $membership,
        ];
    }

    public function findActiveMembership(User $user, string $organizationId): ?OrganizationMember
    {
        return OrganizationMember::query()
            ->where('user_id', $user->id)
            ->where('organization_id', $organizationId)
            ->where('status', 'active')
            ->whereHas('organization', fn ($query) => $query->where('status', 'active'))
            ->with(['organization', 'role.permissions'])
            ->first();
    }

    public function switchOrganization(User $user, string $organizationId, Request $request): ?OrganizationMember
    {
        $membership = $this->findActiveMembership($user, $organizationId);
        if (! $membership) {
            return null;
        }

        if ($request->hasSession()) {
            $request->session()->put(self::SESSION_KEY, $membership->organization_id);
        }

        return $membership;
    }
}
