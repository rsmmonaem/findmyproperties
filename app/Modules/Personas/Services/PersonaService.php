<?php

namespace App\Modules\Personas\Services;

use App\Models\AgentProfile;
use App\Models\AuditLog;
use App\Models\PersonaHistory;
use App\Models\User;
use App\Models\UserPersona;
use App\Modules\Organizations\Services\OrganizationProvisioningService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PersonaService
{
    public const VALID_PERSONAS = ['buyer', 'seller', 'agent'];

    public function __construct(
        private readonly OrganizationProvisioningService $organizationProvisioningService,
    ) {}

    /**
     * Activate (if not yet activated) and switch the user's active_persona.
     * NEVER modifies signup_persona and NEVER grants is_platform_admin.
     *
     * @throws AuthorizationException
     */
    public function switchPersona(User $user, string $targetPersona, Request $request): User
    {
        if (! in_array($targetPersona, self::VALID_PERSONAS, true)) {
            throw new InvalidArgumentException("Invalid persona [{$targetPersona}].");
        }

        return DB::transaction(function () use ($user, $targetPersona, $request): User {
            $previousPersona = $user->active_persona;

            $existingPersona = UserPersona::query()
                ->where('user_id', $user->id)
                ->where('persona', $targetPersona)
                ->first();

            if ($existingPersona && $existingPersona->status === 'suspended') {
                throw new AuthorizationException("Your {$targetPersona} persona is currently suspended.");
            }

            $action = 'switched';
            if (! $existingPersona) {
                UserPersona::create([
                    'user_id' => $user->id,
                    'persona' => $targetPersona,
                    'status' => 'active',
                    'completion_pct' => 40,
                    'activated_at' => now(),
                ]);
                $action = 'activated';
            }

            if ($targetPersona === 'seller') {
                $hasActiveOrg = $user->organizationMemberships()
                    ->where('status', 'active')
                    ->whereHas('organization', fn ($q) => $q->where('status', 'active'))
                    ->exists();

                if (! $hasActiveOrg) {
                    $this->organizationProvisioningService->provisionDefaultOrganization($user);
                }
            }

            if ($targetPersona === 'agent' && ! $user->agentProfile()->exists()) {
                AgentProfile::create([
                    'user_id' => $user->id,
                    'agency_name' => $user->name.' Advisory',
                    'verification_status' => 'pending',
                ]);
            }

            if ($previousPersona !== $targetPersona || $action === 'activated') {
                PersonaHistory::create([
                    'user_id' => $user->id,
                    'from_persona' => $previousPersona,
                    'to_persona' => $targetPersona,
                    'action' => $action,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'metadata' => [
                        'signup_persona' => $user->signup_persona,
                        'is_platform_admin' => $user->is_platform_admin,
                    ],
                ]);

                AuditLog::create([
                    'actor_user_id' => $user->id,
                    'action' => "persona.{$action}",
                    'auditable_type' => User::class,
                    'auditable_id' => $user->id,
                    'old_values' => ['active_persona' => $previousPersona],
                    'new_values' => ['active_persona' => $targetPersona],
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);
            }

            // Explicitly update ONLY active_persona; signup_persona and is_platform_admin are untouched.
            $user->active_persona = $targetPersona;
            $user->save();

            return $user->fresh(['personas', 'organizationMemberships.organization']);
        });
    }

    public function dashboardRouteForPersona(string $persona): string
    {
        return match ($persona) {
            'seller' => route('crm.dashboard'),
            'agent' => route('agent.dashboard'),
            default => route('buyer.dashboard'),
        };
    }
}
