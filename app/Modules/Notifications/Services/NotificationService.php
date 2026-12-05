<?php

namespace App\Modules\Notifications\Services;

use App\Models\PlatformNotification;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

class NotificationService
{
    /**
     * Persist an in-app notification for a user.
     *
     * @param  array<string, mixed>  $extra
     */
    public function sendInApp(
        User $recipient,
        string $type,
        string $title,
        string $body,
        ?string $actionUrl = null,
        ?string $organizationId = null,
        array $extra = [],
    ): PlatformNotification {
        $payload = array_merge($extra, [
            'title' => $title,
            'body' => $body,
            'action_url' => $actionUrl,
        ]);

        return PlatformNotification::create([
            'type' => $type,
            'notifiable_type' => User::class,
            'notifiable_id' => $recipient->id,
            'organization_id' => $organizationId,
            'channel' => 'in_app',
            'data' => $payload,
        ]);
    }

    public function unreadCountFor(User $user): int
    {
        return PlatformNotification::query()
            ->where('notifiable_type', User::class)
            ->where('notifiable_id', $user->id)
            ->whereNull('read_at')
            ->count();
    }

    /**
     * Mark a single notification as read after strict ownership validation.
     *
     * @throws AuthorizationException
     */
    public function markAsRead(User $user, string $notificationId): PlatformNotification
    {
        $notification = PlatformNotification::query()->findOrFail($notificationId);

        if ($notification->notifiable_type !== User::class || (string) $notification->notifiable_id !== (string) $user->id) {
            throw new AuthorizationException('You are not authorized to modify this notification.');
        }

        if ($notification->read_at === null) {
            $notification->forceFill(['read_at' => now()])->save();
        }

        return $notification;
    }

    public function markAllAsRead(User $user): int
    {
        return PlatformNotification::query()
            ->where('notifiable_type', User::class)
            ->where('notifiable_id', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }
}
