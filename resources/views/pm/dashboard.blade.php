<x-layouts.dashboard title="Project Manager Workspace">

    {{-- Header Banner --}}
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
        <div>
            <h3 class="fw-bold text-navy mb-1" style="font-size: 22px; letter-spacing: -0.4px;">
                Delivery Management
            </h3>
            <p class="text-muted fs-13 mb-0">
                Welcome, <strong>{{ Auth::user()->name }}</strong> &bull; Tracking {{ $projectCount }} assigned {{ \Illuminate\Support\Str::plural('project', $projectCount) }}
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('pm.projects.index') }}" class="btn btn-sm btn-outline-secondary rounded-3 px-3 py-2 fs-13">
                <i class="bi bi-folder-symlink-fill me-1"></i> My Projects
            </a>
            <a href="{{ route('pm.tasks.overview') }}" class="btn btn-sm btn-primary rounded-3 px-3 py-2 fs-13" style="background: var(--dash-brand); border: none;">
                <i class="bi bi-kanban me-1"></i> Task Management
            </a>
        </div>
    </div>
    @php $hours = auth()->user()->hoursSummary(); @endphp

{{-- Hours overview --}}
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="dash-card p-3 d-flex align-items-center gap-3">
            <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; background: #eef2ff; color: #4f46e5; font-size: 20px;">
                <i class="bi bi-clock-history"></i>
            </div>
            <div>
                <div class="fs-12 text-muted fw-medium">Total Hours (all projects)</div>
                <div class="fs-20 fw-bold" style="color: #4f46e5;">{{ $hours['total_hours'] }} h</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="dash-card p-3 d-flex align-items-center gap-3">
            <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; background: #ecfdf5; color: #059669; font-size: 20px;">
                <i class="bi bi-calendar-week"></i>
            </div>
            <div>
                <div class="fs-12 text-muted fw-medium">Hours This Week</div>
                <div class="fs-20 fw-bold" style="color: #059669;">{{ $hours['week_hours'] }} h</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="dash-card p-3 d-flex align-items-center gap-3">
            <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; background: #fffbeb; color: #d97706; font-size: 20px;">
                <i class="bi bi-folder-check"></i>
            </div>
            <div>
                <div class="fs-12 text-muted fw-medium">Projects</div>
                <div class="fs-20 fw-bold" style="color: #d97706;">{{ $hours['projects']->count() }}</div>
            </div>
        </div>
    </div>
</div>

{{-- Hours by project --}}
<x-card title="Hours by Project" icon="bi-bar-chart-line-fill" noBodyPadding="true" class="mb-4">
    <div class="table-responsive">
        <table class="dash-table align-middle mb-0">
            <thead>
                <tr>
                    <th style="width: 36%;">Project</th>
                    <th>Tasks</th>
                    <th>Progress</th>
                    <th class="text-end">Hours</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($hours['projects'] as $p)
                    @php $percent = $p->tasks_count ? round($p->done_tasks_count / $p->tasks_count * 100) : 0; @endphp
                    <tr>
                        <td>
                            <a href="{{ route('pm.tasks.index', $p) }}" class="fw-semibold text-navy text-decoration-none fs-13">{{ $p->name }}</a>
                        </td>
                        <td class="fs-13">{{ $p->done_tasks_count }} / {{ $p->tasks_count }} done</td>
                        <td style="min-width: 130px;">
                            <div class="progress" style="height: 6px;">
                                <div class="progress-bar bg-success" style="width: {{ $percent }}%;"></div>
                            </div>
                            <small class="text-muted fs-12">{{ $percent }}%</small>
                        </td>
                        <td class="text-end fs-13 fw-semibold">{{ (float) $p->total_hours }} h</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted fs-13 py-4">No projects yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-card>

    {{-- Live KPI metrics --}}
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-lg-3">
            <x-stat-card label="My Projects" :value="$projectCount" icon="bi-briefcase-fill" color="primary"
                :footer="($projectStatus['active'] ?? 0) . ' active • ' . ($projectStatus['on_hold'] ?? 0) . ' on hold'" />
        </div>
        <div class="col-sm-6 col-lg-3">
            <x-stat-card label="Open Tasks" :value="$openTasks" icon="bi-list-task" color="indigo"
                :footer="'With ' . $leaderCount . ' team leaders'" />
        </div>
        <div class="col-sm-6 col-lg-3">
            <x-stat-card label="Pending PM Reviews" :value="$waitingTotal" icon="bi-patch-check-fill" color="warning" valueClass="text-warning"
                footer="Approved by team leaders, needs your check" />
        </div>
        <div class="col-sm-6 col-lg-3">
            <x-stat-card label="Completion Rate" :value="$completionRate . '%'" icon="bi-check-circle-fill" color="success" valueClass="text-success"
                :footer="$overdueTasks . ' overdue tasks'" />
        </div>
    </div>

    {{-- Pending reviews --}}
    <x-card title="Deliverables Waiting for PM Approval" icon="bi-hourglass-top" badge="{{ $waitingTotal }} Pending Reviews" class="mb-4" noBodyPadding="true">
        <div class="table-responsive">
            <table class="dash-table align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 30%;">Task / Deliverable</th>
                        <th>Project</th>
                        <th>Submitted By</th>
                        <th>Priority</th>
                        <th>Submitted</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($waiting as $task)
                        @php
                            $submitted = $task->reviewEvents->first();
                            $badge = [
                                'low'    => ['Low',    '#f1f5f9', '#475569'],
                                'medium' => ['Medium', '#eff6ff', '#2563eb'],
                                'high'   => ['High',   '#fff7ed', '#c2410c'],
                                'urgent' => ['Urgent', '#fef2f2', '#b91c1c'],
                            ][$task->priority] ?? ['—', '#f1f5f9', '#475569'];
                        @endphp
                        <tr>
                            <td>
                                <a href="{{ route('pm.tasks.show', $task) }}" class="fw-semibold text-navy text-decoration-none">{{ $task->title }}</a>
                                <small class="text-muted d-block">
                                    <i class="bi bi-clock-history me-1"></i>{{ (float) $task->logged_hours }} h logged / {{ $task->approvedHours() }} h approved
                                </small>
                            </td>
                            <td class="fs-13">{{ $task->project?->name }}</td>
                            <td class="fs-13">
                                {{ $task->employee?->name ?? '—' }}
                                <small class="text-muted d-block">
                                    TL: <span>
                                            {{ $submitted?->user?->name ?? ($task->employee_names ?: '—') }}
                                    </span>
                                      <!-- {{ $task->assignee?->name ?? '—' }} -->
                                </small>
                            </td>
                            <td>
                                <span class="badge rounded-pill" style="background: {{ $badge[1] }}; color: {{ $badge[2] }};">{{ $badge[0] }}</span>
                            </td>
                            <td class="fs-12 text-muted">{{ $submitted?->created_at->diffForHumans() ?? '—' }}</td>
                            <td class="text-end">
                                <a href="{{ route('pm.tasks.show', $task) }}" class="btn btn-sm btn-primary rounded-2 px-3 py-1 fs-12" style="background: var(--dash-brand); border: none;">
                                    <i class="bi bi-clipboard-check me-1"></i> Review
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted fs-13 py-4">No deliverables are waiting for your approval.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($awaitingReason || $waitingTotal > $waiting->count())
            <div class="px-3 py-2 border-top fs-12 text-muted d-flex flex-wrap justify-content-between gap-2">
                <span>
                    @if ($awaitingReason)
                        {{ $awaitingReason }} {{ \Illuminate\Support\Str::plural('task', $awaitingReason) }} waiting for an employee's reason.
                    @endif
                </span>
                @if ($waitingTotal > $waiting->count())
                    <a href="{{ route('pm.tasks.overview', ['review' => 'pm']) }}" class="text-decoration-none fw-semibold">View all pending reviews &rarr;</a>
                @endif
            </div>
        @endif
    </x-card>

    {{-- Deadlines and team workload --}}
    <div class="row g-4">
        <div class="col-lg-6">
            <x-card title="Project Deadlines" icon="bi-diagram-3-fill" badge="{{ $deadlines->count() }} Projects" class="h-100 mb-0">
                @forelse ($deadlines as $project)
                    @php
                        $pct = $project->tasks_count ? round($project->done_count / $project->tasks_count * 100) : 0;
                        $late = $project->deadline && $project->deadline->isPast();
                    @endphp
                        <div class="{{ ! $loop->last ? 'mb-4' : '' }}">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                            <a href="{{ route('pm.tasks.index', $project) }}" class="fw-semibold text-navy fs-14 text-decoration-none">{{ $project->name }}</a>
                            <span class="fs-12 {{ $late ? 'text-danger fw-semibold' : 'text-muted' }}">{{ $project->deadline?->format('M d, Y') ?? 'No deadline' }}</span>
                        </div>
                        <div class="progress" style="height: 6px;">
                            <div class="progress-bar {{ $late ? 'bg-danger' : 'bg-primary' }}" role="progressbar" style="width: {{ $pct }}%"></div>
                        </div>
                        <small class="text-muted fs-12 d-block mt-1">
                            {{ $project->done_count }} of {{ $project->tasks_count }} tasks done &bull; {{ $project->overdue_count }} overdue
                        </small>
                    </div>
                @empty
                    <p class="text-muted fs-13 mb-0">No open projects.</p>
                @endforelse
            </x-card>
        </div>

        <div class="col-lg-6">
            <x-card title="Team Workload" icon="bi-people-fill" badge="{{ $leaderCount }} Team Leaders" class="h-100 mb-0">
                @forelse ($leaders as $tl)
                    @php $initials = collect(explode(' ', $tl->name))->map(fn ($p) => strtoupper(substr($p, 0, 1)))->take(2)->join(''); @endphp
                    <div class="d-flex justify-content-between align-items-center py-2 {{ ! $loop->last ? 'border-bottom' : '' }}">
                        <div class="d-flex align-items-center gap-2">
                            <div class="user-avatar-sm" style="background: rgba(217, 119, 6, 0.1); color: #d97706;">{{ $initials }}</div>
                            <div>
                                <div class="fw-semibold text-navy fs-13">{{ $tl->name }}</div>
                                <small class="text-muted fs-11">
                                    {{ $tl->designation ?? 'Team Leader' }} &bull; {{ $tl->employees_count }} {{ \Illuminate\Support\Str::plural('employee', $tl->employees_count) }}
                                </small>
                            </div>
                        </div>
                        <div class="text-end">
                            <span class="badge bg-light text-navy border">{{ $tl->open_count }} open</span>
                            @if ($tl->review_count)
                                <span class="badge bg-warning-subtle text-warning border">{{ $tl->review_count }} in review</span>
                            @endif
                        </div>
                    </div>
                    @empty
                        <p class="text-muted fs-13 mb-0">No team leader reports to you yet.</p>
                    @endforelse
            </x-card>
        </div>
    </div>
</x-layouts.dashboard>
