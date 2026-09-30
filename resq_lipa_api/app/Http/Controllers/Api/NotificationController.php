<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationResource;
use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// The signed-in user's own notifications (see App\Http\Middleware\ResolveApiUser).
class NotificationController extends Controller
{
    /**
     * GET /api/notifications
     * Every notification for the signed-in user, newest first.
     */
    public function index(Request $request): JsonResponse
    {
        $notifications = Notification::where('user_id', $request->user()->id)
            ->whereNull('cleared_at')
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'success' => true,
            'unread_count' => $notifications->where('is_read', false)->count(),
            'notifications' => NotificationResource::collection($notifications),
        ]);
    }

    /**
     * POST /api/notifications/{id}/read
     */
    public function markAsRead(Request $request, int $id): JsonResponse
    {
        $notification = Notification::where('user_id', $request->user()->id)
            ->whereNull('cleared_at')
            ->find($id);

        if (!$notification) {
            return response()->json(['success' => false], 200);
        }

        $notification->update(['is_read' => true]);

        return response()->json([
            'success' => true,
            'notification' => new NotificationResource($notification),
        ]);
    }

    /**
     * POST /api/notifications/read-all
     */
    public function markAllAsRead(Request $request): JsonResponse
    {
        Notification::where('user_id', $request->user()->id)
            ->whereNull('cleared_at')
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return response()->json(['success' => true]);
    }

    public function clearAll(Request $request): JsonResponse
    {
        Notification::where('user_id', $request->user()->id)
            ->whereNull('cleared_at')
            ->update([
                'is_read' => true,
                'cleared_at' => now(),
            ]);

        return response()->json(['success' => true]);
    }

    /**
     * GET /api/notifications/unread-count
     */
    public function unreadCount(Request $request): JsonResponse
    {
        $count = Notification::where('user_id', $request->user()->id)
            ->whereNull('cleared_at')
            ->where('is_read', false)
            ->count();

        return response()->json(['count' => $count]);
    }
}
