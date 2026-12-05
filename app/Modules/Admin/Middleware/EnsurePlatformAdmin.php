<?php

namespace App\Modules\Admin\Middleware;

use App\Modules\AuditSecurity\Services\SecurityEventLogger;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePlatformAdmin
{
    public function __construct(
        private readonly SecurityEventLogger $securityEvents,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || $user->is_platform_admin !== true || $user->status !== 'active') {
            $this->securityEvents->record(
                eventType: 'unauthorized_admin_access_attempt',
                severity: 'high',
                context: [
                    'path' => $request->path(),
                    'method' => $request->method(),
                    'active_persona' => $user?->active_persona,
                    'is_platform_admin' => $user?->is_platform_admin ?? false,
                ],
                user: $user,
                request: $request,
            );

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'Forbidden. Platform administrator access is required.',
                ], 403);
            }

            abort(403, 'Forbidden. Platform administrator access is required.');
        }

        return $next($request);
    }
}
