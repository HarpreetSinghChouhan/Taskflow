<?php

namespace App\Http\Controllers;

use App\Events\MessageDeleted;
use App\Events\MessageSent;
use App\Events\MessagesRead;
use App\Events\MessagesUnread;
use App\Events\MessageUpdated;
use App\Models\AppNotification;
use App\Models\Message;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
// use Illuminate\Support\Facades\Carbon;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MessageController extends Controller
{
    public function index(): View
    {
        $me = Auth::user();

        return view('messages.index',
            $this->data($me, null) + ['task' => null]
        );
    }

    public function show(Request $request, User $user): View|JsonResponse
    {
        $me = Auth::user();

        abort_unless($this->canChat($me, $user), 403);

        $this->markAsRead($me, $user);

        $task = null;

        if ($request->filled('task')) {
            $found = Task::find((int) $request->query('task'));

            $task = $found && $this->canSee($found)
                ? $found
                : null;
        }

        $viewData = $this->data($me, $user);

        if ($request->ajax() || $request->expectsJson()) {

            $messages = $viewData['thread']->map(function ($message) use ($me) {

                return [
                    'id'         => $message->id,
                    'body'       => $message->body,
                    'time'       => Carbon::parse(
                        $message->getRawOriginal('created_at'),
                        'UTC'
                    )->setTimezone('Asia/Kolkata')->format('M d, h:i A'),

                    'mine'       => (int) $message->sender_id === (int) $me->id,
                    'read'       => $message->read_at !== null,
                    'read_at'    => $message->read_at
                        ? Carbon::parse(
                            $message->getRawOriginal('read_at'),
                            'UTC'
                        )->setTimezone('Asia/Kolkata')->format('M d, h:i A')
                        : null,
                    'edited'     => $message->edited_at !== null,
                    'edited_at'  => $message->edited_at
                        ? Carbon::parse(
                            $message->getRawOriginal('edited_at'),
                            'UTC'
                        )->setTimezone('Asia/Kolkata')->format('M d, h:i A')
                        : null,
                    'update_url' => route('messages.update', $message),
                    'delete_url' => route('messages.destroy', $message),
                    'unread_url' => route('messages.unread', $message),
                    'task_title' => $message->task?->title,
                ];

            })->values();

            return response()->json([
                'user' => [
                    'id'          => $user->id,
                    'name'        => $user->name,
                    'role'        => $user->role,
                    'designation' => $user->designation,
                ],

                'messages' => $messages,
                'store_url' => route('messages.store', $user),
                'read_url'  => route('messages.read', $user),

                'task' => $task ? [
                    'id'    => $task->id,
                    'title' => $task->title,
                ] : null,
            ]);
        }

        return view('messages.index', $viewData + [
            'task' => $task
        ]);
    }

    public function store(Request $request, User $user): JsonResponse
    {
        $me = Auth::user();

        abort_unless($this->canChat($me, $user), 403);

        $data = $request->validate([
            'body'    => ['required', 'string', 'max:2000'],
            'task_id' => ['nullable', 'integer', 'exists:tasks,id'],
        ]);

        $task = null;

        if (!empty($data['task_id'])) {
            $found = Task::find($data['task_id']);

            if ($found && $this->canSee($found)) {
                $task = $found;
            }
        }

        $message = Message::create([
            'sender_id'   => $me->id,
            'receiver_id' => $user->id,
            'task_id'     => $task?->id,
            'body'        => $data['body'],
        ]);

        $base = [
            'id'         => $message->id,
            'body'       => $message->body,

            'time'       => Carbon::parse(
                $message->getRawOriginal('created_at'),
                'UTC'
            )->setTimezone('Asia/Kolkata')->format('h:i A'),

            'task_title' => $task?->title,
        ];

        try {
            $targetUrl = route('messages.show', $me, false);

            $record = AppNotification::create([
                'user_id' => (int) $user->id,
                'type'    => 'message',
                'icon'    => 'info',
                'title'   => "New message from {$me->name}",
                'message' => Str::limit($message->body, 120),
                'url'     => $targetUrl,
            ]);

            MessageSent::dispatch($base + [
                'sender_id'          => $me->id,
                'sender_name'        => $me->name,
                'task_url'           => null,
                'edited'             => false,
                'edited_at'          => null,
                'message_unread_url' => route('messages.unread', $message),
                'notification_id'    => $record->id,
                'open_url'           => route('notifications.open', $record),
                'read_url'           => route('notifications.read', $record),
                'unread_url'         => route('notifications.unread', $record),
                'time_human'         => 'Just now',
            ], $user->id);

        } catch (\Throwable $e) {
            report($e);
        }

        return response()->json($base + [
            'task_url'   => null,
            'read'       => false,
            'read_at'    => null,
            'edited'     => false,
            'edited_at'  => null,
            'update_url' => route('messages.update', $message),
            'delete_url' => route('messages.destroy', $message),
            'unread_url' => route('messages.unread', $message),
        ]);
    }

    public function markRead(User $user): JsonResponse
    {
        $me = Auth::user();

        abort_unless($this->canChat($me, $user), 403);

        $this->markAsRead($me, $user);

        return response()->json(['ok' => true]);
    }

    /**
     * Edit a message sent by the logged-in user.
     */
    public function update(Request $request, Message $message): JsonResponse
    {
        $me = Auth::user();

        abort_unless((int) $message->sender_id === (int) $me->id, 403);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $now = now();

        $message->update([
            'body'      => $data['body'],
            'edited_at' => $now,
        ]);

        $editedAt = $now->copy()->setTimezone('Asia/Kolkata')->format('M d, h:i A');

        try {
            MessageUpdated::dispatch((int) $message->receiver_id, [
                'id'        => $message->id,
                'sender_id' => $me->id,
                'body'      => $message->body,
                'edited'    => true,
                'edited_at' => $editedAt,
            ]);
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->json([
            'ok'        => true,
            'id'        => $message->id,
            'body'      => $message->body,
            'edited'    => true,
            'edited_at' => $editedAt,
        ]);
    }

    /**
     * Delete a message sent by the logged-in user.
     */
    public function destroy(Message $message): JsonResponse
    {
        $me = Auth::user();

        abort_unless((int) $message->sender_id === (int) $me->id, 403);

        $id = (int) $message->id;
        $receiverId = (int) $message->receiver_id;
        $senderId = (int) $message->sender_id;

        $message->delete();

        try {
            MessageDeleted::dispatch($receiverId, $id, $senderId);
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->json([
            'ok' => true,
            'id' => $id,
        ]);
    }

    /**
     * Mark a received message back as unread.
     */
    public function markUnread(Message $message): JsonResponse
    {
        $me = Auth::user();

        abort_unless((int) $message->receiver_id === (int) $me->id, 403);

        $message->update(['read_at' => null]);

        $senderUnread = Message::where('sender_id', $message->sender_id)
            ->where('receiver_id', $me->id)
            ->whereNull('read_at')
            ->count();

        $totalUnread = Message::where('receiver_id', $me->id)
            ->whereNull('read_at')
            ->count();

        try {
            MessagesUnread::dispatch(
                (int) $me->id,
                (int) $message->sender_id,
                (int) $message->id
            );
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->json([
            'ok'            => true,
            'id'            => $message->id,
            'sender_id'     => (int) $message->sender_id,
            'sender_unread' => $senderUnread,
            'total_unread'  => $totalUnread,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Contact Access
    |--------------------------------------------------------------------------
    */

    private function contactIds(User $me)
    {
        // Admin can access every active user.
        if ($me->isAdmin()) {
            return User::where('status', 'active')
                ->where('id', '!=', $me->id)
                ->pluck('id');
        }

        // Admin contacts are available to every other role.
        $ids = User::where('role', 'admin')
            ->where('status', 'active')
            ->pluck('id');

        /*
         * PROJECT MANAGER
         * Admin + own TLs + employees under those TLs.
         */
        if ($me->isProjectManager()) {

            $tlIds = User::where('role', 'team_leader')
                ->where('reports_to', $me->id)
                ->where('status', 'active')
                ->pluck('id');

            $employeeIds = User::where('role', 'employee')
                ->whereIn('reports_to', $tlIds)
                ->where('status', 'active')
                ->pluck('id');

            $ids = $ids
                ->merge($tlIds)
                ->merge($employeeIds);
        }

        /*
         * TEAM LEADER
         * Admin + own PM + same PM's other TLs + own employees.
         */
        elseif ($me->isTeamLeader()) {

            $pmId = (int) $me->reports_to;

            $pm = User::where('id', $pmId)
                ->where('role', 'project_manager')
                ->where('status', 'active')
                ->first();

            if ($pm) {

                $ids->push($pm->id);

                $peerTlIds = User::where('role', 'team_leader')
                    ->where('reports_to', $pm->id)
                    ->where('id', '!=', $me->id)
                    ->where('status', 'active')
                    ->pluck('id');

                $ids = $ids->merge($peerTlIds);
            }

            $employeeIds = User::where('role', 'employee')
                ->where('reports_to', $me->id)
                ->where('status', 'active')
                ->pluck('id');

            $ids = $ids->merge($employeeIds);
        }

        /*
         * EMPLOYEE
         * Admin + own TL + own PM + same TL's other employees.
         */
        elseif ($me->isEmployee()) {

            $tl = User::where('id', (int) $me->reports_to)
                ->where('role', 'team_leader')
                ->where('status', 'active')
                ->first();

            if ($tl) {

                $ids->push($tl->id);

                $pm = User::where('id', (int) $tl->reports_to)
                    ->where('role', 'project_manager')
                    ->where('status', 'active')
                    ->first();

                if ($pm) {
                    $ids->push($pm->id);
                }

                $teamMembers = User::where('role', 'employee')
                    ->where('reports_to', $tl->id)
                    ->where('id', '!=', $me->id)
                    ->where('status', 'active')
                    ->pluck('id');

                $ids = $ids->merge($teamMembers);
            }
        }

        return $ids
            ->unique()
            ->filter()
            ->values();
    }

    /*
    |--------------------------------------------------------------------------
    | Authorization
    |--------------------------------------------------------------------------
    */

    private function canChat(User $me, User $other): bool
    {
        if (
            $me->id === $other->id ||
            !$other->isActive()
        ) {
            return false;
        }

        // Admin can communicate with everyone.
        if ($me->isAdmin() || $other->isAdmin()) {
            return true;
        }

        return $this->contactIds($me)
            ->contains((int) $other->id);
    }

    private function canSee(Task $task): bool
    {
        return Gate::allows('view', $task)
            || Gate::allows('work', $task);
    }

    /*
    |--------------------------------------------------------------------------
    | Read Status
    |--------------------------------------------------------------------------
    */

    private function markAsRead(User $me, User $from): void
    {
        $now = now();

        $updated = Message::where('sender_id', $from->id)
            ->where('receiver_id', $me->id)
            ->whereNull('read_at')
            ->update(['read_at' => $now]);

        AppNotification::where('user_id', $me->id)
            ->where('type', 'message')
            ->where('url', route('messages.show', $from))
            ->whereNull('read_at')
            ->update(['read_at' => $now]);

        if ($updated > 0) {
            try {
                MessagesRead::dispatch(
                    (int) $me->id,
                    (int) $from->id,
                    $now->copy()->setTimezone('Asia/Kolkata')->format('M d, h:i A')
                );
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Contacts and Conversation Data
    |--------------------------------------------------------------------------
    */

    private function data(User $me, ?User $active): array
    {
        $ids = $this->contactIds($me);

        $unread = Message::where('receiver_id', $me->id)
            ->whereNull('read_at')
            ->selectRaw('sender_id, COUNT(*) as total')
            ->groupBy('sender_id')
            ->pluck('total', 'sender_id');

        $contacts = User::whereIn('id', $ids)
            ->where('status', 'active')
            ->with('manager:id,name,role')
            ->get()
            ->map(function (User $c) use ($me, $unread) {

                $c->last_message = Message::between($me->id, $c->id)
                    ->latest('id')
                    ->first();

                $c->unread = (int) ($unread[$c->id] ?? 0);

                return $c;

            })
            ->sortByDesc(fn ($c) => $c->last_message?->id ?? 0)
            ->values();

        $thread = collect();

        if ($active) {

            $thread = Message::between($me->id, $active->id)
                ->with('task')
                ->latest('id')
                ->limit(200)
                ->get()
                ->reverse()
                ->values();
        }

        return compact('contacts', 'active', 'thread');
    }
}
