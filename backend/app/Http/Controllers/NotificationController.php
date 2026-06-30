<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserNotificationResource;
use App\Models\UserNotification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $notifications = UserNotification::query()
            ->where('user_id', $request->user()->id)
            ->latest()
            ->paginate((int) $request->query('per_page', 20));

        return UserNotificationResource::collection($notifications)
            ->additional([
                'meta_extra' => [
                    'unread_count' => UserNotification::query()
                        ->where('user_id', $request->user()->id)
                        ->whereNull('read_at')
                        ->count(),
                ],
            ]);
    }

    public function markRead(Request $request, UserNotification $notification)
    {
        abort_unless($notification->user_id === $request->user()->id, 403);
        $notification->markRead();

        return new UserNotificationResource($notification);
    }

    public function markAllRead(Request $request)
    {
        UserNotification::query()
            ->where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json(['message' => 'すべて既読にしました。']);
    }
}
