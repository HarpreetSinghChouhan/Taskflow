@php
    $editing = (bool) $task;
    $selected = old('employee_ids', $editing ? $task->employees->pluck('id')->all() : []);
@endphp
<x-layouts.dashboard :title="$editing ? 'Edit Task' : 'New Task'">

    <div class="mb-4">
        <a href="{{ $editing ? route('admin.tasks.show', $task) : route('admin.projects.show', $project) }}" class="text-decoration-none text-muted fs-13 d-inline-flex align-items-center gap-1 mb-2">
            <i class="bi bi-arrow-left"></i> Back
        </a>
        <h3 class="fw-bold text-navy mb-1" style="font-size: 22px; letter-spacing: -0.4px;">{{ $editing ? 'Edit Task' : 'New Task' }}</h3>
        <p class="text-muted fs-13 mb-0">Project: {{ $project->name }} &bull; Project manager: {{ $project->manager?->name ?? '—' }}</p>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger border-0 shadow-sm rounded-3 mb-4">
            <ul class="mb-0 ps-3 fs-13">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="row"><div class="col-lg-12
    
    ">
        <x-card>
            <form id="adminTaskForm" method="POST" action="{{ $editing ? route('admin.tasks.update', $task) : route('admin.tasks.store', $project) }}" novalidate>
                @csrf
                @if ($editing) @method('PUT') @endif

                <div class="mb-3">
                    <label for="title" class="form-label fw-semibold text-navy fs-13">Task Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="title" name="title" value="{{ old('title', $task->title ?? '') }}">
                </div>
                <div class="mb-3">
                    <label for="description" class="form-label fw-semibold text-navy fs-13">Description</label>
                    <textarea class="form-control" id="description" name="description" rows="4">{{ old('description', $task->description ?? '') }}</textarea>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="assigned_to" class="form-label fw-semibold text-navy fs-13">Team Leader <span class="text-danger">*</span></label>
                        <select class="form-select" id="assigned_to" name="assigned_to">
                            <option value="">Select...</option>
                            @foreach ($leaders as $tl)
                                <option value="{{ $tl->id }}" @selected((string) old('assigned_to', $task->assigned_to ?? '') === (string) $tl->id)>{{ $tl->name }}</option>
                            @endforeach
                        </select>
                        @if ($leaders->isEmpty())
                            <small class="text-danger fs-12">This project's manager has no active team leader.</small>
                        @endif
                    </div>
                    <div class="col-md-6">
                        <label for="due_date" class="form-label fw-semibold text-navy fs-13">Due Date</label>
                        <input type="date" class="form-control" id="due_date" name="due_date" value="{{ old('due_date', $task?->due_date?->format('Y-m-d')) }}">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold text-navy fs-13">Employees <small class="text-muted fw-normal">(one or more, optional)</small></label>
                    <div class="border rounded-3 p-3">
                        <div id="empHint" class="text-muted fs-12">Select a team leader to see the team.</div>
                        @foreach ($employees as $emp)
                            <div class="form-check emp-option" data-tl="{{ $emp->reports_to }}">
                                <input class="form-check-input" type="checkbox" name="employee_ids[]" value="{{ $emp->id }}" id="emp{{ $emp->id }}" @checked(in_array($emp->id, $selected))>
                                <label class="form-check-label fs-13" for="emp{{ $emp->id }}">{{ $emp->name }}</label>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label for="priority" class="form-label fw-semibold text-navy fs-13">Priority <span class="text-danger">*</span></label>
                        <select class="form-select" id="priority" name="priority">
                            @foreach (['low' => 'Low', 'medium' => 'Medium', 'high' => 'High', 'urgent' => 'Urgent'] as $v => $l)
                                <option value="{{ $v }}" @selected(old('priority', $task->priority ?? 'medium') === $v)>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="status" class="form-label fw-semibold text-navy fs-13">Status <span class="text-danger">*</span></label>
                        <select class="form-select" id="status" name="status">
                            @foreach (['todo' => 'Pending', 'in_progress' => 'In Progress', 'in_review' => 'In Review', 'done' => 'Done'] as $v => $l)
                                <option value="{{ $v }}" @selected(old('status', $task->status ?? 'todo') === $v)>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary px-4 py-2 rounded-3" style="background: var(--dash-brand); border: none;">
                    <i class="bi bi-check2-circle me-1"></i> {{ $editing ? 'Update Task' : 'Create Task' }}
                </button>
            </form>
        </x-card>
    </div></div>

    <x-slot:scripts>
        <script>
            // Show only the employees of the chosen team leader
            function filterEmployees() {
                const tl = $('#assigned_to').val();
                $('.emp-option').each(function () {
                    const show = String($(this).data('tl')) === String(tl);
                    $(this).prop('hidden', !show);
                    if (!show) $(this).find('input').prop('checked', false);
                });
                $('#empHint').prop('hidden', !!tl);
            }
            $('#assigned_to').on('change', filterEmployees);
            $(filterEmployees);

            $(function () {
                TaskFlowForm.bind($('#adminTaskForm'), function () {
                    let firstInvalid = null;

                    const $title = $('#title');
                    const titleVal = $.trim($title.val());
                    TaskFlowForm.clearError($title);
                    if (!titleVal) {
                        TaskFlowForm.setError($title, 'Task name is required.');
                        firstInvalid = firstInvalid || $title;
                    } else if (titleVal.length > 150) {
                        TaskFlowForm.setError($title, 'Task name cannot exceed 150 characters.');
                        firstInvalid = firstInvalid || $title;
                    }

                    const $desc = $('#description');
                    TaskFlowForm.clearError($desc);
                    if (($desc.val() || '').length > 5000) {
                        TaskFlowForm.setError($desc, 'Description cannot exceed 5000 characters.');
                        firstInvalid = firstInvalid || $desc;
                    }

                    const $tl = $('#assigned_to');
                    TaskFlowForm.clearError($tl);
                    if (!$tl.val()) {
                        TaskFlowForm.setError($tl, 'Please assign a team leader.');
                        firstInvalid = firstInvalid || $tl;
                    }

                    const $priority = $('#priority');
                    TaskFlowForm.clearError($priority);
                    if (!$priority.val()) {
                        TaskFlowForm.setError($priority, 'Please select a priority.');
                        firstInvalid = firstInvalid || $priority;
                    }

                    const $status = $('#status');
                    TaskFlowForm.clearError($status);
                    if (!$status.val()) {
                        TaskFlowForm.setError($status, 'Please select a status.');
                        firstInvalid = firstInvalid || $status;
                    }

                    if (firstInvalid) {
                        firstInvalid.trigger('focus');
                        return false;
                    }
                    return true;
                });
            });
        </script>
    </x-slot:scripts>

</x-layouts.dashboard>