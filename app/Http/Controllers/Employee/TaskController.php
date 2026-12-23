<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Services\TaskNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Illuminate\Http\JsonResponse;

class TaskController extends Controller
{
    /**
     * Tasks given to the logged-in employee.
     */
    public function index(Request $request): View
    {
        $me = Auth::id();
        $statusFilter = $request->query('status');
        $search = $request->query('search');

        // $base = fn () => Task::where('employee_id', $me);
        $base = fn () => Task::forEmployee($me);

        $query = $base()->with('project')->withSum('logs as logged_hours', 'hours');

        if ($search) {
            $query->where('title', 'like', "%{$search}%");
        }

        if ($statusFilter && in_array($statusFilter, ['todo', 'in_progress', 'in_review', 'done'])) {
            $query->where('status', $statusFilter);
        }

        $tasks = $query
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

        return view('employee.tasks.index', compact('tasks', 'counts', 'statusFilter', 'search'));
    }

    // Data shared by the report and details pages
    private function pageData(Task $task): array
    {
        Gate::authorize('work', $task);

        $task->load([
            'project.manager',
            'assignee',
            'logs'         => fn ($q) => $q->with('user')->latest('log_date')->latest('id'),
            'reviewEvents' => fn ($q) => $q->with('user')->oldest('id'),
        ]);

        return [
            'task'           => $task,
            'totalHours'     => $task->logs->sum('hours'),
            'approvedHours'  => $task->approvedHours(),
            'remainingHours' => $task->remainingHours(),
        ];
    }

    public function show(Task $task): View  
    {
        return view('employee.tasks.show', $this->pageData($task));
    }

    public function report(Task $task): View
    {
        return view('employee.tasks.report', $this->pageData($task));
    }

    public function updateStatus(Request $request, Task $task): RedirectResponse|JsonResponse
    {
        Gate::authorize('work', $task);

        if (in_array($task->status, ['done', 'in_review'], true)) {
            $message = 'This task is under review or done, so its status cannot be changed.';

            return $request->expectsJson()
                ? response()->json(['message' => $message], 422)
                : back()->with('error', $message);
        }

            $data = $request->validate([
            'status' => ['required', 'in:todo,in_progress'],
        ]);

        $oldStatus = $task->status;

        $task->update(['status' => $data['status']]);

        if ($oldStatus !== $task->status) {
            TaskNotifier::statusChanged($task, Auth::user(), $oldStatus, $task->status);
        }

        return $request->expectsJson()
            ? response()->json(['message' => 'Status updated.', 'status' => $task->status])
            : back()->with('success', 'Status updated.');
    }
    
    public function storeLog(Request $request, Task $task): JsonResponse|RedirectResponse
    {
        Gate::authorize('work', $task);

        if (in_array($task->status, ['done', 'in_review'], true)) {
            $lockedMsg = 'This task is under review or done. You cannot add updates.';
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

        // Hours cannot go beyond what the admin approved
        $remaining = $task->remainingHours();
        if ((float) $data['hours'] > $remaining) {
            $hoursMsg = $remaining > 0
                ? "Only {$remaining} approved hours are left on this task."
                : 'No approved hours are left. Your project manager needs to request more hours.';

            if ($request->expectsJson()) {
                return response()->json(['errors' => ['hours' => [$hoursMsg]]], 422);
            }

            return back()->withInput()->withErrors(['hours' => $hoursMsg]);
        }

        $task->logs()->create($data + ['user_id' => Auth::id()]);

        if ($request->expectsJson()) {
            return response()->json([
                'ok'      => true,
                'message' => 'Update added.',
            ]);
        }

        return back()->with('success', 'Update added.');
    }

    /**
    * Employee sends the task for review with what is left and the next tasks.
    */
    public function submitReview(Request $request, Task $task): JsonResponse|RedirectResponse
    {
        Gate::authorize('work', $task);

        if (in_array($task->status, ['done', 'in_review'], true)) {
            $lockedMsg = 'This task is already under review or done.';
            return $request->expectsJson()
                ? response()->json(['message' => $lockedMsg], 422)
                : back()->with('error', $lockedMsg);
        }

        $data = $request->validate([
            'summary'    => ['required', 'string', 'max:3000'],
            'next_tasks' => ['required', 'string', 'max:3000'],
        ], [
            'summary.required'    => 'Please write what you completed.',
            'next_tasks.required' => 'Please write what is left or your next tasks.',
        ]);

        $oldStatus = $task->status;

        $task->update(['status' => 'in_review', 'review_stage' => 'tl']);

        $task->reviewEvents()->create([
            'user_id' => Auth::id(),
            'type'    => 'submitted',
            'body'    => "Completed:\n{$data['summary']}\n\nNext tasks:\n{$data['next_tasks']}",
        ]);

        TaskNotifier::statusChanged($task, Auth::user(), $oldStatus, 'in_review', 'submitted for TL review');
        $message = 'Submitted for review. Your team leader will check it first.';

        if ($request->expectsJson()) {
            session()->flash('success', $message);

            return response()->json([
                'ok'       => true,
                'message'  => $message,
                'redirect' => route('employee.tasks.show', $task),
            ]);
        }

        return redirect()->route('employee.tasks.show', $task)
            ->with('success', $message);
    }
    /**
    * Employee gives the reason when the PM asks why the task is not complete.
    */
    public function replyReason(Request $request, Task $task): RedirectResponse
    {
        Gate::authorize('replyReason', $task);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:3000'],
        ], [
            'body.required' => 'Please write the reason.',
        ]);

        $oldStatus = $task->status;

        $task->update(['review_stage' => 'pm']);

        $task->reviewEvents()->create([
            'user_id' => Auth::id(),
            'type'    => 'employee_reason',
            'body'    => $data['body'],
        ]);

        TaskNotifier::statusChanged($task, Auth::user(), $oldStatus, $task->status, 'employee replied with a reason');

        return back()->with('success', 'Reason sent to the project manager.');
    }
}