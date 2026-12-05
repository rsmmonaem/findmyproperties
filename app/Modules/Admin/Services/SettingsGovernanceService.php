<?php

namespace App\Modules\Admin\Services;

use App\Models\FeatureFlag;
use App\Models\GtmConfiguration;
use App\Models\GtmConfigurationVersion;
use App\Models\PlatformSetting;
use App\Models\SettingVersion;
use App\Models\User;
use App\Modules\AuditSecurity\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SettingsGovernanceService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function updateSetting(
        PlatformSetting $setting,
        ?string $newValue,
        string $reason,
        User $admin,
        ?Request $request = null,
    ): PlatformSetting {
        if ($newValue !== null && preg_match('/<\s*script|<\?\s*php/i', $newValue)) {
            throw ValidationException::withMessages([
                'value' => 'Executable script or PHP tags are strictly forbidden in platform settings.',
            ]);
        }

        return DB::transaction(function () use ($setting, $newValue, $reason, $admin, $request) {
            $oldValue = $setting->value;
            $nextVersion = $setting->current_version + 1;

            $setting->update([
                'value' => $newValue,
                'current_version' => $nextVersion,
                'updated_by' => $admin->id,
            ]);

            SettingVersion::create([
                'platform_setting_id' => $setting->id,
                'version' => $nextVersion,
                'old_value' => $oldValue,
                'new_value' => $newValue,
                'changed_by' => $admin->id,
                'reason' => $reason,
                'created_at' => now(),
            ]);

            $this->auditLogger->log(
                action: 'setting.updated',
                auditable: $setting,
                oldValues: ['key' => $setting->key, 'value' => $oldValue],
                newValues: ['key' => $setting->key, 'value' => $newValue, 'version' => $nextVersion],
                actor: $admin,
                request: $request,
            );

            return $setting->fresh();
        });
    }

    public function toggleFeatureFlag(FeatureFlag $flag, User $admin, ?Request $request = null): FeatureFlag
    {
        $old = $flag->is_enabled;
        $flag->update([
            'is_enabled' => ! $old,
            'updated_by' => $admin->id,
        ]);

        $this->auditLogger->log(
            action: 'feature_flag.toggled',
            auditable: $flag,
            oldValues: ['key' => $flag->key, 'is_enabled' => $old],
            newValues: ['key' => $flag->key, 'is_enabled' => ! $old],
            actor: $admin,
            request: $request,
        );

        return $flag->fresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateGtmConfig(GtmConfiguration $config, array $data, User $admin, ?Request $request = null): GtmConfiguration
    {
        $containerId = $data['container_id'] ?? null;
        if ($containerId !== null && $containerId !== '' && ! preg_match('/^GTM-[A-Z0-9]{4,12}$/', $containerId)) {
            throw ValidationException::withMessages([
                'container_id' => 'GTM Container ID must match format GTM-XXXXXXX (uppercase alphanumeric).',
            ]);
        }

        return DB::transaction(function () use ($config, $data, $containerId, $admin, $request) {
            $nextVersion = $config->version + 1;
            $oldSnapshot = $config->toArray();

            $config->update([
                'is_enabled' => (bool) ($data['is_enabled'] ?? false),
                'container_id' => $containerId ?: null,
                'domain_mapping' => $data['domain_mapping'] ?? $config->domain_mapping,
                'consent_required' => (bool) ($data['consent_required'] ?? true),
                'version' => $nextVersion,
                'updated_by' => $admin->id,
            ]);

            GtmConfigurationVersion::create([
                'gtm_configuration_id' => $config->id,
                'version' => $nextVersion,
                'snapshot' => $config->fresh()->toArray(),
                'changed_by' => $admin->id,
                'created_at' => now(),
            ]);

            $this->auditLogger->log(
                action: 'gtm.configuration.updated',
                auditable: $config,
                oldValues: $oldSnapshot,
                newValues: $config->fresh()->toArray(),
                actor: $admin,
                request: $request,
            );

            return $config->fresh();
        });
    }
}
