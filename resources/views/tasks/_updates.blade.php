@php
    $canEditLogs = $canEditLogs ?? false;
    $task = $task ?? null;
@endphp

@forelse ($logs as $log)
    @php
        $initials = collect(explode(' ', $log->user?->name ?? '?'))->map(fn ($p) => strtoupper(substr($p, 0, 1)))->take(2)->join('');
    @endphp
    <div class="border rounded-3 p-3 {{ ! $loop->last ? 'mb-3' : '' }}">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <div class="d-flex align-items-center gap-2">
                <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold flex-shrink-0"
                     style="width: 34px; height: 34px; background: #ecfdf5; color: #047857; font-size: 12px;">{{ $initials }}</div>
                <div>
                    <div class="fw-semibold text-navy fs-13">{{ $log->user?->name ?? 'Unknown' }}</div>
                    <small class="text-muted fs-12"><i class="bi bi-calendar3 me-1"></i>{{ $log->log_date->format('M d, Y') }}</small>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-primary-subtle text-primary px-3 py-2 fs-12">
                    <i class="bi bi-clock me-1"></i>{{ (float) $log->hours }} h
                </span>
                @if ($canEditLogs && $task)
                    <button type="button" class="btn btn-sm btn-outline-secondary"
                            data-bs-toggle="collapse" data-bs-target="#edit-log-{{ $log->id }}"
                            aria-expanded="false" aria-controls="edit-log-{{ $log->id }}">
                        <i class="bi bi-pencil-square me-1"></i>Edit
                    </button>
                @endif
            </div>
        </div>

        <div class="fs-13 text-navy" style="white-space: pre-line;">{{ $log->note }}</div>

        @if ($log->page_url)
            <a href="{{ $log->page_url }}" target="_blank" rel="noopener noreferrer"
               class="d-inline-flex align-items-center gap-1 mt-2 fs-12 text-decoration-none text-break">
                <i class="bi bi-link-45deg fs-6"></i> {{ \Illuminate\Support\Str::limit($log->page_url, 70) }}
            </a>
        @endif

        @if ($canEditLogs && $task)
            <div class="collapse mt-3 pt-3 border-top" id="edit-log-{{ $log->id }}">
                <form method="POST" action="{{ route('tl.tasks.logs.update', [$task, $log]) }}"
                      class="tl-edit-log-form"
                      data-other-logged="{{ max(0, round($task->loggedHours() - (float) $log->hours, 2)) }}"
                      data-approved-hours="{{ round($task->approvedHours(), 2) }}"
                      novalidate>
                    @csrf
                    @method('PATCH')
                    <div class="row g-2 mb-2">
                        <div class="col-md-6">
                            <label class="form-label fs-12 text-muted mb-1">Date</label>
                            <input type="date" name="log_date" class="form-control form-control-sm"
                                   value="{{ $log->log_date->toDateString() }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fs-12 text-muted mb-1">Hours Spent</label>
                            <input type="number" name="hours" step="0.25"
                                   class="form-control form-control-sm" value="{{ (float) $log->hours }}">
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fs-12 text-muted mb-1">Work Details</label>
                        <textarea name="note" rows="2" class="form-control form-control-sm">{{ $log->note }}</textarea>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fs-12 text-muted mb-1">Page URL</label>
                        <input type="url" name="page_url" class="form-control form-control-sm"
                               value="{{ $log->page_url }}" placeholder="https://example.com/page">
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-sm btn-primary">Save Details</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary"
                                data-bs-toggle="collapse" data-bs-target="#edit-log-{{ $log->id }}">Cancel</button>
                    </div>
                </form>
            </div>
        @endif
    </div>
@empty
    <p class="text-muted fs-13 mb-0">No updates yet.</p>
@endforelse