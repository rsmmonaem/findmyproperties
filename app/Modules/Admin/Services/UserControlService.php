<?php

namespace App\Modules\Admin\Services;

use App\Models\User;
use App\Models\UserRestriction;
use App\Models\UserStatusHistory;
use App\Modules\AuditSecurity\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UserControlService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function updateStatus(
        User $target,
        string $newStatus,
        string $reason,
        User $admin,
        ?Request $request = null,
    ): User {
        if ($target->id === $admin->id && in_array($newStatus, ['blocked', 'suspended', 'deactivated'], true)) {
            throw ValidationException::withMessages([
                'user' => 'You cannot block, suspend, or deactivate your own Super Admin account.',
            ]);
        }

        if ($target->is_platform_admin && in_array($newStatus, ['blocked', 'suspended', 'deactivated'], true)) {
            $activeAdmins = User::where('is_platform_admin', true)->where('status', 'active')->count();
            if ($activeAdmins <= 1) {
                throw ValidationException::withMessages([
                    'user' => 'Cannot restrict the last active Super Admin account.',
                ]);
            }
        }

        return DB::transaction(function () use ($target, $newStatus, $reason, $admin, $request) {
            $oldStatus = $target->status;
            $revokeSessions = in_array($newStatus, ['blocked', 'suspended', 'deactivated'], true);

            $target->update(['status' => $newStatus]);

            if ($revokeSessions) {
                DB::table('sessions')->where('user_id', $target->id)->delete();

                UserRestriction::create([
                    'user_id' => $target->id,
                    'restriction_type' => $newStatus,
                    'reason' => $reason,
                    'is_active' => true,
                    'imposed_by' => $admin->id,
                ]);
            } else {
                UserRestriction::where('user_id', $target->id)
                    ->where('is_active', true)
                    ->update([
                        'is_active' => false,
                        'lifted_by' => $admin->id,
                        'lifted_at' => now(),
                    ]);
            }

            UserStatusHistory::create([
                'user_id' => $target->id,
                'from_status' => $oldStatus,
                'to_status' => $newStatus,
                'reason' => $reason,
                'actor_user_id' => $admin->id,
                'ip_address' => $request?->ip(),
                'sessions_revoked' => $revokeSessions,
                'created_at' => now(),
            ]);

            $this->auditLogger->log(
                action: "user.status.{$newStatus}",
                auditable: $target,
                oldValues: ['status' => $oldStatus],
                newValues: ['status' => $newStatus, 'reason' => $reason, 'sessions_revoked' => $revokeSessions],
                actor: $admin,
                request: $request,
            );

            return $target->fresh();
        });
    }
}
