<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskHourAllotment;
use App\Models\TaskLog;
use App\Models\TaskReviewEvent;

class DashboardController extends Controller
{
    /**
     * Admin Master Dashboard (Command Center)
     */
    public function admin(): View
    {
        // Team
        $roles = User::selectRaw('role, COUNT(*) as total')->groupBy('role')->pluck('total', 'role');

        // Tasks
        $byStatus = Task::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $totalTasks = (int) $byStatus->sum();
        $doneTasks = (int) ($byStatus['done'] ?? 0);
        $overdueTasks = Task::where('status', '!=', 'done')->whereDate('due_date', '<', today())->count();
        $highOpen = Task::whereIn('priority', ['urgent', 'high'])->where('status', '!=', 'done')->count();

        // Projects
        $byProject = Project::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $totalProjects = (int) $byProject->sum();

        // Hours (deleted tasks are not counted)
        $hoursTotal = (float) TaskLog::whereHas('task')->sum('hours');
        $hoursWeek = (float) TaskLog::whereHas('task')
            ->whereBetween('log_date', [now()->startOfWeek()->toDateString(), now()->endOfWeek()->toDateString()])
            ->sum('hours');

        // Things waiting for the admin
        $pendingHours = TaskHourAllotment::where('status', 'pending')->count();
        $awaitingConfirm = Task::awaitingAdmin()->count();

        // Projects table
        $deliveries = Project::with('manager')
            ->withCount(['tasks', 'tasks as done_tasks_count' => fn ($q) => $q->where('status', 'done')])
            ->withSum('taskLogs as total_hours', 'hours')
            ->whereIn('status', ['active', 'on_hold', 'planned'])
            ->orderByRaw('deadline IS NULL')
            ->orderBy('deadline')
            ->limit(6)
            ->get();

        // Activity feed: review events and progress updates
        $eventMeta = [
            'submitted'       => ['submitted', 'for review',             'bi-send-check',        'text-primary'],
            'tl_approved'     => ['approved', 'and sent it to the PM',   'bi-check2-circle',     'text-success'],
            'tl_returned'     => ['returned', 'to the employee',         'bi-arrow-return-left', 'text-warning'],
            'pm_question'     => ['asked why', 'is not complete',        'bi-question-circle',   'text-warning'],
            'employee_reason' => ['gave a reason for', '',               'bi-chat-left-text',    'text-primary'],
            'pm_completed'    => ['marked', 'complete',                  'bi-patch-check',       'text-success'],
            'pm_returned'     => ['returned', 'to the employee',         'bi-arrow-return-left', 'text-danger'],
            'admin_confirmed' => ['confirmed', '',                       'bi-shield-check',      'text-success'],
        ];

        $events = TaskReviewEvent::with(['user', 'task.project'])->latest()->limit(10)->get()
            ->filter(fn ($e) => $e->task && isset($eventMeta[$e->type]))
            ->map(fn ($e) => [
                'who'     => $e->user?->name ?? 'Someone',
                'before'  => $eventMeta[$e->type][0],
                'after'   => $eventMeta[$e->type][1],
                'icon'    => $eventMeta[$e->type][2],
                'color'   => $eventMeta[$e->type][3],
                'task'    => $e->task->title,
                'project' => $e->task->project?->name,
                'at'      => $e->created_at,
            ]);

        $logs = TaskLog::with(['user', 'task.project'])->latest()->limit(10)->get()
            ->filter(fn ($l) => $l->task)
            ->map(fn ($l) => [
                'who'     => $l->user?->name ?? 'Someone',
                'before'  => 'logged ' . (float) $l->hours . ' h on',
                'after'   => '',
                'icon'    => 'bi-clock-history',
                'color'   => 'text-primary',
                'task'    => $l->task->title,
                'project' => $l->task->project?->name,
                'at'      => $l->created_at,
            ]);

        $activity = $events->concat($logs)->sortByDesc('at')->take(4)->values();

        return view('admin.dashboard', [
            'totalUsers'      => User::count(),
            'pmCount'         => $roles['project_manager'] ?? 0,
            'tlCount'         => $roles['team_leader'] ?? 0,
            'employeeCount'   => $roles['employee'] ?? 0,
            'recentUsers'     => User::latest('id')->limit(5)->get(),
            'totalTasks'      => $totalTasks,
            'doneTasks'       => $doneTasks,
            'completionRate'  => $totalTasks ? round($doneTasks / $totalTasks * 100, 1) : 0,
            'inReview'        => (int) ($byStatus['in_review'] ?? 0),
            'overdueTasks'    => $overdueTasks,
            'highOpen'        => $highOpen,
            'projectStatus'   => $byProject->all(),
            'totalProjects'   => $totalProjects,
            'hoursTotal'      => $hoursTotal,
            'hoursWeek'       => $hoursWeek,
            'pendingHours'    => $pendingHours,
            'awaitingConfirm' => $awaitingConfirm,
            'deliveries'      => $deliveries,
            'activity'        => $activity,
            'taskChart'       => [
                'labels' => ['Completed', 'In Progress', 'In Review', 'Pending', 'Overdue'],
                'data'   => [$doneTasks, (int) ($byStatus['in_progress'] ?? 0), (int) ($byStatus['in_review'] ?? 0), (int) ($byStatus['todo'] ?? 0), $overdueTasks],
            ],
            'projectChart'    => [
                'labels' => ['Active', 'Planned', 'On Hold', 'Completed'],
                'data'   => [$byProject['active'] ?? 0, $byProject['planned'] ?? 0, $byProject['on_hold'] ?? 0, $byProject['completed'] ?? 0],
                'colors' => ['#2563EB', '#4F46E5', '#D97706', '#16A34A'],
            ],
        ]);
    }   

    /**
     * Project Manager Dashboard (Sprint & Delivery Oversight)
     */
    public function pm(): View
    {
        $pm = Auth::user();

        // Only data from this PM's own projects
        $myProject = fn ($q) => $q->where('project_manager_id', $pm->id);
        $mine = fn () => Task::whereHas('project', $myProject);

        $byStatus = $mine()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $totalTasks = (int) $byStatus->sum();
        $doneTasks = (int) ($byStatus['done'] ?? 0);
        $overdueTasks = $mine()->where('status', '!=', 'done')->whereDate('due_date', '<', today())->count();

        $projectStatus = $pm->projects()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        // Tasks the TL approved, waiting for this PM (urgent first)
        $waitingQuery = fn () => $mine()->where('status', 'in_review')->where('review_stage', 'pm');

        $waiting = $waitingQuery()
            ->with([
                'project', 'employees', 'assignee',
                'reviewEvents' => fn ($q) => $q->where('type', 'submitted')->with('user')->latest('id'),
            ])
            ->withSum('logs as logged_hours', 'hours')
            ->orderByRaw("CASE priority WHEN 'urgent' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3 ELSE 4 END")
            ->orderBy('id')
            ->limit(8)
            ->get();

        $deadlines = $pm->projects()
            ->whereIn('status', ['active', 'planned', 'on_hold'])
            ->withCount([
                'tasks',
                'tasks as done_count'    => fn ($q) => $q->where('status', 'done'),
                'tasks as overdue_count' => fn ($q) => $q->where('status', '!=', 'done')->whereDate('due_date', '<', today()),
            ])
            ->orderByRaw('deadline IS NULL')
            ->orderBy('deadline')
            ->limit(4)
            ->get();

        $leaders = $pm->reports()
            ->where('role', 'team_leader')
            ->withCount([
                'reports as employees_count' => fn ($q) => $q->where('role', 'employee'),
                'assignedTasks as open_count' => fn ($q) => $q->where('status', '!=', 'done')->whereHas('project', $myProject),
                'assignedTasks as review_count' => fn ($q) => $q->where('status', 'in_review')->whereHas('project', $myProject),
            ])
            ->orderBy('name')
            ->get();

        return view('pm.dashboard', [
            'user'           => $pm,
            'projectCount'   => (int) $projectStatus->sum(),
            'projectStatus'  => $projectStatus->all(),
            'totalTasks'     => $totalTasks,
            'openTasks'      => $totalTasks - $doneTasks,
            'completionRate' => $totalTasks ? round($doneTasks / $totalTasks * 100, 1) : 0,
            'overdueTasks'   => $overdueTasks,
            'leaderCount'    => $leaders->count(),
            'waiting'        => $waiting,
            'waitingTotal'   => $waitingQuery()->count(),
            'awaitingReason' => $mine()->where('status', 'in_review')->where('review_stage', 'employee')->count(),
            'deadlines'      => $deadlines,
            'leaders'        => $leaders,
        ]);
    }   

    /**
     * Team Leader Dashboard (Sub-Team & Code Reviews)
     */
    public function tl(): View
    {
        $tl = Auth::user();

        $order = "CASE priority WHEN 'urgent' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3 ELSE 4 END";

        // Tasks the project managers gave to this team leader
        $given = fn () => Task::where('assigned_to', $tl->id);

        $byStatus = $given()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $totalTasks = (int) $byStatus->sum();
        $doneTasks = (int) ($byStatus['done'] ?? 0);
        $overdueTasks = $given()->where('status', '!=', 'done')->whereDate('due_date', '<', today())->count();

        // Submitted by employees, waiting for this team leader
        $awaitingQuery = fn () => $given()->where('status', 'in_review')->where('review_stage', 'tl');

        $awaiting = $awaitingQuery()
            ->with([
                'project', 'employees',
                 'reviewEvents' => fn ($q) => $q->where('type', 'submitted')->latest('id'),
            ])
            ->withSum('logs as logged_hours', 'hours')
            ->orderByRaw($order)
            ->orderBy('id')
            ->limit(8)
            ->get();

        // Open tasks not yet given to an employee
        $unassignedQuery = fn () => $given()->where('status', '!=', 'done')->whereNull('employee_id');
        $unassigned = $unassignedQuery()->with('project')->orderByRaw($order)->orderBy('id')->limit(5)->get();

        // Employees with their most important open task
        $engineers = $tl->reports()
            ->where('role', 'employee')
            ->with(['employeeTasks' => fn ($q) => $q
                ->where('assigned_to', $tl->id)
                ->where('status', '!=', 'done')
                ->with('project')
                ->orderByRaw($order)
                ->orderByRaw('due_date IS NULL')
                ->orderBy('due_date')])
            ->withCount(['employeeTasks as open_count' => fn ($q) => $q->where('assigned_to', $tl->id)->where('status', '!=', 'done')])
            ->withSum(['taskLogs as hours_today' => fn ($q) => $q->whereDate('log_date', today())], 'hours')
            ->orderBy('name')
            ->get();

        return view('tl.dashboard', [
            'user'            => $tl,
            'engineers'       => $engineers,
            'activeCount'     => $engineers->where('status', 'active')->count(),
            'inactiveCount'   => $engineers->where('status', '!=', 'active')->count(),
            'totalTasks'      => $totalTasks,
            'openTasks'       => $totalTasks - $doneTasks,
            'doneTasks'       => $doneTasks,
            'overdueTasks'    => $overdueTasks,
            'awaiting'        => $awaiting,
            'awaitingTotal'   => $awaitingQuery()->count(),
            'unassigned'      => $unassigned,
            'unassignedTotal' => $unassignedQuery()->count(),
        ]);
    }   

    /**
     * Employee / Developer Workspace (Personal Sprints & Tasks)
     */
    public function employee(): View
    {
        $me = Auth::user();

        $order = "CASE priority WHEN 'urgent' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3 ELSE 4 END";
        // $mine = fn () => Task::where('employee_id', $me->id);
        $mine = fn () => Task::forEmployee($me->id);

        $byStatus = $mine()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $total = (int) $byStatus->sum();
        $done = (int) ($byStatus['done'] ?? 0);

        $open = fn () => $mine()->where('status', '!=', 'done');

        // Open tasks first (priority, then due date), done tasks last
        $tasks = $mine()
            ->with('project')
            ->withSum('logs as logged_hours', 'hours')
            ->orderByRaw("CASE WHEN status = 'done' THEN 1 ELSE 0 END")
            ->orderByRaw($order)
            ->orderByRaw('due_date IS NULL')
            ->orderBy('due_date')
            ->limit(8)
            ->get();

        // Hours written by this employee (deleted tasks are not counted)
        $myLogs = fn () => TaskLog::where('user_id', $me->id)->whereHas('task');
        $weekStart = now()->startOfWeek()->toDateString();
        $weekEnd = now()->endOfWeek()->toDateString();

        // Comments and decisions from TL, PM and admin
        
        // $feedback = TaskReviewEvent::whereHas('task', fn ($q) => $q->where('employee_id', $me->id))
        $feedback = TaskReviewEvent::whereHas('task', fn ($q) => $q->forEmployee($me->id))
            ->whereIn('type', ['tl_approved', 'tl_returned', 'pm_question', 'pm_completed', 'pm_returned', 'admin_confirmed'])
            ->with(['user', 'task'])
            ->latest('id')
            ->limit(5)
            ->get();

        return view('employee.dashboard', [
            'user'           => $me,
            'leader'         => $me->manager,
            'total'          => $total,
            'pending'        => (int) ($byStatus['todo'] ?? 0),
            'inProgress'     => (int) ($byStatus['in_progress'] ?? 0),
            'inReview'       => (int) ($byStatus['in_review'] ?? 0),
            'done'           => $done,
            'completionRate' => $total ? round($done / $total * 100, 1) : 0,
            'overdue'        => $open()->whereDate('due_date', '<', today())->count(),
            'dueThisWeek'    => $open()->whereBetween('due_date', [today()->toDateString(), today()->addDays(7)->toDateString()])->count(),
            'replyNeeded'    => $mine()->where('status', 'in_review')->where('review_stage', 'employee')->count(),
            'nextDue'        => $open()->whereNotNull('due_date')->orderBy('due_date')->first(),
            'tasks'          => $tasks,
            'hoursTotal'     => (float) $myLogs()->sum('hours'),
            'hoursWeek'      => (float) $myLogs()->whereBetween('log_date', [$weekStart, $weekEnd])->sum('hours'),
            'hoursToday'     => (float) $myLogs()->whereDate('log_date', today())->sum('hours'),
            'feedback'       => $feedback,
        ]);
    }
}
