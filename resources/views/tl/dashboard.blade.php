<x-layouts.dashboard title="Team Leader Dashboard">

    @php
        $priorityMeta = [
            'low'    => ['Low',    '#f1f5f9', '#475569'],
            'medium' => ['Medium', '#eff6ff', '#2563eb'],
            'high'   => ['High',   '#fff7ed', '#c2410c'],
            'urgent' => ['Urgent', '#fef2f2', '#b91c1c'],
        ];
        $statusMeta = [
            'todo'        => ['Pending',     '#f1f5f9', '#475569'],
            'in_progress' => ['In Progress', '#eff6ff', '#2563eb'],
            'in_review'   => ['In Review',   '#fffbeb', '#b45309'],
            'done'        => ['Done',        '#ecfdf5', '#047857'],
        ];
        $stageText = ['tl' => 'Needs your review', 'pm' => 'With the PM', 'employee' => 'Reply needed'];
        $plural = fn ($n, $word) => $n . ' ' . \Illuminate\Support\Str::plural($word, $n);
    @endphp

    {{-- Header --}}
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
        <div>
            <h3 class="fw-bold text-navy mb-1" style="font-size: 22px; letter-spacing: -0.4px;">
                Team Lead Hub
            </h3>
            <p class="text-muted fs-13 mb-0">
                Team Leader: <strong>{{ Auth::user()->name }}</strong> &bull; Managing {{ $plural($engineers->count(), 'employee') }}
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('tl.team.index') }}" class="btn btn-sm btn-outline-secondary rounded-3 px-3 py-2 fs-13">
                <i class="bi bi-people me-1"></i> My Sub-Team
            </a>
            <a href="{{ route('tl.tasks.index') }}" class="btn btn-sm btn-primary rounded-3 px-3 py-2 fs-13" style="background: var(--dash-brand); border: none;">
                <i class="bi bi-list-task me-1"></i> Team Tasks
            </a>
        </div>
    </div>

    {{-- Live KPI cards --}}
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-lg-3">
            <x-stat-card label="My Employees" :value="$engineers->count()" icon="bi-people-fill" color="teal"
                :footer="$activeCount . ' active • ' . $inactiveCount . ' inactive'" />
        </div>
        <div class="col-sm-6 col-lg-3">
            <x-stat-card label="Open Tasks" :value="$openTasks" icon="bi-list-task" color="primary"
                :footer="$unassignedTotal . ' not given to an employee yet'" />
        </div>
        <div class="col-sm-6 col-lg-3">
            <x-stat-card label="Reviews Awaiting You" :value="$awaitingTotal" icon="bi-patch-check" color="warning" valueClass="text-warning"
                footer="Submitted by employees, needs your check" />
        </div>
        <div class="col-sm-6 col-lg-3">
            <x-stat-card label="Completed Tasks" :value="$doneTasks" icon="bi-check2-circle" color="success" valueClass="text-success"
                :footer="'Of ' . $totalTasks . ' tasks • ' . $overdueTasks . ' overdue'" />
        </div>
    </div>

    {{-- Reviews waiting for the team leader --}}
    <x-card title="Reviews Waiting for You" icon="bi-clipboard-check" badge="{{ $awaitingTotal }} Pending" class="mb-4" noBodyPadding="true">
        <div class="table-responsive">
            <table class="dash-table align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 30%;">Task</th>
                        <th>Project</th>
                        <th>Employee</th>
                        <th>Priority</th>
                        <th>Submitted</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($awaiting as $task)
                        @php
                            $submitted = $task->reviewEvents->first();
                            [$pLabel, $pBg, $pColor] = $priorityMeta[$task->priority] ?? $priorityMeta['medium'];
                        @endphp
                        <tr>
                            <td>
                                <a href="{{ route('tl.tasks.show', $task) }}" class="fw-semibold text-navy text-decoration-none">{{ $task->title }}</a>
                                <small class="text-muted d-block">
                                    <i class="bi bi-clock-history me-1"></i>{{ (float) $task->logged_hours }} h logged / {{ $task->approvedHours() }} h approved
                                </small>
                            </td>
                            <td class="fs-13">{{ $task->project?->name }}</td>
                            <td class="fs-13">{{ $task->employee?->name ?? '—' }}</td>
                            <td><span class="badge rounded-pill" style="background: {{ $pBg }}; color: {{ $pColor }};">{{ $pLabel }}</span></td>
                            <td class="fs-12 text-muted">{{ $submitted?->created_at->diffForHumans() ?? '—' }}</td>
                            <td class="text-end">
                                <a href="{{ route('tl.tasks.show', $task) }}" class="btn btn-sm btn-primary rounded-2 px-3 py-1 fs-12" style="background: var(--dash-brand); border: none;">
                                    <i class="bi bi-clipboard-check me-1"></i> Review
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted fs-13 py-4">Nothing is waiting for your review.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($awaitingTotal > $awaiting->count())
            <div class="px-3 py-2 border-top fs-12 text-end">
                <a href="{{ route('tl.tasks.index', ['status' => 'in_review']) }}" class="text-decoration-none fw-semibold">View all reviews &rarr;</a>
            </div>
        @endif
    </x-card>

    <div class="row g-4">
        {{-- Sub-team --}}
        <div class="col-lg-8">
            <x-card title="Sub-Team Live Status" icon="bi-people" badge="{{ $plural($engineers->count(), 'employee') }}" class="mb-0 h-100" noBodyPadding="true">
                <div class="table-responsive">
                    <table class="dash-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Employee</th>
                                <th>Current Task</th>
                                <th>Priority</th>
                                <th>Status</th>
                                <th>Open</th>
                                <th>Today</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($engineers as $emp)
                                @php
                                    $current = $emp->employeeTasks->first();
                                    if ($current) {
                                        [$pLabel, $pBg, $pColor] = $priorityMeta[$current->priority] ?? $priorityMeta['medium'];
                                        [$sLabel, $sBg, $sColor] = $statusMeta[$current->status] ?? $statusMeta['todo'];
                                    }
                                @endphp
                                <tr>
                                    <td>
                                        <div class="fw-semibold text-navy fs-13">
                                            {{ $emp->name }}
                                            @if ($emp->status !== 'active')
                                                <span class="badge bg-danger-subtle text-danger fs-11 ms-1">Inactive</span>
                                            @endif
                                        </div>
                                        <small class="text-muted fs-12">{{ $emp->designation ?? '—' }}</small>
                                    </td>
                                    <td>
                                        @if ($current)
                                            <a href="{{ route('tl.tasks.show', $current) }}" class="fs-13 text-navy text-decoration-none fw-semibold">{{ \Illuminate\Support\Str::limit($current->title, 38) }}</a>
                                            <small class="text-muted d-block fs-12">{{ $current->project?->name }}</small>
                                        @else
                                            <span class="text-muted fs-13">No open task</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($current)
                                            <span class="badge rounded-pill" style="background: {{ $pBg }}; color: {{ $pColor }};">{{ $pLabel }}</span>
                                        @else — @endif
                                    </td>
                                    <td>
                                        @if ($current)
                                            <span class="badge rounded-pill" style="background: {{ $sBg }}; color: {{ $sColor }};">{{ $sLabel }}</span>
                                            @if ($current->status === 'in_review' && $current->review_stage)
                                                <small class="d-block text-muted fs-11">{{ $stageText[$current->review_stage] ?? '' }}</small>
                                            @endif
                                        @else — @endif
                                    </td>
                                    <td class="fs-13">{{ $emp->open_count }}</td>
                                    <td class="fs-13 fw-semibold">{{ (float) $emp->hours_today }} h</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted fs-13 py-4">No employee reports to you yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>
        </div>

        {{-- Waiting to be given to an employee --}}
        <div class="col-lg-4">
            <x-card title="Waiting to be Assigned" icon="bi-inbox-fill" badge="{{ $unassignedTotal }}" class="mb-0 h-100">
                @forelse ($unassigned as $task)
                    @php [$pLabel, $pBg, $pColor] = $priorityMeta[$task->priority] ?? $priorityMeta['medium']; @endphp
                    <div class="py-2 {{ ! $loop->last ? 'border-bottom' : '' }}">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <a href="{{ route('tl.tasks.show', $task) }}" class="fs-13 fw-semibold text-navy text-decoration-none">{{ \Illuminate\Support\Str::limit($task->title, 34) }}</a>
                            <span class="badge rounded-pill" style="background: {{ $pBg }}; color: {{ $pColor }};">{{ $pLabel }}</span>
                        </div>
                        <small class="text-muted fs-12">
                            {{ $task->project?->name }}
                            @if ($task->due_date) &bull; due {{ $task->due_date->format('M d') }} @endif
                        </small>
                    </div>
                @empty
                    <p class="text-muted fs-13 mb-0">Every open task is given to an employee.</p>
                @endforelse

                @if ($unassignedTotal > 0)
                    <a href="{{ route('tl.tasks.index') }}" class="btn btn-sm btn-outline-primary w-100 mt-3">Assign in Team Tasks</a>
                @endif
            </x-card>
        </div>
    </div>

</x-layouts.dashboard>