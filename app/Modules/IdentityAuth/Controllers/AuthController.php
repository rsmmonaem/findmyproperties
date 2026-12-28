<?php

namespace App\Modules\IdentityAuth\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\IdentityAuth\Requests\LoginRequest;
use App\Modules\IdentityAuth\Requests\RegisterRequest;
use App\Modules\IdentityAuth\Services\AuthService;
use App\Modules\Personas\Services\PersonaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService,
        private readonly PersonaService $personaService,
    ) {}

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $user = $this->authService->attemptLogin(
            $request->validated('login'),
            $request->validated('password'),
            (bool) $request->boolean('remember'),
            $request
        );

        $target = $user->is_platform_admin
            ? route('admin.dashboard')
            : $this->personaService->dashboardRouteForPersona($user->active_persona);

        return redirect()->intended($target)
            ->with('status', 'Welcome back, '.$user->name.'.');
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(RegisterRequest $request): RedirectResponse
    {
        $user = $this->authService->register($request->validated(), $request);

        return redirect(
            $this->personaService->dashboardRouteForPersona($user->active_persona)
        )->with('status', 'Account created! Your '.ucfirst($user->active_persona).' workspace is ready.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $this->authService->logout($request);

        return redirect()->route('login')
            ->with('status', 'আপনি সফলভাবে সাইন আউট (Logout) করেছেন। আবার প্রবেশ করতে আপনার অ্যাকাউন্টে লগইন করুন।');
    }
}
