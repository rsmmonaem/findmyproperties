<?php

namespace App\Modules\Analytics\Services;

use App\Models\AnalyticsEvent;
use App\Models\ConsentRecord;
use App\Models\User;
use App\Modules\Analytics\Support\AnalyticsEventDictionary;
use InvalidArgumentException;

class FirstPartyAnalyticsService
{
    /**
     * Recursively strip forbidden PII keys and inline contact patterns from event properties.
     *
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    public function sanitizeProperties(array $properties): array
    {
        $sanitized = [];

        foreach ($properties as $key => $value) {
            if (is_string($key) && in_array(strtolower(trim($key)), AnalyticsEventDictionary::FORBIDDEN_PII_KEYS, true)) {
                continue;
            }

            if (is_array($value)) {
                $cleanedNested = $this->sanitizeProperties($value);
                if ($cleanedNested !== []) {
                    $sanitized[$key] = $cleanedNested;
                }

                continue;
            }

            if (is_string($value)) {
                $sanitized[$key] = $this->redactInlinePii($value);

                continue;
            }

            if (is_int($value) || is_float($value) || is_bool($value) || $value === null) {
                $sanitized[$key] = $value;
            }
        }

        return $sanitized;
    }

    /**
     * Persist a validated, zero-PII first-party analytics event.
     *
     * @param  array<string, mixed>  $payload
     */
    public function track(
        string $eventName,
        array $payload = [],
        ?User $user = null,
        ?string $sessionId = null,
    ): AnalyticsEvent {
        if (! in_array($eventName, AnalyticsEventDictionary::ALLOWED_EVENTS, true)) {
            throw new InvalidArgumentException("Unsupported analytics event [{$eventName}].");
        }

        $rawProperties = is_array($payload['properties'] ?? null) ? $payload['properties'] : [];
        $sanitizedProperties = $this->sanitizeProperties($rawProperties);

        $persona = $payload['active_persona'] ?? $user?->active_persona;
        if (! in_array($persona, ['buyer', 'seller', 'agent'], true)) {
            $persona = null;
        }

        return AnalyticsEvent::create([
            'user_id' => $user?->id,
            'session_id' => $sessionId !== null ? mb_substr($sessionId, 0, 100) : null,
            'event_name' => $eventName,
            'active_persona' => $persona,
            'route_name' => isset($payload['route_name']) ? mb_substr((string) $payload['route_name'], 0, 120) : null,
            'utm_source' => isset($payload['utm_source']) ? mb_substr((string) $payload['utm_source'], 0, 100) : null,
            'utm_medium' => isset($payload['utm_medium']) ? mb_substr((string) $payload['utm_medium'], 0, 100) : null,
            'utm_campaign' => isset($payload['utm_campaign']) ? mb_substr((string) $payload['utm_campaign'], 0, 100) : null,
            'division_slug' => isset($payload['division_slug']) ? mb_substr((string) $payload['division_slug'], 0, 80) : null,
            'district_slug' => isset($payload['district_slug']) ? mb_substr((string) $payload['district_slug'], 0, 80) : null,
            'properties' => $sanitizedProperties,
            'created_at' => now(),
        ]);
    }

    /**
     * Record a consent preference without storing raw IP addresses.
     *
     * @param  array<string, mixed>  $data
     */
    public function recordConsent(
        array $data,
        ?User $user = null,
        ?string $sessionId = null,
        ?string $ipAddress = null,
    ): ConsentRecord {
        return ConsentRecord::create([
            'user_id' => $user?->id,
            'session_id' => $sessionId !== null ? mb_substr($sessionId, 0, 100) : null,
            'consent_type' => mb_substr((string) $data['consent_type'], 0, 50),
            'granted' => (bool) $data['granted'],
            'policy_version' => mb_substr((string) ($data['policy_version'] ?? '2026.1'), 0, 20),
            'ip_hash' => $ipAddress !== null ? hash('sha256', $ipAddress) : null,
            'details' => $this->sanitizeProperties(is_array($data['details'] ?? null) ? $data['details'] : []),
            'created_at' => now(),
        ]);
    }

    private function redactInlinePii(string $value): string
    {
        $clean = preg_replace('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', '[REDACTED_EMAIL]', $value) ?? $value;
        $clean = preg_replace('/(?:\+?880|0)1[3-9][\d\-\s]{7,10}/', '[REDACTED_PHONE]', $clean) ?? $clean;

        return mb_substr($clean, 0, 500);
    }
}
