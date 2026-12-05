<?php

namespace App\Modules\Personas\Middleware;

use App\Modules\Organizations\Support\WorkspacePolicyRegistrar;
use App\Modules\Personas\Services\PersonaService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActivePersona
{
    public function handle(Request $request, Closure $next, string ...$personas): Response
    {
        WorkspacePolicyRegistrar::register();

        $user = $request->user();
        if (! $user) {
            abort(403, 'Authentication required.');
        }

        if ($personas !== [] && ! in_array($user->active_persona, $personas, true)) {
            if ($request->isMethod('GET') && ! $request->expectsJson()) {
                $targetPersona = $personas[0];
                app(PersonaService::class)->switchPersona($user, $targetPersona, $request);
                session()->flash('status', 'Switched active persona to '.ucfirst($targetPersona).'.');

                return $next($request);
            }

            abort(403, sprintf(
                'This workspace requires the %s persona. Switch your active persona first.',
                implode(' or ', array_map('ucfirst', $personas))
            ));
        }

        return $next($request);
    }
}
