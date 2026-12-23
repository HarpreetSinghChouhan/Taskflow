<x-layouts.dashboard title="Task Details">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold text-navy mb-1" style="font-size: 22px;">{{ $task->title }}</h3>
            <p class="text-muted fs-13 mb-0">Project details, employee assignment, and working details</p>
        </div>
        <a href="{{ route('tl.tasks.index') }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Back
        </a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger border-0 shadow-sm rounded-3 mb-4 fs-13">{{ $errors->first() }}</div>
    @endif

    <div class="row g-4">
        {{-- Project details --}}
        <div class="col-lg-8">
            <x-card title="Project Details" icon="bi-folder2-open" class="mb-4">
                <dl class="row mb-0 fs-13">
                    <dt class="col-sm-4 text-muted">Project</dt>
                    <dd class="col-sm-8">{{ $task->project?->name ?? '—' }}</dd>

                    <dt class="col-sm-4 text-muted">Project Manager</dt>
                    <dd class="col-sm-8">{{ $task->project?->manager?->name ?? '—' }}</dd>

                    <dt class="col-sm-4 text-muted">Project Status</dt>
                    <dd class="col-sm-8">{{ ucfirst(str_replace('_', ' ', $task->project?->status ?? '—')) }}</dd>

                    <dt class="col-sm-4 text-muted">Description</dt>
                    <dd class="col-sm-8">{{ $task->project?->description ?: '—' }}</dd>

                    <dt class="col-sm-4 text-muted">Task Priority</dt>
                    <dd class="col-sm-8">{{ ucfirst($task->priority) }}</dd>

                    <dt class="col-sm-4 text-muted">Task Due Date</dt>
                    <dd class="col-sm-8">{{ $task->due_date?->format('M d, Y') ?? '—' }}</dd>

                    <dt class="col-sm-4 text-muted">Task Description</dt>
                    <dd class="col-sm-8 mb-0">{{ $task->description ?: '—' }}</dd>
                </dl>
            </x-card>

            <div data-live="task-updates">
            <x-card title="Employees' Working Details ({{ $task->logs->count() }})" icon="bi-clock-history">
                <div class="d-flex flex-wrap gap-4 mb-3 fs-13">
                    <div><span class="text-muted">Approved:</span> <strong>{{ $task->approvedHours() }} h</strong></div>
                    <div><span class="text-muted">Logged:</span> <strong>{{ $task->loggedHours() }} h</strong></div>
                    <div><span class="text-muted">Remaining:</span> <strong>{{ $task->remainingHours() }} h</strong></div>
                </div>
                @include('tasks._updates', [
                    'logs' => $task->logs,
                    'task' => $task,
                    'canEditLogs' => auth()->user()->can('updateEmployeeLog', $task) && $task->status !== 'done',
                ])
            </x-card>
            </div>
        </div>

        {{-- Assign employee (AJAX) --}}
        <div class="col-lg-4">
            <x-card title="Assign Employee" icon="bi-person-plus">
                <!-- <div id="assignAlert" class="d-none fs-13 mb-3"></div>

                <label class="form-label fs-13 text-muted">Team member</label>
                <select id="employeeSelect" class="form-select form-select-sm mb-3" {{ $employees->isEmpty() ? 'disabled' : '' }}>
                    <option value="">Unassigned</option>
                    @foreach ($employees as $emp)
                        <option value="{{ $emp->id }}" {{ (int) $task->employee_id === $emp->id ? 'selected' : '' }}>
                            {{ $emp->name }}
                        </option>
                    @endforeach
                </select>

                <button type="button" id="assignBtn" class="btn btn-primary btn-sm w-100" {{ $employees->isEmpty() ? 'disabled' : '' }}>
                    Save Assignment
                </button>

                <p class="fs-13 text-muted mt-3 mb-0">
                    Current: <strong id="currentEmployee">{{ $task->employee?->name ?? 'Unassigned' }}</strong>
                </p> -->
                <form method="POST" action="{{ route('tl.tasks.assign', $task) }}" data-ajax data-refresh="tasks">
                    @csrf
                    @method('PATCH')
                    <div class="dropdown">
                        <button type="button" class="btn btn-sm btn-outline-secondary w-100 text-start text-truncate"
                        data-bs-toggle="dropdown" data-bs-auto-close="outside"
                        data-bs-popper-config='{"strategy":"fixed"}' {{ $employees->isEmpty() ? 'disabled' : '' }}>
                            <i class="bi bi-people me-1"></i>{{ $task->employee_names ?: 'Assign employees' }}
                        </button>
                        <div class="dropdown-menu p-2" style="min-width: 230px;">
                            @foreach ($employees as $emp)
                                <div class="form-check px-4 py-1">
                                    <input class="form-check-input" type="checkbox" name="employee_ids[]" value="{{ $emp->id }}"
                                        id="t{{ $task->id }}e{{ $emp->id }}" @checked($task->employees->contains('id', $emp->id))>
                                    <label class="form-check-label fs-13" for="t{{ $task->id }}e{{ $emp->id }}">{{ $emp->name }}</label>
                                </div>
                            @endforeach
                            <button type="submit" class="btn btn-sm btn-primary w-100 mt-2">Save</button>
                        </div>
                    </div>
                </form>
            </x-card>
        </div>
    </div>

        <x-slot:scripts>
    <script>
        $(function () {
            $('#assignBtn').on('click', function () {
                var $btn = $(this);
                var $alert = $('#assignAlert');

                $btn.prop('disabled', true).text('Saving...');
                $alert.addClass('d-none').removeClass('alert alert-success alert-danger');

                $.ajax({
                    url: "{{ route('tl.tasks.assign', $task) }}",
                    type: 'POST',
                    dataType: 'json',
                    data: {
                        _token: "{{ csrf_token() }}",
                        _method: 'PATCH',
                        employee_id: $('#employeeSelect').val()
                    }
                }).done(function (res) {
                    $('#currentEmployee').text(res.employee || 'Unassigned');
                    $alert.removeClass('d-none').addClass('alert alert-success').text(res.message);
                }).fail(function (xhr) {
                    var msg = 'Something went wrong.';
                    if (xhr.responseJSON && xhr.responseJSON.errors) {
                        msg = Object.values(xhr.responseJSON.errors)[0][0];
                    }
                    $alert.removeClass('d-none').addClass('alert alert-danger').text(msg);
                }).always(function () {
                    $btn.prop('disabled', false).text('Save Assignment');
                });
            });
        });
    </script>
@include('tasks._updates-scripts')
</x-slot:scripts>

</x-layouts.dashboard>