<?php

namespace App\Modules\Notifications\Controllers;

use App\Http\Controllers\Controller;
use App\Models\PlatformNotification;
use App\Models\User;
use App\Modules\Notifications\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationCenterController extends Controller
{
    public function __construct(
        private readonly NotificationService $notifications,
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $onlyUnread = $request->boolean('unread');

        $query = PlatformNotification::query()
            ->with('organization:id,name')
            ->where('notifiable_type', User::class)
            ->where('notifiable_id', $user->id)
            ->orderByDesc('created_at');

        if ($onlyUnread) {
            $query->whereNull('read_at');
        }

        $items = $query->paginate(20)->withQueryString();
        $unreadCount = $this->notifications->unreadCountFor($user);

        if ($request->expectsJson()) {
            return response()->json([
                'unread_count' => $unreadCount,
                'notifications' => $items,
            ]);
        }

        return view('admin.notifications', [
            'notifications' => $items,
            'unreadCount' => $unreadCount,
            'onlyUnread' => $onlyUnread,
        ]);
    }

    public function markRead(Request $request, string $id): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $notification = $this->notifications->markAsRead($user, $id);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'read',
                'notification' => [
                    'id' => $notification->id,
                    'read_at' => $notification->read_at?->toIso8601String(),
                ],
                'unread_count' => $this->notifications->unreadCountFor($user),
            ]);
        }

        return back()->with('success', 'Notification marked as read.');
    }

    public function markAllRead(Request $request): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $updated = $this->notifications->markAllAsRead($user);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'all_read',
                'updated_count' => $updated,
                'unread_count' => 0,
            ]);
        }

        return back()->with('success', 'All notifications marked as read.');
    }
}
