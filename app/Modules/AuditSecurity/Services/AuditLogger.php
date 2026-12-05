<?php

namespace App\Modules\AuditSecurity\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class AuditLogger
{
    /**
     * Keys that must never be persisted into audit logs.
     *
     * @var list<string>
     */
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'remember_token',
        'storage_key',
        'token',
        'secret',
        'api_key',
    ];

    /**
     * Record an immutable audit log entry.
     *
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function log(
        string $action,
        ?Model $auditable = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $organizationId = null,
        ?User $actor = null,
        ?Request $request = null,
    ): AuditLog {
        $resolvedRequest = $request ?? (app()->bound('request') ? request() : null);
        $resolvedActor = $actor ?? ($resolvedRequest?->user() instanceof User ? $resolvedRequest->user() : null);

        return AuditLog::create([
            'actor_user_id' => $resolvedActor?->id,
            'organization_id' => $organizationId,
            'action' => mb_substr($action, 0, 100),
            'auditable_type' => $auditable !== null ? $auditable->getMorphClass() : null,
            'auditable_id' => $auditable?->getKey(),
            'old_values' => $oldValues !== null ? $this->redactSensitive($oldValues) : null,
            'new_values' => $newValues !== null ? $this->redactSensitive($newValues) : null,
            'ip_address' => $resolvedRequest?->ip(),
            'user_agent' => $resolvedRequest?->userAgent() !== null ? mb_substr((string) $resolvedRequest->userAgent(), 0, 500) : null,
            'created_at' => now(),
        ]);
    }

    /**
     * Recursively strip sensitive fields from audit snapshots.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function redactSensitive(array $values): array
    {
        $clean = [];

        foreach ($values as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), self::SENSITIVE_KEYS, true)) {
                continue;
            }

            $clean[$key] = is_array($value) ? $this->redactSensitive($value) : $value;
        }

        return $clean;
    }
}
