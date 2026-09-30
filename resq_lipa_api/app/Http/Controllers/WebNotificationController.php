<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

/**
 * The bell in the web portal header (see layouts/app.blade.php). Same rows as
 * the app's notifications (Api\NotificationController), for the signed-in
 * admin or official.
 */
class WebNotificationController extends Controller
{
    private const FEED_SIZE = 15;

    /** GET /notifications/feed: unread count and the latest notifications. */
    public function feed(): JsonResponse
    {
        $query = $this->mine();

        $items = (clone $query)->latest('id')->limit(self::FEED_SIZE)
            ->get(['id', 'report_id', 'title', 'message', 'is_read', 'created_at'])
            ->map(fn (Notification $n) => [
                'id' => $n->id,
                'title' => $n->title,
                'message' => $n->message,
                'is_read' => $n->is_read,
                'time' => $n->created_at?->diffForHumans(),
                'url' => route('notifications.open', $n->id),
            ]);

        return response()->json([
            'unread' => (clone $query)->where('is_read', false)->count(),
            'items' => $items,
        ]);
    }

    /** GET /notifications/{id}/open: mark it read and go to its report. */
    public function open(int $id): RedirectResponse
    {
        $notification = $this->mine()->findOrFail($id);
        $notification->update(['is_read' => true]);

        return $notification->report_id
            ? redirect()->route('incidents.show', $notification->report_id)
            : redirect('/dashboard');
    }

    /** POST /notifications/read-all */
    public function readAll(): JsonResponse
    {
        $this->mine()->where('is_read', false)->update(['is_read' => true]);

        return response()->json(['success' => true]);
    }

    private function mine()
    {
        return Notification::where('user_id', session('user_id'))->whereNull('cleared_at');
    }
}
