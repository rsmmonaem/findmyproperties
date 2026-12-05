<?php

namespace App\Modules\IdentityAuth\Controllers;

use App\Http\Controllers\Controller;
use App\Models\PlatformNotification;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function markAllRead(Request $request): RedirectResponse
    {
        PlatformNotification::query()
            ->where('notifiable_type', User::class)
            ->where('notifiable_id', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return back()->with('status', 'All notifications marked as read.');
    }

    public function markRead(Request $request, PlatformNotification $notification): RedirectResponse
    {
        if ($notification->notifiable_type !== User::class || $notification->notifiable_id !== $request->user()->id) {
            abort(403);
        }

        if ($notification->read_at === null) {
            $notification->update(['read_at' => now()]);
        }

        $targetUrl = data_get($notification->data, 'action_url');
        if (is_string($targetUrl) && str_starts_with($targetUrl, '/')) {
            return redirect($targetUrl);
        }

        return back();
    }
}
