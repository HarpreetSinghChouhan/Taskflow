<div class="d-flex flex-column flex-lg-row justify-content-between align-items-start gap-3 mb-4">
    <div>
        <a href="{{ route('employee.tasks.index') }}" class="text-decoration-none text-muted fs-13 d-inline-flex align-items-center gap-1 mb-2">
            <i class="bi bi-arrow-left"></i> Back to My Tasks
        </a>
        <h3 class="fw-bold text-navy mb-1" style="font-size: 22px; letter-spacing: -0.4px;">{{ $task->title }}</h3>
        <p class="text-muted fs-13 mb-0">Project: {{ $task->project?->name ?? '—' }}</p>
    </div>

    <div class="d-flex gap-2">
        @if (auth()->user()->manager)
            <a href="{{ route('messages.show', ['user' => auth()->user()->manager, 'task' => $task->id]) }}" class="btn btn-sm btn-outline-primary">
                <i class="bi bi-chat-dots me-1"></i>Ask Team Leader
            </a>
        @endif
        <div class="btn-group btn-group-sm">
            <a href="{{ route('employee.tasks.report', $task) }}" class="btn {{ $active === 'report' ? 'btn-primary' : 'btn-outline-secondary' }}">
                <i class="bi bi-journal-text me-1"></i>Report
            </a>
            <a href="{{ route('employee.tasks.show', $task) }}" class="btn {{ $active === 'details' ? 'btn-primary' : 'btn-outline-secondary' }}">
                <i class="bi bi-info-circle me-1"></i>Details
            </a>
        </div>
    </div>
</div>
@if ($errors->any())
    <div class="alert alert-danger border-0 shadow-sm rounded-3 mb-4">
        <ul class="mb-0 ps-3 fs-13">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif