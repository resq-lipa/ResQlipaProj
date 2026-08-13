<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationResource;
use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * GET /api/notifications?barangay=Balete
     * Every notification for the given barangay, newest first.
     *
     * barangay is intentionally NOT validated as required here — if it's
     * missing or empty (e.g. official record has no barangay set yet), we
     * just return an empty list rather than a 422, so the app can always
     * show a clean "No notifications yet" instead of an error screen.
     */
    public function index(Request $request): JsonResponse
    {
        $barangay = trim((string) $request->query('barangay', ''));
        $userId = (int) $request->query('user_id', 0);

        if ($barangay === '' || $userId <= 0) {
            return response()->json([
                'success' => true,
                'unread_count' => 0,
                'notifications' => [],
            ]);
        }

        $notifications = Notification::where('barangay', $barangay)
            ->where('user_id', $userId)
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
     * POST /api/notifications/{id}/read?barangay=Balete
     */
    public function markAsRead(Request $request, int $id): JsonResponse
    {
        $barangay = trim((string) $request->query('barangay', ''));
        $userId = (int) $request->query('user_id', 0);

        if ($barangay === '' || $userId <= 0) {
            return response()->json(['success' => false], 200);
        }

        $notification = Notification::where('barangay', $barangay)
            ->where('user_id', $userId)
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
     * POST /api/notifications/read-all?barangay=Balete
     */
    public function markAllAsRead(Request $request): JsonResponse
    {
        $barangay = trim((string) $request->query('barangay', ''));
        $userId = (int) $request->query('user_id', 0);

        if ($barangay === '' || $userId <= 0) {
            return response()->json(['success' => true]);
        }

        Notification::where('barangay', $barangay)
            ->where('user_id', $userId)
            ->whereNull('cleared_at')
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return response()->json(['success' => true]);
    }

    public function clearAll(Request $request): JsonResponse
    {
        $barangay = trim((string) $request->query('barangay', ''));
        $userId = (int) $request->query('user_id', 0);

        if ($barangay === '' || $userId <= 0) {
            return response()->json(['success' => true]);
        }

        Notification::where('barangay', $barangay)
            ->where('user_id', $userId)
            ->whereNull('cleared_at')
            ->update([
                'is_read' => true,
                'cleared_at' => now(),
            ]);

        return response()->json(['success' => true]);
    }

    /**
     * GET /api/notifications/unread-count?barangay=Balete
     */
    public function unreadCount(Request $request): JsonResponse
    {
        $barangay = trim((string) $request->query('barangay', ''));
        $userId = (int) $request->query('user_id', 0);

        if ($barangay === '' || $userId <= 0) {
            return response()->json(['count' => 0]);
        }

        $count = Notification::where('barangay', $barangay)
            ->where('user_id', $userId)
            ->whereNull('cleared_at')
            ->where('is_read', false)
            ->count();

        return response()->json(['count' => $count]);
    }
}
