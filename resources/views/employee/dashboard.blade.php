<x-layouts.dashboard title="Developer Workspace">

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
        $stageText = ['tl' => 'With team leader', 'pm' => 'With project manager', 'employee' => 'Reply needed'];
        $eventText = [
            'tl_approved'     => 'approved your work',
            'tl_returned'     => 'returned the task',
            'pm_question'     => 'asked why it is not complete',
            'pm_completed'    => 'marked the task complete',
            'pm_returned'     => 'returned the task',
            'admin_confirmed' => 'confirmed the task',
        ];
        $roleLabel = ['admin' => 'Admin', 'project_manager' => 'PM', 'team_leader' => 'TL', 'employee' => 'Employee'];
        $openCount = $total - $done;
    @endphp

    {{-- Header --}}
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
        <div>
            <h3 class="fw-bold text-navy mb-1" style="font-size: 22px; letter-spacing: -0.4px;">
                My Developer Workspace
            </h3>
            <p class="text-muted fs-13 mb-0">
                Welcome back, <strong>{{ Auth::user()->name }}</strong> &bull; {{ Auth::user()->designation ?? 'Software Engineer' }}
                @if ($leader) &bull; Team leader: {{ $leader->name }} @endif
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-2 fs-12 d-flex align-items-center gap-2">
                <span class="role-badge-dot role-employee"></span> {{ $openCount }} open {{ \Illuminate\Support\Str::plural('task', $openCount) }}
            </span>
            <a href="{{ route('employee.tasks.index') }}" class="btn btn-sm btn-primary rounded-3 px-3 py-2 fs-13" style="background: var(--dash-brand); border: none;">
                <i class="bi bi-list-check me-1"></i> All My Tasks
            </a>
        </div>
    </div>
    {{-- Live KPI cards --}}
    <div class="row g-3 mb-4" data-live="kpis">
        <div class="col-sm-6 col-lg-3">
            <x-stat-card label="My Assigned Tasks" :value="$total" icon="bi-list-check" color="primary"
                :footer="$pending . ' not started • ' . $overdue . ' overdue'" />
        </div>
        <div class="col-sm-6 col-lg-3">
            <x-stat-card label="In Progress" :value="$inProgress" icon="bi-clock-history" color="indigo" valueClass="text-primary"
                :footer="$dueThisWeek . ' due in the next 7 days'" />
        </div>
        <div class="col-sm-6 col-lg-3">
            <x-stat-card label="Submitted for Review" :value="$inReview" icon="bi-send-check-fill" color="warning" valueClass="text-warning"
                :footer="$replyNeeded ? $replyNeeded . ' need your reply' : ($leader ? 'Checked by ' . $leader->name : 'Waiting for review')" />
        </div>
        <div class="col-sm-6 col-lg-3">
            <x-stat-card label="Completed Tasks" :value="$done" icon="bi-check-circle-fill" color="success" valueClass="text-success"
                :trend="$completionRate . '%'" footer="of my tasks are done" />
        </div>
    </div>

    {{-- My tasks --}}
    <div data-live="tasks">
        <x-card title="My Tasks" icon="bi-kanban" badge="{{ $total }} Assigned" class="mb-4" noBodyPadding="true">
            <div class="table-responsive">
                <table class="dash-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 30%;">Task</th>
                            <th>Project</th>
                            <th>Priority</th>
                            <th>Due Date</th>
                            <th>Hours</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($tasks as $task)
                            @php
                                [$pLabel, $pBg, $pColor] = $priorityMeta[$task->priority] ?? $priorityMeta['medium'];
                                [$sLabel, $sBg, $sColor] = $statusMeta[$task->status] ?? $statusMeta['todo'];
                                $late = $task->due_date && $task->due_date->isPast() && $task->status !== 'done';
                                $locked = in_array($task->status, ['in_review', 'done'], true);
                            @endphp
                            <tr>
                                <td>
                                    <a href="{{ route('employee.tasks.show', $task) }}" class="fw-semibold text-navy text-decoration-none">{{ $task->title }}</a>
                                    <small class="text-muted d-block">{{ \Illuminate\Support\Str::limit($task->description, 55) }}</small>
                                </td>
                                <td><span class="badge bg-light text-navy border">{{ $task->project?->name ?? '—' }}</span></td>
                                <td><span class="badge rounded-pill" style="background: {{ $pBg }}; color: {{ $pColor }};">{{ $pLabel }}</span></td>
                                <td>
                                    <span class="fs-12 {{ $late ? 'text-danger fw-semibold' : 'text-muted' }}">
                                        {{ $task->due_date?->format('M d, Y') ?? '—' }}
                                        @if ($late)<i class="bi bi-exclamation-circle-fill ms-1" title="Overdue"></i>@endif
                                    </span>
                                </td>
                                <td class="fs-13">
                                    {{ (float) $task->logged_hours }} / {{ $task->approvedHours() }} h
                                </td>
                                <td>
                                    <span class="badge rounded-pill" style="background: {{ $sBg }}; color: {{ $sColor }};">{{ $sLabel }}</span>
                                    @if ($task->status === 'in_review' && $task->review_stage)
                                        <small class="d-block text-muted fs-11">{{ $stageText[$task->review_stage] ?? '' }}</small>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        @if ($task->status === 'todo')
                                            <form method="POST" action="{{ route('employee.tasks.status', $task) }}" class="d-inline" data-ajax data-refresh="kpis,tasks,progress">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="in_progress">
                                                <button type="submit" class="btn btn-sm btn-outline-success rounded-2 px-2 py-1 fs-12">
                                                    <i class="bi bi-play-fill"></i> Start
                                                </button>
                                            </form>
                                        @endif
                                        @unless ($locked)
                                            <a href="{{ route('employee.tasks.report', $task) }}" class="btn btn-sm btn-outline-primary rounded-2 px-2 py-1 fs-12">
                                                <i class="bi bi-journal-text me-1"></i>Report
                                            </a>
                                        @endunless
                                        <a href="{{ route('employee.tasks.show', $task) }}"
                                           class="btn btn-sm {{ $task->review_stage === 'employee' ? 'btn-warning' : 'btn-outline-secondary' }} rounded-2 px-2 py-1 fs-12">
                                            <i class="bi bi-info-circle me-1"></i>{{ $task->review_stage === 'employee' ? 'Reply' : 'Details' }}
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted fs-13 py-4">Your team leader has not given you a task yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

        @if ($total > $tasks->count())
                <div class="px-3 py-2 border-top fs-12 text-end">
                    <a href="{{ route('employee.tasks.index') }}" class="text-decoration-none fw-semibold">View all {{ $total }} tasks &rarr;</a>
                </div>
            @endif
        </x-card>
    </div>

    <div class="row g-4">
        {{-- Progress --}}
        <div class="col-lg-6" data-live="progress">
            <x-card title="My Progress" icon="bi-flag-fill" badge="{{ $completionRate }}% Done" class="h-100 mb-0">
                <p class="text-muted fs-13 mb-3">
                    @if ($nextDue)
                        Next deadline:
                        <a href="{{ route('employee.tasks.show', $nextDue) }}" class="fw-semibold text-navy text-decoration-none">{{ $nextDue->title }}</a>
                        on
                        <span class="{{ $nextDue->due_date->isPast() ? 'text-danger fw-semibold' : 'fw-semibold' }}">{{ $nextDue->due_date->format('M d, Y') }}</span>
                        @if ($nextDue->due_date->isPast()) (overdue) @endif
                    @else
                        You have no open task with a due date.
                    @endif
                </p>

                <div class="progress mb-2" style="height: 8px;">
                    <div class="progress-bar bg-success" role="progressbar" style="width: {{ $completionRate }}%"></div>
                </div>
                <div class="d-flex justify-content-between text-muted fs-11 mb-4">
                    <span>{{ $pending }} Pending</span>
                    <span>{{ $inProgress }} In Progress</span>
                    <span>{{ $inReview }} In Review</span>
                    <span>{{ $done }} Done</span>
                </div>

                <div class="row text-center g-2">
                    <div class="col-4">
                        <div class="border rounded-3 py-2">
                            <div class="fs-12 text-muted">Today</div>
                            <div class="fw-bold text-navy">{{ $hoursToday }} h</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="border rounded-3 py-2">
                            <div class="fs-12 text-muted">This week</div>
                            <div class="fw-bold text-navy">{{ $hoursWeek }} h</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="border rounded-3 py-2">
                            <div class="fs-12 text-muted">Total</div>
                            <div class="fw-bold text-navy">{{ $hoursTotal }} h</div>
                        </div>
                    </div>
                </div>
            </x-card>
        </div>

        {{-- Feedback --}}
        <div class="col-lg-6">
            <x-card title="Recent Feedback &amp; Review Comments" icon="bi-chat-square-quote-fill" class="h-100 mb-0">
                <div class="d-flex flex-column gap-3 fs-13">
                    @forelse ($feedback as $event)
                        <div class="p-2 rounded-2 border bg-light">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <strong class="text-navy">
                                    {{ $event->user?->name ?? 'Someone' }}
                                    <span class="text-muted fw-normal">({{ $roleLabel[$event->user?->role] ?? '—' }})</span>
                                </strong>
                                <small class="text-muted fs-11">{{ $event->created_at->diffForHumans() }}</small>
                            </div>
                            <div class="text-muted fs-12">
                                {{ $eventText[$event->type] ?? '' }} on
                                <a href="{{ route('employee.tasks.show', $event->task) }}" class="text-decoration-none fw-semibold">{{ $event->task->title }}</a>
                            </div>
                            @if ($event->body)
                                <div class="text-muted fs-12 mt-1" style="white-space: pre-line;">"{{ \Illuminate\Support\Str::limit($event->body, 160) }}"</div>
                            @endif
                        </div>
                    @empty
                        <p class="text-muted fs-13 mb-0">No feedback yet. Comments from your team leader and project manager will appear here.</p>
                    @endforelse
                </div>
            </x-card>
        </div>
    </div>
 
</x-layouts.dashboard>