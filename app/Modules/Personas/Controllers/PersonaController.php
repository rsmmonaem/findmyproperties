<?php

namespace App\Modules\Personas\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Personas\Requests\SwitchPersonaRequest;
use App\Modules\Personas\Services\PersonaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class PersonaController extends Controller
{
    public function __construct(
        private readonly PersonaService $personaService,
    ) {}

    public function switch(SwitchPersonaRequest $request): RedirectResponse|JsonResponse
    {
        $user = $this->personaService->switchPersona(
            $request->user(),
            $request->validated('persona'),
            $request
        );

        $redirectUrl = $this->personaService->dashboardRouteForPersona($user->active_persona);

        if ($request->expectsJson()) {
            return response()->json([
                'active_persona' => $user->active_persona,
                'signup_persona' => $user->signup_persona,
                'is_platform_admin' => $user->is_platform_admin,
                'redirect_url' => $redirectUrl,
            ]);
        }

        return redirect($redirectUrl)
            ->with('status', 'Switched active workspace persona to '.ucfirst($user->active_persona).'.');
    }
}
