<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class NotificationController extends Controller
{
    /**
     * Return JSON for the bell dropdown (latest 5), or render the full notifications page.
     */
    public function index(Request $request): JsonResponse|View
    {
        $userId = Auth::id();
        $filter = $request->query('filter', 'all');

        if ($request->expectsJson()) {
            $query = AppNotification::where('user_id', $userId)->latest('id');

            if ($filter === 'unread') {
                $query->unread();
            }

            $notifications = $query
                ->limit(4)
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

        $status = $request->query('status', 'all');
        $type   = $request->query('type', 'all');
        $search = trim((string) $request->query('search', ''));

        $query = AppNotification::where('user_id', $userId)->latest('id');

        if ($status === 'unread') {
            $query->unread();
        } elseif ($status === 'read') {
            $query->read();
        } else {
            $status = 'all';
        }

        if ($type === 'message') {
            $query->where('type', 'message');
        } elseif ($type === 'task') {
            $query->where('type', 'like', 'task%');
        } else {
            $type = 'all';
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('message', 'like', "%{$search}%");
            });
        }

        $notifications = $query->paginate(15)->withQueryString();

        $counts = [
            'all'    => AppNotification::where('user_id', $userId)->count(),
            'unread' => AppNotification::where('user_id', $userId)->unread()->count(),
            'read'   => AppNotification::where('user_id', $userId)->read()->count(),
        ];

        return view('notifications.index', compact(
            'notifications',
            'counts',
            'status',
            'type',
            'search'
        ));
    }

    /**
     * Mark one notification as read and redirect to its destination URL.
     */
    public function open(AppNotification $notification): RedirectResponse
    {
        abort_unless((int) $notification->user_id === (int) Auth::id(), 403);

        $notification->markAsRead();

        if ($notification->url) {
            return redirect()->to(url(AppNotification::normalizePath($notification->url)));
        }

        return redirect()->to(Auth::user()->getDashboardRoute());
    }

    /**
     * Mark a single notification as read without redirecting.
     */
    public function markRead(Request $request, AppNotification $notification): JsonResponse|RedirectResponse
    {
        abort_unless((int) $notification->user_id === (int) Auth::id(), 403);

        $notification->markAsRead();

        if ($request->expectsJson()) {
            $unreadCount = AppNotification::where('user_id', Auth::id())->unread()->count();

            return response()->json([
                'ok'           => true,
                'id'           => $notification->id,
                'read'         => true,
                'unread_count' => $unreadCount,
            ]);
        }

        return back()->with('success', 'Notification marked as read.');
    }

    /**
     * Mark a single notification as unread.
     */
    public function markUnread(Request $request, AppNotification $notification): JsonResponse|RedirectResponse
    {
        abort_unless((int) $notification->user_id === (int) Auth::id(), 403);

        $notification->markAsUnread();

        if ($request->expectsJson()) {
            $unreadCount = AppNotification::where('user_id', Auth::id())->unread()->count();

            return response()->json([
                'ok'           => true,
                'id'           => $notification->id,
                'read'         => false,
                'unread_count' => $unreadCount,
            ]);
        }

        return back()->with('success', 'Notification marked as unread.');
    }

    /**
     * Mark all of the logged-in user's notifications as read.
     */
    public function readAll(Request $request): JsonResponse|RedirectResponse
    {
        AppNotification::where('user_id', Auth::id())
            ->unread()
            ->update(['read_at' => now()]);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'unread_count' => 0]);
        }

        return back()->with('success', 'All notifications marked as read.');
    }
}
