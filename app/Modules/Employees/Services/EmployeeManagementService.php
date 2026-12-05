<?php

namespace App\Modules\Employees\Services;

use App\Models\AuditLog;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\OrganizationPermission;
use App\Models\OrganizationRole;
use App\Models\PersonaHistory;
use App\Models\PlatformNotification;
use App\Models\User;
use App\Models\UserPersona;
use App\Models\UserProfile;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class EmployeeManagementService
{
    /**
     * Add or invite an employee to an organization with strict role & tenant validation.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function addEmployee(Organization $organization, User $actor, array $data, Request $request): OrganizationMember
    {
        return DB::transaction(function () use ($organization, $actor, $data, $request): OrganizationMember {
            $role = OrganizationRole::query()
                ->where(fn (Builder $q) => $q->whereNull('organization_id')->orWhere('organization_id', $organization->id))
                ->find($data['role_id']);

            if (! $role) {
                throw new AuthorizationException('Selected role does not belong to this organization.');
            }

            $user = $this->findOrCreateEmployeeUser($data, $request);

            $existing = OrganizationMember::query()
                ->where('organization_id', $organization->id)
                ->where('user_id', $user->id)
                ->first();

            if ($existing && $existing->status !== 'deactivated') {
                throw ValidationException::withMessages([
                    'email' => 'This user is already a member of '.$organization->name.'.',
                ]);
            }

            $permissionsOverrides = $this->sanitizePermissionOverrides($data['permissions'] ?? null);
            $status = $data['status'] ?? 'active';

            if ($existing) {
                $existing->update([
                    'role_id' => $role->id,
                    'job_title' => $data['job_title'] ?? $existing->job_title,
                    'status' => $status,
                    'permissions_json' => $permissionsOverrides,
                    'invited_by' => $actor->id,
                    'invited_at' => now(),
                    'joined_at' => $status === 'active' ? ($existing->joined_at ?? now()) : null,
                    'receives_round_robin_leads' => (bool) ($data['receives_round_robin_leads'] ?? true),
                ]);
                $member = $existing;
            } else {
                $member = OrganizationMember::create([
                    'organization_id' => $organization->id,
                    'user_id' => $user->id,
                    'role_id' => $role->id,
                    'job_title' => $data['job_title'] ?? $role->name,
                    'status' => $status,
                    'permissions_json' => $permissionsOverrides,
                    'invited_by' => $actor->id,
                    'invited_at' => now(),
                    'joined_at' => $status === 'active' ? now() : null,
                    'receives_round_robin_leads' => (bool) ($data['receives_round_robin_leads'] ?? true),
                ]);
            }

            AuditLog::create([
                'actor_user_id' => $actor->id,
                'organization_id' => $organization->id,
                'action' => 'employee.added',
                'auditable_type' => OrganizationMember::class,
                'auditable_id' => $member->id,
                'new_values' => [
                    'user_id' => $user->id,
                    'role_slug' => $role->slug,
                    'status' => $status,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            if ($user->id !== $actor->id) {
                PlatformNotification::create([
                    'type' => 'App\\Notifications\\OrganizationInviteNotification',
                    'notifiable_type' => User::class,
                    'notifiable_id' => $user->id,
                    'organization_id' => $organization->id,
                    'channel' => 'in_app',
                    'data' => [
                        'title' => 'Added to '.$organization->name,
                        'body' => "Role: {$role->name}. Your Seller CRM access is ready.",
                        'action_url' => route('crm.dashboard'),
                    ],
                ]);
            }

            return $member->fresh(['user', 'role']);
        });
    }

    /**
     * Update an existing employee's role, status, round-robin setting, or permission overrides.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function updateEmployee(
        Organization $organization,
        OrganizationMember $targetMember,
        User $actor,
        array $data,
        Request $request
    ): OrganizationMember {
        if ($targetMember->organization_id !== $organization->id) {
            throw new AuthorizationException('Employee does not belong to your organization.');
        }

        if ($targetMember->user_id === $organization->owner_user_id && $data['status'] === 'deactivated') {
            throw ValidationException::withMessages([
                'status' => 'The organization owner cannot be deactivated.',
            ]);
        }

        return DB::transaction(function () use ($organization, $targetMember, $actor, $data, $request): OrganizationMember {
            $role = OrganizationRole::query()
                ->where(fn (Builder $q) => $q->whereNull('organization_id')->orWhere('organization_id', $organization->id))
                ->find($data['role_id']);

            if (! $role) {
                throw new AuthorizationException('Selected role does not belong to this organization.');
            }

            $oldValues = [
                'role_id' => $targetMember->role_id,
                'status' => $targetMember->status,
                'receives_round_robin_leads' => $targetMember->receives_round_robin_leads,
            ];

            $permissionsOverrides = array_key_exists('permissions', $data)
                ? $this->sanitizePermissionOverrides($data['permissions'])
                : $targetMember->permissions_json;

            $targetMember->update([
                'role_id' => $role->id,
                'job_title' => $data['job_title'] ?? $targetMember->job_title,
                'status' => $data['status'],
                'receives_round_robin_leads' => (bool) ($data['receives_round_robin_leads'] ?? false),
                'permissions_json' => $permissionsOverrides,
                'joined_at' => $data['status'] === 'active' ? ($targetMember->joined_at ?? now()) : $targetMember->joined_at,
            ]);

            AuditLog::create([
                'actor_user_id' => $actor->id,
                'organization_id' => $organization->id,
                'action' => $data['status'] === 'deactivated' ? 'employee.deactivated' : 'employee.updated',
                'auditable_type' => OrganizationMember::class,
                'auditable_id' => $targetMember->id,
                'old_values' => $oldValues,
                'new_values' => [
                    'role_id' => $role->id,
                    'role_slug' => $role->slug,
                    'status' => $data['status'],
                    'receives_round_robin_leads' => (bool) ($data['receives_round_robin_leads'] ?? false),
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return $targetMember->fresh(['user', 'role']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function findOrCreateEmployeeUser(array $data, Request $request): User
    {
        $user = null;
        if (! empty($data['email'])) {
            $user = User::whereRaw('LOWER(email) = ?', [strtolower($data['email'])])->first();
        }
        if (! $user && ! empty($data['phone'])) {
            $user = User::where('phone', $data['phone'])->first();
        }

        if ($user) {
            if (! $user->hasActivePersona('seller')) {
                UserPersona::firstOrCreate(
                    ['user_id' => $user->id, 'persona' => 'seller'],
                    ['status' => 'active', 'completion_pct' => 50, 'activated_at' => now()]
                );

                PersonaHistory::create([
                    'user_id' => $user->id,
                    'from_persona' => $user->active_persona,
                    'to_persona' => 'seller',
                    'action' => 'activated',
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'metadata' => ['via' => 'organization_employee_invite'],
                ]);
            }

            return $user;
        }

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'signup_persona' => 'seller',
            'active_persona' => 'seller',
            'locale' => 'en',
            'status' => 'active',
            'password' => $data['password'] ?? Str::random(24),
        ]);

        UserProfile::create([
            'user_id' => $user->id,
            'whatsapp_number' => $user->phone,
            'city' => 'Dhaka',
        ]);

        UserPersona::create([
            'user_id' => $user->id,
            'persona' => 'seller',
            'status' => 'active',
            'completion_pct' => 50,
            'activated_at' => now(),
        ]);

        PersonaHistory::create([
            'user_id' => $user->id,
            'from_persona' => null,
            'to_persona' => 'seller',
            'action' => 'signup_created',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'metadata' => ['via' => 'organization_employee_invite'],
        ]);

        return $user;
    }

    /**
     * @param  array<string, mixed>|null  $permissions
     * @return array<string, bool>|null
     */
    private function sanitizePermissionOverrides(?array $permissions): ?array
    {
        if (! is_array($permissions) || $permissions === []) {
            return null;
        }

        $validKeys = OrganizationPermission::pluck('key')->all();
        $clean = [];
        foreach ($permissions as $key => $allowed) {
            if (in_array($key, $validKeys, true)) {
                $clean[$key] = (bool) $allowed;
            }
        }

        return $clean !== [] ? $clean : null;
    }
}
