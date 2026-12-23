<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Services\TaskNotifier;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    /**
     * Read-only task page with progress updates and review timeline.
     */
    public function show(Task $task): View
    {
        Gate::authorize('view', $task);

        $task->load([
            'project.manager',
            'assignee',
            'employee',
            'logs'         => fn ($q) => $q->with('user')->latest('log_date')->latest('id'),
            'reviewEvents' => fn ($q) => $q->with('user')->oldest('id'),
        ]);

        return view('tasks.show', [
            'task'       => $task,
            'totalHours' => $task->logs->sum('hours'),
            'backUrl'   => route('admin.projects.show', $task->project_id),
            'backLabel' => 'Back to Project',
        ]);
    }
    public function create(Project $project): View
{
    return view('admin.tasks.form', array_merge(['task' => null, 'project' => $project], $this->formData($project)));
}

public function store(Request $request, Project $project): JsonResponse|RedirectResponse
{
    $data = $this->validated($request, $project);
    $ids = array_map('intval', $data['employee_ids'] ?? []);
    unset($data['employee_ids']);

    $task = Task::create($data + [
        'project_id'   => $project->id,
        'created_by'   => Auth::id(),
        'employee_id'  => $ids[0] ?? null,
        'review_stage' => $data['status'] === 'in_review' ? 'pm' : null,
    ]);
    $task->employees()->sync($ids);

    TaskNotifier::created($task, Auth::user());
    $message = "Task '{$task->title}' created.";

    if ($request->expectsJson()) {
        session()->flash('success', $message);

        return response()->json([
            'ok'       => true,
            'message'  => $message,
            'redirect' => route('admin.projects.show', $project),
        ]);
    }

    return redirect()->route('admin.projects.show', $project)->with('success', $message);
}

public function edit(Task $task): View
{
    $task->load('employees');

    return view('admin.tasks.form', array_merge(['task' => $task, 'project' => $task->project], $this->formData($task->project)));
}

public function update(Request $request, Task $task): JsonResponse|RedirectResponse
{
    $data = $this->validated($request, $task->project);
    $ids = array_map('intval', $data['employee_ids'] ?? []);
    unset($data['employee_ids']);

    $oldStatus = $task->status;
    $oldAssignee = (int) $task->assigned_to;
    $oldEmployeeIds = $task->employees()->pluck('users.id')->map(fn ($id) => (int) $id)->sort()->values()->all();
    $newEmployeeIds = collect($ids)->sort()->values()->all();

    $data['employee_id'] = $ids[0] ?? null;
    $data['review_stage'] = $data['status'] === 'in_review' ? ($task->review_stage ?? 'pm') : null;

    $task->update($data);
    $task->employees()->sync($ids);

    if ((int) $data['assigned_to'] !== $oldAssignee || $newEmployeeIds !== $oldEmployeeIds) {
        TaskNotifier::assigned($task, Auth::user(), array_merge([$oldAssignee], $oldEmployeeIds, $newEmployeeIds));
    }

    if ($oldStatus !== $task->status) {
        TaskNotifier::statusChanged($task, Auth::user(), $oldStatus, $task->status);
    }

    $message = "Task '{$task->title}' updated.";

    if ($request->expectsJson()) {
        session()->flash('success', $message);

        return response()->json([
            'ok'       => true,
            'message'  => $message,
            'redirect' => route('admin.tasks.show', $task),
        ]);
    }

    return redirect()->route('admin.tasks.show', $task)->with('success', $message);
}

public function destroy(Task $task): RedirectResponse
{
    $projectId = $task->project_id;
    $title = $task->title;
    $task->delete();

    return redirect()->route('admin.projects.show', $projectId)->with('success', "Task '{$title}' deleted.");
}

// Admin adds hours directly, same rules as a request (max 40, earlier hours used up)
public function addHours(Request $request, Task $task): RedirectResponse
{
    if ($task->status === 'done') {
        return back()->with('error', 'This task is already done.');
    }

    if (! $task->canRequestHours()) {
        return back()->with('error', 'Hours can be added only when no request is pending and the approved hours are fully used.');
    }

    $hours = (float) $request->input('hours');
    if ($hours < 0.25 || $hours > 40) {
        return back()->with('error', 'Hours must be between 0.25 and 40 (one week) at a time.');
    }

    $task->hourAllotments()->create([
        'requested_by'    => Auth::id(),
        'decided_by'      => Auth::id(),
        'requested_hours' => $hours,
        'approved_hours'  => $hours,
        'status'          => 'approved',
        'note'            => $request->input('note') ?: 'Added by admin',
        'decided_at'      => now(),
    ]);

    return back()->with('success', "{$hours} hours added.");
}

    // Team leaders of the project's manager and their employees
    private function formData(Project $project): array
    {
        $leaders = User::where('role', 'team_leader')->where('status', 'active')
            ->where('reports_to', $project->project_manager_id)->orderBy('name')->get(['id', 'name']);

        $employees = User::where('role', 'employee')->where('status', 'active')
            ->whereIn('reports_to', $leaders->pluck('id'))->orderBy('name')->get(['id', 'name', 'reports_to']);

        return compact('leaders', 'employees');
    }

    private function validated(Request $request, Project $project): array
    {
        return $request->validate([
            'title'          => ['required', 'string', 'max:200'],
            'description'    => ['nullable', 'string', 'max:5000'],
            'assigned_to'    => ['required', Rule::exists('users', 'id')->where(
                fn ($q) => $q->where('role', 'team_leader')->where('status', 'active')
                    ->where('reports_to', $project->project_manager_id)->whereNull('deleted_at')
            )],
            'employee_ids'   => ['nullable', 'array'],
            'employee_ids.*' => ['integer', 'distinct', Rule::exists('users', 'id')->where(
                fn ($q) => $q->where('role', 'employee')->where('status', 'active')
                    ->where('reports_to', (int) $request->input('assigned_to'))->whereNull('deleted_at')
            )],
            'status'         => ['required', 'in:todo,in_progress,in_review,done'],
            'priority'       => ['required', 'in:low,medium,high,urgent'],
            'due_date'       => ['nullable', 'date'],
        ], [
            'assigned_to.required' => 'Please choose a team leader.',
            'assigned_to.exists'   => 'The team leader must belong to this project\'s manager.',
            'employee_ids.*.exists' => 'Every employee must belong to the chosen team leader.',
        ]);
    }   
}