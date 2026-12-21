<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    /**
     * Return the logged-in user's unread count and latest notifications.
     */
    public function index(Request $request): JsonResponse
    {
        $userId = Auth::id();
        $filter = $request->query('filter', 'all');

        $query = AppNotification::where('user_id', $userId)->latest('id');

        if ($filter === 'unread') {
            $query->unread();
        }

        $notifications = $query
            ->limit(15)
            ->get()
            ->map(fn (AppNotification $n) => [
                'id'         => $n->id,
                'type'       => $n->type,
                'icon'       => $n->icon,
                'title'      => $n->title,
                'message'    => $n->message,
                'url'        => route('notifications.open', $n),
                'read_url'   => route('notifications.read', $n),
                'unread_url' => route('notifications.unread', $n),
                'read'       => ! $n->isUnread(),
                'time_human' => $n->created_at?->diffForHumans() ?? 'Just now',
            ]);

        $unreadCount = AppNotification::where('user_id', $userId)->unread()->count();

        return response()->json([
            'unread_count'  => $unreadCount,
            'notifications' => $notifications,
        ]);
    }

    /**
     * Mark one notification as read and redirect to its destination URL.
     */
    public function open(AppNotification $notification): RedirectResponse
    {
        abort_unless((int) $notification->user_id === (int) Auth::id(), 403);

        $notification->markAsRead();

        if ($notification->url) {
            return redirect()->to($notification->url);
        }

        return redirect()->to(Auth::user()->getDashboardRoute());
    }

    /**
     * Mark a single notification as read without redirecting.
     */
    public function markRead(AppNotification $notification): JsonResponse
    {
        abort_unless((int) $notification->user_id === (int) Auth::id(), 403);

        $notification->markAsRead();

        $unreadCount = AppNotification::where('user_id', Auth::id())->unread()->count();

        return response()->json([
            'ok'           => true,
            'id'           => $notification->id,
            'read'         => true,
            'unread_count' => $unreadCount,
        ]);
    }

    /**
     * Mark a single notification as unread.
     */
    public function markUnread(AppNotification $notification): JsonResponse
    {
        abort_unless((int) $notification->user_id === (int) Auth::id(), 403);

        $notification->markAsUnread();

        $unreadCount = AppNotification::where('user_id', Auth::id())->unread()->count();

        return response()->json([
            'ok'           => true,
            'id'           => $notification->id,
            'read'         => false,
            'unread_count' => $unreadCount,
        ]);
    }

    /**
     * Mark all of the logged-in user's notifications as read.
     */
    public function readAll(): JsonResponse
    {
        AppNotification::where('user_id', Auth::id())
            ->unread()
            ->update(['read_at' => now()]);

        return response()->json(['ok' => true, 'unread_count' => 0]);
    }
}
