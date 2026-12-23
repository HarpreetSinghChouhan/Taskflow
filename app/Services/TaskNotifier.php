<?php

namespace App\Services;

use App\Events\TaskNotification;
use App\Models\AppNotification;
use App\Models\Task;
use App\Models\User;

class TaskNotifier
{
    private const STATUS_LABELS = [
        'todo'        => 'To Do',
        'in_progress' => 'In Progress',
        'in_review'   => 'In Review',
        'done'        => 'Done',
    ];

    /**
     * Notify all relevant members when a task is created.
     */
    public static function created(Task $task, User $actor): void
    {
        $task->loadMissing(['project', 'assignee', 'employees']);

        $projectName = $task->project?->name ?? 'project';
        $message = "{$actor->name} created task '{$task->title}' in {$projectName}.";

        self::broadcast($task, $actor, [
            'type'    => 'created',
            'icon'    => 'info',
            'title'   => 'New Task Created',
            'message' => $message,
        ]);
    }

    /**
     * Notify all relevant members when a task is assigned or reassigned.
     */
    public static function assigned(
        Task $task,
        User $actor,
        array $extraRecipientIds = [],
        ?string $customMessage = null
    ): void {
        $task->loadMissing(['project', 'assignee', 'employees']);

        if ($customMessage) {
            $message = $customMessage;
        } else {
            $targets = [];

            if ($task->assignee) {
                $targets[] = $task->assignee->name;
            }

            if ($task->employees->isNotEmpty()) {
                $targets[] = $task->employee_names;
            }

            $message = $targets
                ? "{$actor->name} assigned '{$task->title}' to " . implode(' / ', $targets) . '.'
                : "{$actor->name} updated assignments on '{$task->title}'.";
        }

        self::broadcast($task, $actor, [
            'type'    => 'assigned',
            'icon'    => 'info',
            'title'   => 'Task Assigned',
            'message' => $message,
        ], $extraRecipientIds);
    }

    /**
     * Notify all relevant members when a task status or review stage changes.
     */
    public static function statusChanged(
        Task $task,
        User $actor,
        string $oldStatus,
        string $newStatus,
        ?string $detail = null
    ): void {
        $task->loadMissing(['project', 'assignee', 'employees']);

        $oldLabel = self::STATUS_LABELS[$oldStatus] ?? ucfirst(str_replace('_', ' ', $oldStatus));
        $newLabel = self::STATUS_LABELS[$newStatus] ?? ucfirst(str_replace('_', ' ', $newStatus));

        if ($detail) {
            $message = "{$actor->name}: '{$task->title}' — {$detail}.";
        } else {
            $message = "{$actor->name} changed '{$task->title}' from {$oldLabel} to {$newLabel}.";
        }

        $icon = match (true) {
            $newStatus === 'done' => 'success',
            $oldStatus === 'in_review' && $newStatus === 'in_progress' => 'warning',
            default => 'info',
        };

        self::broadcast($task, $actor, [
            'type'    => 'status',
            'icon'    => $icon,
            'title'   => 'Task Status Updated',
            'message' => $message,
        ]);
    }

    /**
     * Collect all active relevant users (Admins, PM, TL, Employees) except the actor.
     */
    private static function recipients(Task $task, User $actor, array $extraIds = [])
    {
        $ids = User::where('role', 'admin')
            ->where('status', 'active')
            ->pluck('id');

        if ($task->project?->project_manager_id) {
            $ids->push((int) $task->project->project_manager_id);
        }

        if ($task->assigned_to) {
            $ids->push((int) $task->assigned_to);
        }

        if ($task->employee_id) {
            $ids->push((int) $task->employee_id);
        }

        $employeeIds = $task->employees()->pluck('users.id');
        $ids = $ids->merge($employeeIds)->merge($extraIds);

        $uniqueIds = $ids
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0 && $id !== (int) $actor->id)
            ->unique()
            ->values();

        if ($uniqueIds->isEmpty()) {
            return collect();
        }

        return User::whereIn('id', $uniqueIds)
            ->where('status', 'active')
            ->get(['id', 'role']);
    }

    /**
     * Broadcast payload to each recipient with a role-appropriate task link.
     */
    private static function broadcast(Task $task, User $actor, array $base, array $extraRecipientIds = []): void
    {
        try {
            $recipients = self::recipients($task, $actor, $extraRecipientIds);

            foreach ($recipients as $recipient) {
                $targetUrl = self::taskUrlForRole($task, $recipient->role);

                $record = AppNotification::create([
                    'user_id' => (int) $recipient->id,
                    'type'    => 'task_' . ($base['type'] ?? 'update'),
                    'icon'    => $base['icon'] ?? 'info',
                    'title'   => $base['title'] ?? 'Task Update',
                    'message' => $base['message'] ?? null,
                    'url'     => $targetUrl,
                ]);

                $payload = $base + [
                    'notification_id' => $record->id,
                    'task_id'         => $task->id,
                    'task_title'      => $task->title,
                    'actor_id'        => $actor->id,
                    'actor_name'      => $actor->name,
                    'url'             => route('notifications.open', $record),
                    'read_url'        => route('notifications.read', $record),
                    'unread_url'      => route('notifications.unread', $record),
                    'time_human'      => 'Just now',
                ];

                TaskNotification::dispatch($payload, (int) $recipient->id);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private static function taskUrlForRole(Task $task, string $role): ?string
    {
        return match ($role) {
            'admin'           => route('admin.tasks.show', $task, false),
            'project_manager' => route('pm.tasks.show', $task, false),
            'team_leader'     => route('tl.tasks.show', $task, false),
            'employee'        => route('employee.tasks.show', $task, false),
            default           => null,
        };
    }
}
