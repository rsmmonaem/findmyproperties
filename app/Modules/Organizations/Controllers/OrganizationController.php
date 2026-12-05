<?php

namespace App\Modules\Organizations\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Organizations\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OrganizationController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {}

    public function switch(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'organization_id' => ['required', 'uuid'],
        ]);

        $membership = $this->tenantContext->switchOrganization(
            $request->user(),
            $validated['organization_id'],
            $request
        );

        if (! $membership) {
            abort(403, 'You do not belong to the requested organization.');
        }

        return redirect()->route('crm.dashboard')
            ->with('status', 'Switched organization workspace to '.$membership->organization->name.'.');
    }
}
