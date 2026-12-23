<x-layouts.dashboard title="Admin Dashboard">

    {{-- Welcome Banner & Quick Creation Actions --}}
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
        <div>
            <h3 class="fw-bold text-navy mb-1" style="font-size: 22px; letter-spacing: -0.4px;">
                Executive Command Center
            </h3>
            <p class="text-muted fs-13 mb-0">
                Baseline IT Development Pvt Ltd &bull; Full Organization &amp; Project Overview
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.users.create', ['role' => 'project_manager']) }}" class="btn btn-sm text-white rounded-3 px-3 py-2 fs-13 shadow-sm" style="background: #4f46e5;">
                <i class="bi bi-briefcase-fill me-1"></i> + Create PM
            </a>
            <a href="{{ route('admin.users.create', ['role' => 'team_leader']) }}" class="btn btn-sm text-white rounded-3 px-3 py-2 fs-13 shadow-sm" style="background: #d97706;">
                <i class="bi bi-diagram-3-fill me-1"></i> + Create TL
            </a>
            <a href="{{ route('admin.users.create', ['role' => 'employee']) }}" class="btn btn-sm text-white rounded-3 px-3 py-2 fs-13 shadow-sm" style="background: #059669;">
                <i class="bi bi-person-plus-fill me-1"></i> + Create Employee
            </a>
            <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-outline-secondary rounded-3 px-3 py-2 fs-13">
                <i class="bi bi-people-fill me-1"></i> Team Directory
            </a>
        </div>
    </div>

    {{-- Team Overview Quick Metrics (PM, TL, Employee, Total) --}}
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-lg-3">
            <div class="dash-card p-3 h-100 position-relative">
                <div class="d-flex align-items-center justify-content-between mb-2">
                     <a href="{{route('admin.users.index')}}" class="fs-11 fw-semibold text-decoration-none" ><span class="fs-12 text-muted fw-medium">Total Staff</span></a>
                    <span class="rounded-2 d-flex align-items-center justify-content-center" style="width: 34px; height: 34px; background: #eff6ff; color: #2563eb;">
                        <i class="bi bi-people-fill"></i>
                    </span>
                </div>
                <div class="fs-24 fw-bold text-navy mb-1">{{ $totalUsers ?? 4 }}</div>
                <div class="d-flex align-items-center justify-content-between">
                    <small class="text-muted fs-11">Registered workspace users</small>
                    <!-- <a href="{{ route('admin.users.index') }}" class="fs-11 fw-semibold text-decoration-none">Manage &rarr;</a> -->
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-3">
            <div class="dash-card p-3 h-100 position-relative" style="border-top: 3px solid #4f46e5;">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <a href="{{ route('admin.users.index', ['role' => 'project_manager']) }}"
                        class="text-decoration-none fw-semibold fs-11">
                        <span class="fs-12 text-muted fw-medium">Project Managers (PM)</span>
                    </a>    
                    <span class="rounded-2 d-flex align-items-center justify-content-center" style="width: 34px; height: 34px; background: #eef2ff; color: #4f46e5;">
                        <i class="bi bi-briefcase-fill"></i>
                    </span>
                </div>
                <div class="fs-24 fw-bold mb-1" style="color: #4f46e5;">{{ $pmCount ?? 1 }}</div>
                <div class="d-flex align-items-center justify-content-between">
                    <small class="text-muted fs-11">Client Projects &amp; Sprints</small>
                    <!-- <a href="{{ route('admin.users.create', ['role' => 'project_manager']) }}" class="fs-11 fw-semibold text-decoration-none" style="color: #4f46e5;">+ Add PM</a> -->
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-3">
            <div class="dash-card p-3 h-100 position-relative" style="border-top: 3px solid #d97706;">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <a href="{{ route('admin.users.index', ['role' => 'team_leader']) }}"
                        class="text-decoration-none fw-semibold fs-11">
                        <span class="fs-12 text-muted fw-medium">Team Leaders (TL)</span> 
                    </a>
                    <span class="rounded-2 d-flex align-items-center justify-content-center" style="width: 34px; height: 34px; background: #fffbeb; color: #d97706;">
                        <i class="bi bi-diagram-3-fill"></i>
                    </span>
                </div>
                <div class="fs-24 fw-bold mb-1" style="color: #d97706;">{{ $tlCount ?? 1 }}</div>
                <div class="d-flex align-items-center justify-content-between">
                    <small class="text-muted fs-11">Technical Leads &amp; Reviews</small>
                    <!-- <a href="{{ route('admin.users.create', ['role' => 'team_leader']) }}" class="fs-11 fw-semibold text-decoration-none" style="color: #d97706;">+ Add TL</a> -->
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-3">
            <div class="dash-card p-3 h-100 position-relative" style="border-top: 3px solid #059669;">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <a href="{{ route('admin.users.index', ['role' => 'employee']) }}"
                        class="text-decoration-none fw-semibold fs-11">
                        <span class="fs-12 text-muted fw-medium">Employees / Developers</span>
                    </a>
                    <span class="rounded-2 d-flex align-items-center justify-content-center" style="width: 34px; height: 34px; background: #ecfdf5; color: #059669;">
                        <i class="bi bi-person-badge-fill"></i>
                    </span>
                </div>
                <div class="fs-24 fw-bold mb-1" style="color: #059669;">{{ $employeeCount ?? 1 }}</div>
                <div class="d-flex align-items-center justify-content-between">
                    <small class="text-muted fs-11">Engineers &amp; Execution</small>
                    <!-- <a href="{{ route('admin.users.create', ['role' => 'employee']) }}" class="fs-11 fw-semibold text-decoration-none" style="color: #059669;">+ Add Emp</a> -->
                </div>
            </div>
        </div>
    </div>

    {{-- 8 Metric Cards Grid --}}
    {{-- Live metrics --}}
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-lg-3">
        <x-stat-card label="Active Projects" :value="$projectStatus['active'] ?? 0" icon="bi-folder-check" color="teal"
            :footer="($projectStatus['planned'] ?? 0) . ' planned • ' . ($projectStatus['on_hold'] ?? 0) . ' on hold'" />
    </div>
    <div class="col-sm-6 col-lg-3">
        <x-stat-card label="Total Tasks" :value="$totalTasks" icon="bi-list-task" color="indigo"
            :footer="'Across ' . $totalProjects . ' projects'" />
    </div>
    <div class="col-sm-6 col-lg-3">
        <x-stat-card label="Completed Tasks" :value="$doneTasks" icon="bi-check-circle-fill" color="success" valueClass="text-success"
            :trend="$completionRate . '%'" footer="completion rate" />
    </div>
    <div class="col-sm-6 col-lg-3">
        <x-stat-card label="Awaiting Review" :value="$inReview" icon="bi-hourglass-split" color="warning" valueClass="text-warning"
            footer="Waiting for TL or PM sign-off" />
    </div>
    <div class="col-sm-6 col-lg-3">
        <x-stat-card label="Overdue Tasks" :value="$overdueTasks" icon="bi-exclamation-triangle-fill" color="danger" valueClass="text-danger"
            footer="Past due date and not done" />
    </div>
    <div class="col-sm-6 col-lg-3">
        <x-stat-card label="High Priority Open" :value="$highOpen" icon="bi-fire" color="danger"
            footer="Urgent and high, not done" />
    </div>
    <div class="col-sm-6 col-lg-3">
        <x-stat-card label="Hours Logged" :value="$hoursTotal . ' h'" icon="bi-clock-history" color="sky"
            :footer="'This week: ' . $hoursWeek . ' h'" />
    </div>
    <div class="col-sm-6 col-lg-3">
        <a href="{{ route('admin.hours.index') }}" class="text-decoration-none">
            <x-stat-card label="Pending Hour Requests" :value="$pendingHours" icon="bi-hourglass" color="primary"
                :footer="$awaitingConfirm . ' completed tasks await confirmation'" />
        </a>
    </div>
</div>

    {{-- Interactive Visual Analytics Row --}}
    {{-- Charts --}}
    <div class="row g-4 mb-4">
        <div class="col-lg-8">
            <x-card title="Task Distribution by Status" icon="bi-bar-chart-fill" badge="{{ $totalTasks }} tasks" class="h-100">
                <div style="height: 260px;"><canvas id="taskStatusBarChart"></canvas></div>
            </x-card>
        </div>

        <div class="col-lg-4">
            <x-card title="Project Portfolio" icon="bi-pie-chart-fill" badge="{{ $totalProjects }} Total" class="h-100">
                <div class="d-flex flex-column align-items-center justify-content-center">
                    <div style="width: 190px; height: 190px;"><canvas id="projectDoughnutChart"></canvas></div>
                    <div class="d-flex flex-wrap justify-content-center gap-2 mt-3 fs-12">
                        @foreach ($projectChart['labels'] as $i => $label)
                            <span class="badge" style="background: {{ $projectChart['colors'][$i] }}1a; color: {{ $projectChart['colors'][$i] }};">
                                {{ $label }} ({{ $projectChart['data'][$i] }})
                            </span>
                        @endforeach
                    </div>
                </div>
            </x-card>
        </div>
    </div>


    {{-- Upcoming Milestones & Recent Audit Activities --}}
    <div class="row g-4 mb-4">
        <div class="col-lg-8">
            <x-card title="Active Deliveries &bull; Milestones" icon="bi-folder-fill" class="mb-0" noBodyPadding="true">
                <x-slot:action>
                    <a href="{{ route('admin.projects.index') }}" class="fs-12 text-decoration-none fw-semibold">View All Projects &rarr;</a>
                </x-slot:action>

                <div class="table-responsive">
                    <table class="dash-table">
                        <thead>
                            <tr>
                               <th>Project</th>
                                <th>Lead PM</th>
                                <th>Deadline</th>
                                <th>Progress</th>
                                <th>Hours</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($deliveries as $project)
                                @php
                                    $pct = $project->tasks_count ? round($project->done_tasks_count / $project->tasks_count * 100) : 0;
                                    $late = $project->deadline && $project->deadline->isPast() && $project->status !== 'completed';
                                    $bar = $late ? 'bg-danger' : ($pct >= 75 ? 'bg-success' : ($pct >= 40 ? 'bg-primary' : 'bg-warning'));
                                    $meta = [
                                        'planned'   => ['Planned',  '#eff6ff', '#2563eb'],
                                        'active'    => ['Active',   '#ecfdf5', '#047857'],
                                        'on_hold'   => ['On Hold',  '#fffbeb', '#b45309'],
                                        'completed' => ['Completed', '#f1f5f9', '#475569'],
                                    ][$project->status] ?? ['—', '#f1f5f9', '#475569'];
                                    $detail = \Illuminate\Support\Facades\Route::has('admin.projects.show')
                                        ? route('admin.projects.show', $project)
                                        : route('admin.projects.edit', $project);
                                @endphp
                                <tr>
                                    <td>
                                        <a href="{{ $detail }}" class="fw-semibold text-navy text-decoration-none">{{ $project->name }}</a>
                                        <small class="text-muted d-block">{{ $project->done_tasks_count }} / {{ $project->tasks_count }} tasks done</small>
                                    </td>
                                    <td class="fs-13">{{ $project->manager?->name ?? '—' }}</td>
                                    <td class="fs-12 {{ $late ? 'text-danger fw-semibold' : 'text-muted' }}">
                                        {{ $project->deadline?->format('M d, Y') ?? '—' }}
                                        @if ($late)<i class="bi bi-exclamation-circle-fill ms-1" title="Overdue"></i>@endif
                                    </td>
                                    <td style="width: 140px;">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="progress flex-grow-1" style="height: 6px;">
                                                <div class="progress-bar {{ $bar }}" role="progressbar" style="width: {{ $pct }}%"></div>
                                            </div>
                                            <span class="fs-12 fw-semibold">{{ $pct }}%</span>
                                        </div>
                                    </td>
                                    <td class="fs-13">{{ (float) $project->total_hours }} h</td>
                                    <td>
                                        <span class="badge rounded-pill" style="background: {{ $meta[1] }}; color: {{ $meta[2] }};">{{ $late ? 'Delayed' : $meta[0] }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted fs-13 py-4">No active projects yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>
        </div>

        <div class="col-lg-4">
            <x-card title="Recent Activity" icon="bi-clock-history" class="mb-0">
                <x-slot:action>
                    <x-badge status="active" text="Live" />
                </x-slot:action>

                <div class="d-flex flex-column gap-3 fs-13">
                    @forelse ($activity as $a)
                        <div class="d-flex gap-2">
                            <span class="{{ $a['color'] }} mt-1"><i class="bi {{ $a['icon'] }} fs-6"></i></span>
                            <div>
                                <span class="fw-semibold text-navy">{{ $a['who'] }}</span>
                                {{ $a['before'] }} <em>{{ $a['task'] }}</em> {{ $a['after'] }}
                                <small class="text-muted d-block fs-11">{{ $a['at']->diffForHumans() }} &bull; {{ $a['project'] ?? '—' }}</small>
                            </div>
                        </div>
                    @empty
                        <p class="text-muted fs-13 mb-0">No activity yet.</p>
                    @endforelse
                </div>
            </x-card>
        </div>
    </div>

    {{-- Workspace Team Roster (PM, TL, Employees) --}}
    @if (isset($recentUsers) && count($recentUsers) > 0)
        <div class="row g-4 mb-4">
            <div class="col-12">
                <x-card title="Workspace Team Roster &bull; Quick Access" icon="bi-people-fill" noBodyPadding="true">
                    <x-slot:action>
                        <a href="{{ route('admin.users.index') }}" class="fs-12 text-decoration-none fw-semibold">View All Staff &rarr;</a>
                    </x-slot:action>

                    <div class="table-responsive">
                        <table class="dash-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Name &amp; Email</th>
                                    <th>Role</th>
                                    <th>Designation</th>
                                    <th>Phone</th>
                                    <th>Status</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($recentUsers as $userItem)
                                    @php
                                        $roleBadge = match($userItem->role) {
                                            'admin'           => ['label' => 'Administrator',   'bg' => '#1e293b', 'color' => '#ffffff', 'icon' => 'bi-shield-shaded'],
                                            'project_manager' => ['label' => 'Project Manager', 'bg' => '#eef2ff', 'color' => '#4f46e5', 'icon' => 'bi-briefcase-fill'],
                                            'team_leader'     => ['label' => 'Team Leader',     'bg' => '#fffbeb', 'color' => '#b45309', 'icon' => 'bi-diagram-3-fill'],
                                            'employee'        => ['label' => 'Employee',        'bg' => '#ecfdf5', 'color' => '#047857', 'icon' => 'bi-person-badge-fill'],
                                            default           => ['label' => ucfirst($userItem->role), 'bg' => '#f1f5f9', 'color' => '#475569', 'icon' => 'bi-person'],
                                        };
                                        $initials = collect(explode(' ', $userItem->name))->map(fn($p) => strtoupper(substr($p, 0, 1)))->take(2)->join('');
                                    @endphp
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold shadow-sm flex-shrink-0"
                                                     style="width: 32px; height: 32px; background: {{ $roleBadge['bg'] }}; color: {{ $roleBadge['color'] }}; font-size: 11px;">
                                                    {{ $initials }}
                                                </div>
                                                <div>
                                                    <div class="fw-semibold text-navy fs-13">{{ $userItem->name }}</div>
                                                    <small class="text-muted fs-11">{{ $userItem->email }}</small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge rounded-pill px-2.5 py-1 fs-11"
                                                  style="background: {{ $roleBadge['bg'] }}; color: {{ $roleBadge['color'] }}; font-weight: 600;">
                                                <i class="bi {{ $roleBadge['icon'] }} me-1"></i> {{ $roleBadge['label'] }}
                                            </span>
                                        </td>
                                        <td class="fs-12 text-secondary">{{ $userItem->designation ?? '—' }}</td>
                                        <td class="fs-12 text-secondary">{{ $userItem->phone ?? '—' }}</td>
                                        <td>
                                            <span class="badge {{ $userItem->status === 'active' ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }} fs-11">
                                                {{ ucfirst($userItem->status) }}
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            <a href="{{ route('admin.users.edit', $userItem) }}" class="btn btn-sm btn-outline-secondary px-2 py-1 fs-11 rounded-2">
                                                <i class="bi bi-pencil-square"></i> Edit
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-card>
            </div>
        </div>
    @endif

    <x-slot:scripts>
    <script>
    $(document).ready(function () {
        const taskChart = @json($taskChart);
        const projectChart = @json($projectChart);

        const barCtx = document.getElementById('taskStatusBarChart');
        if (barCtx) {
            new Chart(barCtx, {
                type: 'bar',
                data: {
                    labels: taskChart.labels,
                    datasets: [{
                        label: 'Tasks',
                        data: taskChart.data,
                        backgroundColor: ['#16A34A', '#2563EB', '#D97706', '#64748B', '#DC2626'],
                        borderRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#F1F5F9' } },
                        x: { grid: { display: false } }
                    }
                }
            });
        }

        const doughnutCtx = document.getElementById('projectDoughnutChart');
        if (doughnutCtx) {
            new Chart(doughnutCtx, {
                type: 'doughnut',
                data: {
                    labels: projectChart.labels,
                    datasets: [{
                        data: projectChart.data,
                        backgroundColor: projectChart.colors,
                        borderWidth: 2,
                        borderColor: '#FFFFFF'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '72%',
                    plugins: { legend: { display: false } }
                }
            });
        }
    });
    </script>
</x-slot:scripts>

</x-layouts.dashboard>
