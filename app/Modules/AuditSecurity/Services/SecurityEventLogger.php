<?php

namespace App\Modules\AuditSecurity\Services;

use App\Models\SecurityEvent;
use App\Models\User;
use Illuminate\Http\Request;

class SecurityEventLogger
{
    /**
     * Allowed security event severities matching database constraint.
     *
     * @var list<string>
     */
    private const SEVERITIES = ['info', 'warning', 'high', 'critical'];

    /**
     * Record a platform security event.
     *
     * @param  array<string, mixed>  $context
     */
    public function record(
        string $eventType,
        string $severity = 'info',
        array $context = [],
        ?User $user = null,
        ?Request $request = null,
    ): SecurityEvent {
        $resolvedRequest = $request ?? (app()->bound('request') ? request() : null);
        $resolvedUser = $user ?? ($resolvedRequest?->user() instanceof User ? $resolvedRequest->user() : null);
        $safeSeverity = in_array($severity, self::SEVERITIES, true) ? $severity : 'info';

        return SecurityEvent::create([
            'user_id' => $resolvedUser?->id,
            'event_type' => mb_substr($eventType, 0, 80),
            'severity' => $safeSeverity,
            'ip_address' => $resolvedRequest?->ip(),
            'user_agent' => $resolvedRequest?->userAgent() !== null ? mb_substr((string) $resolvedRequest->userAgent(), 0, 500) : null,
            'context' => $context,
            'created_at' => now(),
        ]);
    }
}
