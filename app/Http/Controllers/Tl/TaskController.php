<?php

namespace App\Http\Controllers\Tl;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\TaskLog;
use App\Services\TaskNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Illuminate\Http\JsonResponse;

class TaskController extends Controller
{
    /**
     * Tasks the project managers assigned to the logged-in team leader.
     */
    public function index(Request $request): View
    {
        $tl = Auth::user();
        $statusFilter = $request->query('status');
        $priorityFilter = $request->query('priority');
        $search = $request->query('search');

        $base = fn () => Task::where('assigned_to', $tl->id);

        $query = $base()->with(['project', 'employees']);

        if ($search) {
            $query->where('title', 'like', "%{$search}%");
        }   

        if ($statusFilter && in_array($statusFilter, ['todo', 'in_progress', 'in_review', 'done'])) {
            $query->where('status', $statusFilter);
        }

        if ($priorityFilter && in_array($priorityFilter, ['low', 'medium', 'high', 'urgent'])) {
            $query->where('priority', $priorityFilter);
        }

        $tasks = $query
            ->orderByRaw("CASE WHEN status = 'in_review' AND review_stage = 'tl' THEN 0 ELSE 1 END")
            ->orderByRaw("CASE priority WHEN 'urgent' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3 ELSE 4 END")
            ->orderByRaw('due_date IS NULL')
            ->orderBy('due_date')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        $byStatus = $base()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        $counts = [
            'all'         => $byStatus->sum(),
            'todo'        => $byStatus['todo'] ?? 0,
            'in_progress' => $byStatus['in_progress'] ?? 0,
            'in_review'   => $byStatus['in_review'] ?? 0,
            'done'        => $byStatus['done'] ?? 0,
        ];

        // Active employees of this team leader
        $employees = $tl->reports()
            ->where('role', 'employee')
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name', 'designation']);

        return view('tl.tasks.index', compact(
            'tasks', 'counts', 'employees', 'statusFilter', 'priorityFilter', 'search'
        ));
    }

    /**
     * Give the task to an employee of this team (or clear it).
     */
    public function assignEmployee(Request $request, Task $task): RedirectResponse|JsonResponse
    {
        Gate::authorize('assignEmployee', $task);

        if ($task->status === 'done') {
            $error = 'This task is done, so its team cannot be changed.';

            return $request->expectsJson()
                ? response()->json(['message' => $error], 422)
                : back()->with('error', $error);
        }

        $data = $request->validate([
            'employee_ids'   => ['nullable', 'array'],
            'employee_ids.*' => [
                'integer', 'distinct',
                Rule::exists('users', 'id')->where(
                    fn ($q) => $q->where('role', 'employee')
                        ->where('reports_to', Auth::id())
                        ->where('status', 'active')
                        ->whereNull('deleted_at')
                ),
            ],
        ], [
            'employee_ids.*.exists' => 'A selected employee is invalid, inactive, or not in your team.',
        ]);

        $ids = array_map('intval', $data['employee_ids'] ?? []);
        $oldIds = $task->employees()->pluck('users.id')->map(fn ($id) => (int) $id)->sort()->values()->all();
        $newIds = collect($ids)->sort()->values()->all();

        $task->employees()->sync($ids);
        $task->update(['employee_id' => $ids[0] ?? null]);
        $task->load('employees');

        $message = $ids
            ? "Task '{$task->title}' assigned to {$task->employee_names}."
            : "Task '{$task->title}' is now unassigned.";

        if ($oldIds !== $newIds) {
            $notifyMessage = $ids
                ? Auth::user()->name . " assigned '{$task->title}' to {$task->employee_names}."
                : Auth::user()->name . " unassigned employees from '{$task->title}'.";

            TaskNotifier::assigned($task, Auth::user(), array_merge($oldIds, $newIds), $notifyMessage);
        }

        return $request->expectsJson()
            ? response()->json(['message' => $message])
            : back()->with('success', $message);
    }
    /**
    * Team leader approves the work (goes to PM) or returns it to the employee.
    */
    public function review(Request $request, Task $task): RedirectResponse
    {
        Gate::authorize('reviewAsLeader', $task);

        $data = $request->validate([
            'decision' => ['required', 'in:approve,return'],
            'body'     => ['required_if:decision,return', 'nullable', 'string', 'max:2000'],
        ], [
            'body.required_if' => 'Please write a comment when returning the task.',
        ]);

        $oldStatus = $task->status;

        if ($data['decision'] === 'approve') {
            $task->update(['review_stage' => 'pm']);
            $type = 'tl_approved';
            $message = 'Approved. The task now goes to the project manager.';
            $detail = 'approved by TL and sent to PM for review';
        } else {
            $task->update(['status' => 'in_progress', 'review_stage' => null]);
            $type = 'tl_returned';
            $message = 'Task returned to the employee.';
            $detail = 'returned to In Progress by TL';
        }

        $task->reviewEvents()->create([
            'user_id' => Auth::id(),
            'type'    => $type,
            'body'    => $data['body'] ?? null,
        ]);

        TaskNotifier::statusChanged($task, Auth::user(), $oldStatus, $task->status, $detail);

        return back()->with('success', $message);
    }
    /**
    * Read-only task page with progress updates.
    */
    public function show(Task $task): View
    {
        Gate::authorize('view', $task);

        $task->load([
            'project.manager',
            'assignee',
            'employee',
            'logs' => fn ($q) => $q->with('user')->latest('log_date')->latest('id'),
            'reviewEvents' => fn ($q) => $q->with('user')->oldest('id'),
        ]);

        return view('tasks.show', [
            'task'       => $task,
            'totalHours' => $task->logs->sum('hours'),
            'backUrl'    => route('tl.tasks.index'),
            'backLabel'  => 'Back to Team Tasks',
        ]);
    }
    /**
    * Detail page: project info, employee assignment, and working details.
    */
    public function detail(Task $task): View
    {
        Gate::authorize('view', $task);

        $task->load([
            'project.manager',
            'employee',
            'employees',
            'logs' => fn ($q) => $q->with('user')->latest('log_date')->latest('id'),
        ]);

        $employees = Auth::user()->reports()
            ->where('role', 'employee')
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name', 'designation']);

        return view('tl.tasks.detail', compact('task', 'employees'));
    }

    /**
     * Update an employee's working details (task log) on a task assigned to this TL.
     */
    public function updateLog(Request $request, Task $task, TaskLog $log): RedirectResponse|JsonResponse
    {
        Gate::authorize('updateEmployeeLog', $task);

        if ($log->task_id !== $task->id) {
            abort(404);
        }

        if ($task->status === 'done') {
            $lockedMsg = 'This task is done, so working details cannot be updated.';

            return $request->expectsJson()
                ? response()->json(['message' => $lockedMsg], 422)
                : back()->with('error', $lockedMsg);
        }

        $data = $request->validate([
            'log_date' => ['required', 'date', 'before_or_equal:today'],
            'hours'    => ['required', 'numeric', 'min:0', 'max:24'],
            'note'     => ['required', 'string', 'max:2000'],
            'page_url' => ['nullable', 'url:http,https', 'max:500'],
        ], [
            'page_url.url' => 'Please enter the full page link, starting with http:// or https://',
        ]);

        $otherLogged = (float) $task->logs()->where('id', '!=', $log->id)->sum('hours');
        $approved = $task->approvedHours();

        if (round($otherLogged + (float) $data['hours'], 2) > round($approved, 2)) {
            $remaining = max(0, round($approved - $otherLogged, 2));
            $hoursMsg = "Total logged hours cannot exceed {$approved} approved hours (at most {$remaining} h for this entry).";

            if ($request->expectsJson()) {
                return response()->json(['errors' => ['hours' => [$hoursMsg]]], 422);
            }

            return back()->withInput()->withErrors(['hours' => $hoursMsg]);
        }

        $log->update($data);

        return $request->expectsJson()
            ? response()->json(['message' => 'Employee working details updated.', 'log' => $log->fresh('user')])
            : back()->with('success', 'Employee working details updated.');
    }
}