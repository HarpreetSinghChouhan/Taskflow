<x-layouts.dashboard title="Project Progress">

    <x-slot name="styles">
        <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
        <style>
            #projectTasksTable_wrapper .dataTables_filter {
                display: none;
            }
            #projectTasksTable_wrapper .dataTables_length label {
                font-size: 13px;
                color: #64748b;
                display: flex;
                align-items: center;
                gap: 6px;
            }
            #projectTasksTable_wrapper .dataTables_info {
                font-size: 12px;
                color: #64748b;
            }
            #projectTasksTable_wrapper .dataTables_paginate .pagination {
                margin: 0;
            }
            #projectTasksTable_wrapper .dataTables_paginate .page-link {
                font-size: 12px;
                padding: 4px 10px;
                border-radius: 6px;
                margin: 0 2px;
            }
            #projectTasksTable thead th {
                cursor: pointer;
                white-space: nowrap;
            }
            #projectTasksTable thead th.no-sort {
                cursor: default;
            }
            .dt-footer-bar {
                border-top: 1px solid #e2e8f0;
                padding: 12px 16px;
            }
        </style>
    </x-slot>

    @php
        $statusMeta = [
            'todo'        => ['Pending',     '#f1f5f9', '#475569'],
            'in_progress' => ['In Progress', '#eff6ff', '#2563eb'],
            'in_review'   => ['In Review',   '#fffbeb', '#b45309'],
            'done'        => ['Done',        '#ecfdf5', '#047857'],
        ];
        $priorityMeta = [
            'low'    => ['Low',    '#f1f5f9', '#475569'],
            'medium' => ['Medium', '#eff6ff', '#2563eb'],
            'high'   => ['High',   '#fff7ed', '#c2410c'],
            'urgent' => ['Urgent', '#fef2f2', '#b91c1c'],
        ];
        $cards = [
            ['Progress',                  $percent . '%',                           'bi-graph-up-arrow',     '#ecfdf5', '#059669'],
            ['Tasks Done',                $counts['done'] . ' / ' . $total,         'bi-check2-square',      '#eff6ff', '#2563eb'],
            ['Hours (logged / approved)', $totalHours . ' / ' . $approvedTotal . ' h', 'bi-clock-history',   '#eef2ff', '#4f46e5'],
            ['Overdue Tasks',             $overdue,                                 'bi-exclamation-circle', '#fef2f2', '#dc2626'],
        ];
        $stageText = [
            'tl'       => 'With team leader',
            'pm'       => 'With project manager',
            'employee' => 'Waiting for employee reply',
        ];
    @endphp

    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center gap-3 mb-4">
        <div>
            <a href="{{ route('admin.projects.index') }}" class="text-decoration-none text-muted fs-13 d-inline-flex align-items-center gap-1 mb-2">
                <i class="bi bi-arrow-left"></i> Back to Projects
            </a>
            <h3 class="fw-bold text-navy mb-1" style="font-size: 22px; letter-spacing: -0.4px;">{{ $project->name }}</h3>
            <p class="text-muted fs-13 mb-0">
                Manager: {{ $project->manager?->name ?? '—' }} &bull;
                {{ $project->start_date?->format('M d, Y') ?? '—' }} to {{ $project->deadline?->format('M d, Y') ?? '—' }} &bull;
                <span class="text-capitalize">{{ str_replace('_', ' ', $project->status) }}</span>
            </p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('admin.projects.edit', $project) }}" class="btn btn-sm btn-outline-secondary px-3 py-2 rounded-3">
                <i class="bi bi-pencil-square me-1"></i> Edit Project
            </a>
            <a href="{{ route('admin.tasks.create', $project) }}" class="btn btn-sm btn-primary px-3 py-2 rounded-3">
                <i class="bi bi-plus-lg me-1"></i> New Task
            </a>
        </div>
    </div>

    {{-- Summary cards --}}
    <div class="row g-3 mb-4">
        @foreach ($cards as [$label, $value, $icon, $bg, $color])
            <div class="col-6 col-xl-3">
                <div class="dash-card p-3 d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; background: {{ $bg }}; color: {{ $color }}; font-size: 20px;">
                        <i class="bi {{ $icon }}"></i>
                    </div>
                    <div>
                        <div class="fs-12 text-muted fw-medium">{{ $label }}</div>
                        <div class="fs-20 fw-bold" style="color: {{ $color }};">{{ $value }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Status breakdown --}}
    <div class="dash-card p-3 mb-4">
        <div class="progress mb-2" style="height: 10px;">
            @foreach ($statusMeta as $key => [$label, $bg, $color])
                @if ($total && $counts[$key])
                    <div class="progress-bar" style="width: {{ $counts[$key] / $total * 100 }}%; background: {{ $color }};" title="{{ $label }}"></div>
                @endif
            @endforeach
        </div>
        <div class="d-flex flex-wrap gap-3 fs-12">
            @foreach ($statusMeta as $key => [$label, $bg, $color])
                <span><i class="bi bi-circle-fill me-1" style="color: {{ $color }}; font-size: 8px;"></i>{{ $label }}: <strong>{{ $counts[$key] }}</strong></span>
            @endforeach
        </div>
    </div>

    {{-- Task Filters (matching other TaskFlow tables) --}}
    <div class="dash-card mb-3 p-3">
        <div class="d-flex flex-column flex-xl-row justify-content-between align-items-xl-center gap-3">
            <div class="nav nav-pills gap-1 flex-wrap" id="taskStatusFilter">
                <button type="button" class="btn btn-sm btn-primary rounded-pill px-3 fs-13" data-status-filter="">
                    All <span class="badge bg-white text-primary ms-1">{{ $total }}</span>
                </button>
                @foreach ($statusMeta as $key => [$label, $bg, $color])
                    <button type="button" class="btn btn-sm btn-light text-muted rounded-pill px-3 fs-13" data-status-filter="{{ $label }}">
                        {{ $label }}
                        <span class="badge bg-white text-dark ms-1">{{ $counts[$key] }}</span>
                    </button>
                @endforeach
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <div class="input-group input-group-sm" style="max-width: 220px;">
                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" id="taskSearchInput" class="form-control border-start-0" placeholder="Search task, assignee...">
                </div>

                <select id="taskPriorityFilter" class="form-select form-select-sm" style="max-width: 140px;">
                    <option value="">All Priorities</option>
                    @foreach ($priorityMeta as $key => [$pLabel])
                        <option value="{{ $pLabel }}">{{ $pLabel }}</option>
                    @endforeach
                </select>

                <select id="taskLeaderFilter" class="form-select form-select-sm" style="max-width: 170px;">
                    <option value="">All Team Leaders</option>
                    @foreach ($teamLeaders as $leader)
                        <option value="{{ $leader->name }}">{{ $leader->name }}</option>
                    @endforeach
                </select>

                <button type="button" id="taskClearFilters" class="btn btn-sm btn-outline-secondary d-none" title="Clear Filters">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
        </div>
    </div>

    {{-- Tasks DataTable --}}
    <x-card title="Tasks ({{ $total }})" icon="bi-list-task" noBodyPadding="true" class="mb-4">
        <div class="table-responsive">
            <table id="projectTasksTable" class="dash-table align-middle mb-0 w-100">
                <thead>
                    <tr>
                        <th style="width: 26%;">Task</th>
                        <th>Team Leader</th>
                        <th>Employee</th>
                        <th>Priority</th>
                        <th>Due</th>
                        <th>Status</th>
                        <th class="text-end">Hours</th>
                        <th class="text-end no-sort">Details</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($tasks as $task)
                        @php
                            [$sLabel, $sBg, $sColor] = $statusMeta[$task->status] ?? $statusMeta['todo'];
                            [$pLabel, $pBg, $pColor] = $priorityMeta[$task->priority] ?? $priorityMeta['medium'];
                            $late = $task->due_date && $task->due_date->isPast() && $task->status !== 'done';
                            $employeeDisplay = $task->employees->isNotEmpty()
                                ? $task->employee_names
                                : ($task->employee?->name ?? 'Not assigned');
                        @endphp
                        <tr>
                            <td>
                                <a href="{{ route('admin.tasks.show', $task) }}" class="fw-semibold text-navy text-decoration-none">{{ $task->title }}</a>
                                @if ($task->description)
                                    <small class="text-muted d-block text-truncate fs-12" style="max-width: 260px;">{{ $task->description }}</small>
                                @endif
                            </td>
                            <td class="fs-13 text-secondary">{{ $task->assignee?->name ?? '—' }}</td>
                            <td class="fs-13 text-secondary">{{ $employeeDisplay }}</td>
                            <td data-search="{{ $pLabel }}">
                                <span class="badge rounded-pill px-2 py-1"
                                      style="background: {{ $pBg }}; color: {{ $pColor }}; font-weight: 600; font-size: 12px; border: 1px solid rgba(0,0,0,0.06);">
                                    {{ $pLabel }}
                                </span>
                            </td>
                            <td data-order="{{ $task->due_date?->format('Y-m-d') ?? '9999-12-31' }}" class="fs-12 {{ $late ? 'text-danger fw-semibold' : 'text-muted' }}">
                                {{ $task->due_date?->format('M d, Y') ?? '—' }}
                                @if ($late)
                                    <i class="bi bi-exclamation-circle-fill ms-1" title="Overdue"></i>
                                @endif
                            </td>
                            <td data-search="{{ $sLabel }}">
                                <span class="badge rounded-pill px-2 py-1" style="background: {{ $sBg }}; color: {{ $sColor }}; font-weight: 600; font-size: 12px; border: 1px solid rgba(0,0,0,0.06);">
                                    {{ $sLabel }}
                                </span>
                                @if ($task->status === 'in_review' && $task->review_stage)
                                    <small class="d-block text-muted fs-11">{{ $stageText[$task->review_stage] ?? '' }}</small>
                                @endif
                            </td>
                            <td data-order="{{ (float) $task->logged_hours }}" class="text-end fs-13 fw-semibold">
                                {{ (float) $task->logged_hours }} / {{ (float) $task->approved_hours }} h
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.tasks.show', $task) }}" class="btn btn-sm btn-outline-secondary px-2 py-1 fs-12 rounded-2">
                                    <i class="bi bi-eye me-1"></i>View
                                </a>
                                <a href="{{ route('admin.tasks.edit', $task) }}" class="btn btn-sm btn-outline-secondary px-2 py-1 fs-12 rounded-2" title="Edit">
                                    <i class="bi bi-pencil-square"></i>
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-card>

    <div class="row g-4">
        {{-- Hours per person --}}
        <div class="col-lg-6">
            <x-card title="Hours by Person" icon="bi-people-fill" noBodyPadding="true">
                <div class="table-responsive">
                    <table class="dash-table align-middle mb-0">
                        <thead>
                            <tr><th>Person</th><th>Updates</th><th>Last update</th><th class="text-end">Hours</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($people as $row)
                                <tr>
                                    <td class="fs-13">
                                        <span class="fw-semibold text-navy">{{ $row->user?->name ?? '—' }}</span>
                                        <small class="text-muted text-capitalize d-block fs-12">{{ str_replace('_', ' ', $row->user?->role ?? '') }}</small>
                                    </td>
                                    <td class="fs-13">{{ $row->entries }}</td>
                                    <td class="fs-12 text-muted">{{ \Illuminate\Support\Carbon::parse($row->last_date)->format('M d, Y') }}</td>
                                    <td class="text-end fs-13 fw-semibold">{{ (float) $row->hours }} h</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted fs-13 py-4">No hours logged yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>
        </div>

        {{-- Recent updates --}}
        <div class="col-lg-6">
            <x-card title="Recent Updates" icon="bi-clock-history">
                @forelse ($recentLogs as $log)
                    <div class="d-flex gap-3 py-2 {{ ! $loop->last ? 'border-bottom' : '' }}">
                        <span class="badge bg-primary-subtle text-primary align-self-start px-2 py-2">{{ (float) $log->hours }} h</span>
                        <div>
                            <div class="fs-12 text-muted">{{ $log->log_date->format('M d, Y') }} &bull; {{ $log->user?->name }} &bull; {{ $log->task?->title }}</div>
                            <div class="fs-13 text-navy" style="white-space: pre-line;">{{ $log->note }}</div>
                            @if ($log->page_url)
                                <a href="{{ $log->page_url }}" target="_blank" rel="noopener noreferrer" class="fs-12 text-decoration-none">
                                    <i class="bi bi-link-45deg"></i> {{ \Illuminate\Support\Str::limit($log->page_url, 50) }}
                                </a>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="text-muted fs-13 mb-0">No updates yet.</p>
                @endforelse
            </x-card>
        </div>
    </div>

    <x-slot name="scripts">
        <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
        <script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
        <script>
            $(function () {
                const table = $('#projectTasksTable').DataTable({
                    pageLength: 10,
                    lengthMenu: [[10, 25, 50, -1], [10, 25, 50, 'All']],
                    order: [],
                    columnDefs: [
                        { orderable: false, targets: 'no-sort' }
                    ],
                    dom: 'rt<"dt-footer-bar d-flex flex-column flex-md-row justify-content-between align-items-center gap-2"lip>',
                    language: {
                        emptyTable: 'No tasks in this project yet.',
                        zeroRecords: 'No matching tasks found for the selected filters.',
                        info: 'Showing _START_ to _END_ of _TOTAL_ tasks',
                        infoEmpty: 'Showing 0 tasks',
                        infoFiltered: '(filtered from _MAX_ total)',
                        lengthMenu: 'Show _MENU_ tasks'
                    }
                });

                let selectedStatus = '';

                function toggleClearBtn() {
                    const hasFilter = Boolean(
                        selectedStatus ||
                        $('#taskSearchInput').val().trim() ||
                        $('#taskPriorityFilter').val() ||
                        $('#taskLeaderFilter').val()
                    );
                    $('#taskClearFilters').toggleClass('d-none', !hasFilter);
                }

                // Exact match helper for dropdown / pill column filters
                function escapeRegex(value) {
                    return value.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
                }

                $('#taskStatusFilter').on('click', '[data-status-filter]', function () {
                    const $btn = $(this);
                    selectedStatus = $btn.data('status-filter') || '';

                    $('#taskStatusFilter [data-status-filter]').each(function () {
                        const isActive = this === $btn[0];
                        $(this)
                            .toggleClass('btn-primary', isActive)
                            .toggleClass('btn-light text-muted', !isActive);
                        $(this).find('.badge')
                            .toggleClass('text-primary', isActive)
                            .toggleClass('text-dark', !isActive);
                    });

                    table.column(5).search(
                        selectedStatus ? '^' + escapeRegex(selectedStatus) + '$' : '',
                        true,
                        false
                    ).draw();

                    toggleClearBtn();
                });

                $('#taskSearchInput').on('input', function () {
                    table.search(this.value).draw();
                    toggleClearBtn();
                });

                $('#taskPriorityFilter').on('change', function () {
                    const val = this.value;
                    table.column(3).search(val ? '^' + escapeRegex(val) + '$' : '', true, false).draw();
                    toggleClearBtn();
                });

                $('#taskLeaderFilter').on('change', function () {
                    const val = this.value;
                    table.column(1).search(val ? '^' + escapeRegex(val) + '$' : '', true, false).draw();
                    toggleClearBtn();
                });

                $('#taskClearFilters').on('click', function () {
                    selectedStatus = '';
                    $('#taskSearchInput').val('');
                    $('#taskPriorityFilter').val('');
                    $('#taskLeaderFilter').val('');

                    $('#taskStatusFilter [data-status-filter]').each(function () {
                        const isAll = $(this).data('status-filter') === '';
                        $(this)
                            .toggleClass('btn-primary', isAll)
                            .toggleClass('btn-light text-muted', !isAll);
                        $(this).find('.badge')
                            .toggleClass('text-primary', isAll)
                            .toggleClass('text-dark', !isAll);
                    });

                    table.search('').columns().search('').draw();
                    toggleClearBtn();
                });
            });
        </script>
    </x-slot>

</x-layouts.dashboard>
