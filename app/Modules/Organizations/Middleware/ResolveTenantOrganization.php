<?php

namespace App\Modules\Organizations\Middleware;

use App\Modules\Organizations\Services\TenantContext;
use App\Modules\Organizations\Support\WorkspacePolicyRegistrar;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenantOrganization
{
    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        WorkspacePolicyRegistrar::register();

        $user = $request->user();
        if (! $user) {
            abort(403, 'Authentication required.');
        }

        $resolved = $this->tenantContext->resolve($user, $request);
        if (! $resolved) {
            abort(403, 'No active seller organization membership found for your account.');
        }

        $request->attributes->set('tenant_organization', $resolved['organization']);
        $request->attributes->set('tenant_member', $resolved['member']);

        return $next($request);
    }
}
