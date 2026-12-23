@php
    $statusMeta = [
        'todo'        => ['Pending',     '#f1f5f9', '#475569'],
        'in_progress' => ['In Progress', '#eff6ff', '#2563eb'],
        'in_review'   => ['In Review',   '#fffbeb', '#b45309'],
        'done'        => ['Done',        '#ecfdf5', '#047857'],
    ];
    [$sLabel, $sBg, $sColor] = $statusMeta[$task->status] ?? $statusMeta['todo'];
    $locked = in_array($task->status, ['done', 'in_review'], true);
    $fmt = fn ($h) => rtrim(rtrim(number_format((float) $h, 2), '0'), '.') ?: '0';
@endphp

<x-card title="Task Summary" icon="bi-info-circle-fill">
    <ul class="list-group list-group-flush fs-13">
        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
            <span class="text-muted">Status</span>
            @if ($locked)
                <span class="badge rounded-pill" style="background: {{ $sBg }}; color: {{ $sColor }};">{{ $sLabel }}</span>
            @else
                <form method="POST" action="{{ route('employee.tasks.status', $task) }}">
                    @csrf
                    @method('PATCH')
                    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                        @foreach (['todo', 'in_progress'] as $s)
                            <option value="{{ $s }}" {{ $task->status === $s ? 'selected' : '' }}>{{ $statusMeta[$s][0] }}</option>
                        @endforeach
                    </select>
                </form>
            @endif
        </li>
        <li class="list-group-item d-flex justify-content-between px-0">
            <span class="text-muted">Priority</span>
            <span class="fw-semibold text-capitalize">{{ $task->priority }}</span>
        </li>
        <li class="list-group-item d-flex justify-content-between px-0">
            <span class="text-muted">Due date</span>
            <span>{{ $task->due_date?->format('M d, Y') ?? '—' }}</span>
        </li>
        <li class="list-group-item d-flex justify-content-between px-0">
            <span class="text-muted">Team leader</span>
            <span>{{ $task->assignee?->name ?? '—' }}</span>
        </li>
        <li class="list-group-item d-flex justify-content-between px-0">
            <span class="text-muted">Approved hours</span>
            <span>{{ $fmt($approvedHours) }} h</span>
        </li>
        <li class="list-group-item d-flex justify-content-between px-0">
            <span class="text-muted">Logged hours</span>
            <span class="fw-semibold">{{ $fmt($totalHours) }} h</span>
        </li>
    </ul>

    @if ($task->description)
        <div class="mt-3 fs-13 text-secondary" style="white-space: pre-line;">{{ $task->description }}</div>
    @endif

    @if ($task->status === 'done')
        <div class="alert alert-success border-0 fs-12 mt-3 mb-0">This task is done and locked.</div>
    @elseif ($task->status === 'in_review')
        <div class="alert alert-warning border-0 fs-12 mt-3 mb-0">This task is under review.</div>
    @endif
</x-card>