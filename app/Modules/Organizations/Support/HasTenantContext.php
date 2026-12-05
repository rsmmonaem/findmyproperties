<?php

namespace App\Modules\Organizations\Support;

use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Modules\Organizations\Services\TenantContext;
use Illuminate\Http\Request;

trait HasTenantContext
{
    protected function tenantOrganization(Request $request): Organization
    {
        $organization = $request->attributes->get('tenant_organization');
        if ($organization instanceof Organization) {
            return $organization;
        }

        $resolved = app(TenantContext::class)->resolve($request->user(), $request);
        if (! $resolved) {
            abort(403, 'No active organization context.');
        }

        return $resolved['organization'];
    }

    protected function tenantMember(Request $request): OrganizationMember
    {
        $member = $request->attributes->get('tenant_member');
        if ($member instanceof OrganizationMember) {
            return $member;
        }

        $resolved = app(TenantContext::class)->resolve($request->user(), $request);
        if (! $resolved) {
            abort(403, 'No active organization membership.');
        }

        return $resolved['member'];
    }
}
