<?php

namespace App\Modules\IdentityAuth\Services;

use App\Models\AgentProfile;
use App\Models\AuditLog;
use App\Models\PersonaHistory;
use App\Models\SecurityEvent;
use App\Models\User;
use App\Models\UserPersona;
use App\Models\UserProfile;
use App\Modules\Notifications\Services\EmailDeliveryAuditService;
use App\Modules\Organizations\Services\OrganizationProvisioningService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function __construct(
        private readonly OrganizationProvisioningService $organizationProvisioningService,
        private readonly EmailDeliveryAuditService $emailDeliveryAudit,
    ) {}

    /**
     * Authenticate an active user by email or phone with brute-force rate limiting.
     *
     * @throws ValidationException
     */
    public function attemptLogin(string $identifier, string $password, bool $remember, Request $request): User
    {
        $normalized = Str::lower(trim($identifier));
        $throttleKey = $normalized.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            SecurityEvent::create([
                'event_type' => 'login_rate_limited',
                'severity' => 'warning',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'context' => ['identifier_hash' => hash('sha256', $normalized), 'retry_after' => $seconds],
            ]);

            throw ValidationException::withMessages([
                'login' => "Too many login attempts. Please try again in {$seconds} seconds.",
            ]);
        }

        $user = filter_var($identifier, FILTER_VALIDATE_EMAIL)
            ? User::whereRaw('LOWER(email) = ?', [$normalized])->first()
            : User::where('phone', trim($identifier))->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            RateLimiter::hit($throttleKey, 60);

            SecurityEvent::create([
                'user_id' => $user?->id,
                'event_type' => 'login_failed',
                'severity' => 'warning',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'context' => ['identifier_hash' => hash('sha256', $normalized)],
            ]);

            throw ValidationException::withMessages([
                'login' => 'The provided credentials do not match our records.',
            ]);
        }

        if ($user->status !== 'active') {
            SecurityEvent::create([
                'user_id' => $user->id,
                'event_type' => 'login_blocked_inactive_account',
                'severity' => 'high',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'context' => ['status' => $user->status],
            ]);

            throw ValidationException::withMessages([
                'login' => 'Your account is currently '.$user->status.'. Please contact support.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        Auth::login($user, $remember);
        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now()])->save();

        SecurityEvent::create([
            'user_id' => $user->id,
            'event_type' => 'login_succeeded',
            'severity' => 'info',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'context' => ['active_persona' => $user->active_persona],
        ]);

        $this->emailDeliveryAudit->sendLoginNotification($user, $request);

        return $user;
    }

    /**
     * Register a new user, provision their initial UserPersona + PersonaHistory,
     * and create default Seller Organization or Agent Profile as applicable.
     *
     * @param  array<string, mixed>  $data
     */
    public function register(array $data, Request $request): User
    {
        $user = DB::transaction(function () use ($data, $request): User {
            $signupPersona = $data['signup_persona'];

            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
                'signup_persona' => $signupPersona,
                'active_persona' => $signupPersona,
                'locale' => 'en',
                'status' => 'active',
                'password' => $data['password'],
                'last_login_at' => now(),
            ]);

            UserProfile::create([
                'user_id' => $user->id,
                'whatsapp_number' => $user->phone,
                'city' => 'Dhaka',
            ]);

            UserPersona::create([
                'user_id' => $user->id,
                'persona' => $signupPersona,
                'status' => 'active',
                'completion_pct' => 45,
                'activated_at' => now(),
            ]);

            PersonaHistory::create([
                'user_id' => $user->id,
                'from_persona' => null,
                'to_persona' => $signupPersona,
                'action' => 'signup_created',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'metadata' => ['signup_persona' => $signupPersona],
            ]);

            $organization = null;
            if ($signupPersona === 'seller') {
                $organization = $this->organizationProvisioningService->provisionDefaultOrganization(
                    $user,
                    $data['organization_name'] ?? null,
                    $data['organization_type'] ?? 'individual'
                );
            }

            if ($signupPersona === 'agent') {
                AgentProfile::create([
                    'user_id' => $user->id,
                    'agency_name' => $data['agency_name'] ?? ($user->name.' Realty Advisory'),
                    'license_number' => $data['license_number'] ?? null,
                    'verification_status' => 'pending',
                ]);
            }

            AuditLog::create([
                'actor_user_id' => $user->id,
                'organization_id' => $organization?->id,
                'action' => 'user.registered',
                'auditable_type' => User::class,
                'auditable_id' => $user->id,
                'new_values' => [
                    'signup_persona' => $signupPersona,
                    'organization_id' => $organization?->id,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            Auth::login($user);
            $request->session()->regenerate();

            return $user;
        });

        $this->emailDeliveryAudit->sendVerificationWelcome($user, $request);

        return $user;
    }

    public function logout(Request $request): void
    {
        Auth::logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }
    }
}
