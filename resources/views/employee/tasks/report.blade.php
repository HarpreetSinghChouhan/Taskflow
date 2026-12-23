<x-layouts.dashboard title="Task Report">

    @php
        $hoursText = fn ($h) => rtrim(rtrim(number_format((float) $h, 2), '0'), '.') ?: '0';
        $locked = in_array($task->status, ['done', 'in_review'], true);
        $canLog = ! $locked && $remainingHours > 0;
    @endphp

    @include('employee.tasks._header', ['active' => 'report'])

    <div class="row g-4">
        <div class="col-lg-8">

            {{-- Add progress update --}}
            <div data-live="report-form">
                <x-card title="Add Progress Update" icon="bi-pencil-square" class="mb-4">
                    <div class="d-flex flex-wrap gap-4 mb-3 fs-13">
                        <div><span class="text-muted">Approved:</span> <strong>{{ $approvedHours }} h</strong></div>
                        <div><span class="text-muted">Logged:</span> <strong>{{ (float) $totalHours }} h</strong></div>
                        <div><span class="text-muted">Remaining:</span> <strong id="reportRemainingHours">{{ $remainingHours }}</strong> <strong>h</strong></div>
                    </div>

                    @if ($locked)
                        <p class="text-muted fs-13 mb-0">
                            This task is {{ $task->status === 'done' ? 'done' : 'under review' }}, so no more updates can be added.
                        </p>
                    @elseif (! $canLog)
                        <p class="text-warning fs-13 mb-0">
                            No approved hours are left. Your project manager needs to request more hours.
                        </p>
                    @else
                        <form id="dailyLogForm" method="POST" action="{{ route('employee.tasks.logs.store', $task) }}" novalidate>
                            @csrf
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label for="log_date" class="form-label fw-semibold text-navy fs-13">Date <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control @error('log_date') is-invalid @enderror" id="log_date" name="log_date"
                                           value="{{ old('log_date', now()->toDateString()) }}" max="{{ now()->toDateString() }}">
                                    @error('log_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="hours" class="form-label fw-semibold text-navy fs-13">Hours spent <span class="text-danger">*</span></label>
                                    <input type="number" step="0.25" min="0" max="24" class="form-control @error('hours') is-invalid @enderror" id="hours" name="hours"
                                           placeholder="e.g. 2.5" value="{{ old('hours') }}">
                                    @error('hours') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="note" class="form-label fw-semibold text-navy fs-13">What did you work on? <span class="text-danger">*</span></label>
                                <textarea class="form-control @error('note') is-invalid @enderror" id="note" name="note" rows="3">{{ old('note') }}</textarea>
                                @error('note') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-3">
                                <label for="page_url" class="form-label fw-semibold text-navy fs-13">
                                    Page URL <small class="text-muted fw-normal">(the page you worked on)</small>
                                </label>
                                <input type="url" class="form-control @error('page_url') is-invalid @enderror" id="page_url" name="page_url"
                                    placeholder="https://example.com/page" value="{{ old('page_url') }}">
                                    @error('page_url') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <button type="submit" class="btn btn-primary px-4 py-2 rounded-3" style="background: var(--dash-brand); border: none;">
                                <i class="bi bi-plus-lg me-1"></i> Add Update
                            </button>
                        </form>
                    @endif
                </x-card>
            </div>

            {{-- Submit for review --}}
            @if (! $locked)
                <x-card title="Submit for Review" icon="bi-send-check" class="mb-4">
                    <p class="text-muted fs-12">
                        Send the task when your hours are complete, or when you finished early. Your team leader checks it first, then your project manager.
                    </p>
                    <form id="submitReviewForm" method="POST" action="{{ route('employee.tasks.review', $task) }}" novalidate>
                        @csrf
                        <div class="mb-3">
                            <label for="summary" class="form-label fw-semibold text-navy fs-13">What did you complete? <span class="text-danger">*</span></label>
                            <textarea class="form-control @error('summary') is-invalid @enderror" id="summary" name="summary" rows="3">{{ old('summary') }}</textarea>
                            @error('summary') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-3">
                            <label for="next_tasks" class="form-label fw-semibold text-navy fs-13">What is left, and what are your next tasks? <span class="text-danger">*</span></label>
                            <textarea class="form-control @error('next_tasks') is-invalid @enderror" id="next_tasks" name="next_tasks" rows="3">{{ old('next_tasks') }}</textarea>
                            @error('next_tasks') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <button type="submit" class="btn btn-success px-4"
                                data-confirm="Submit this task for review?" data-confirm-button="Yes, submit">
                            <i class="bi bi-send-check me-1"></i> Submit for Review
                        </button>
                    </form>
                </x-card>
            @endif

            {{-- Updates list --}}
            <div data-live="report-updates">
                <x-card title="Updates ({{ $task->logs->count() }})" icon="bi-clock-history" class="mb-4">
                    @forelse ($task->logs as $log)
                        <div class="d-flex gap-3 py-3 {{ ! $loop->last ? 'border-bottom' : '' }}">
                            <span class="badge bg-primary-subtle text-primary align-self-start px-2 py-2">{{ $hoursText($log->hours) }} h</span>
                            <div>
                                <div class="fs-12 text-muted">{{ $log->log_date->format('M d, Y') }} &bull; {{ $log->user?->name }}</div>
                                <div class="fs-13 text-navy" style="white-space: pre-line;">{{ $log->note }}</div>
                                @if ($log->page_url)
                                    <a href="{{ $log->page_url }}" target="_blank" rel="noopener noreferrer"
                                        class="fs-12 text-decoration-none d-inline-flex align-items-center gap-1 mt-1">
                                        <i class="bi bi-link-45deg"></i> {{ \Illuminate\Support\Str::limit($log->page_url, 60) }}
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

        <div class="col-lg-4">
            <div data-live="report-summary">
                @include('employee.tasks._summary')
            </div>
            @include('tasks._assignees')
        </div>
    </div>

    <x-slot:scripts>
        <script>
            $(function () {
                const todayStr = @json(now()->toDateString());

                function validateDailyLog() {
                    let firstInvalid = null;

                    const $date = $('#log_date');
                    const dateVal = $date.val();
                    TaskFlowForm.clearError($date);
                    if (!dateVal) {
                        TaskFlowForm.setError($date, 'Date is required.');
                        firstInvalid = firstInvalid || $date;
                    } else if (dateVal > todayStr) {
                        TaskFlowForm.setError($date, 'Date cannot be in the future.');
                        firstInvalid = firstInvalid || $date;
                    }

                    const $hours = $('#hours');
                    const hoursRaw = $.trim($hours.val());
                    const hoursNum = parseFloat(hoursRaw);
                    const remaining = parseFloat($('#reportRemainingHours').text() || '0');
                    TaskFlowForm.clearError($hours);
                    if (hoursRaw === '' || Number.isNaN(hoursNum)) {
                        TaskFlowForm.setError($hours, 'Hours spent is required.');
                        firstInvalid = firstInvalid || $hours;
                    } else if (hoursNum < 0 || hoursNum > 24) {
                        TaskFlowForm.setError($hours, 'Hours must be between 0 and 24.');
                        firstInvalid = firstInvalid || $hours;
                    } else if (hoursNum > remaining) {
                        TaskFlowForm.setError($hours, remaining > 0
                            ? `Only ${remaining} approved hours are left on this task.`
                            : 'No approved hours are left. Your project manager needs to request more hours.');
                        firstInvalid = firstInvalid || $hours;
                    }

                    const $note = $('#note');
                    const noteVal = $.trim($note.val());
                    TaskFlowForm.clearError($note);
                    if (!noteVal) {
                        TaskFlowForm.setError($note, 'Please describe what you worked on.');
                        firstInvalid = firstInvalid || $note;
                    } else if (noteVal.length > 2000) {
                        TaskFlowForm.setError($note, 'Note cannot exceed 2000 characters.');
                        firstInvalid = firstInvalid || $note;
                    }

                    const $url = $('#page_url');
                    const urlVal = $.trim($url.val());
                    TaskFlowForm.clearError($url);
                    if (urlVal) {
                        if (urlVal.length > 500) {
                            TaskFlowForm.setError($url, 'Page URL cannot exceed 500 characters.');
                            firstInvalid = firstInvalid || $url;
                        } else if (!/^https?:\/\/.+/i.test(urlVal)) {
                            TaskFlowForm.setError($url, 'Please enter the full page link, starting with http:// or https://');
                            firstInvalid = firstInvalid || $url;
                        }
                    }

                    if (firstInvalid) {
                        firstInvalid.trigger('focus');
                        return false;
                    }
                    return true;
                }

                function bindDailyLogForm() {
                    const $logForm = $('#dailyLogForm');
                    if (!$logForm.length) return;

                    TaskFlowForm.bind($logForm, validateDailyLog, {
                        onSuccess: async function (res) {
                            Toast.fire({ icon: 'success', title: (res && res.message) || 'Update added.' });
                            if (typeof refreshRegions === 'function') {
                                await refreshRegions(['report-form', 'report-updates', 'report-summary']);
                                bindDailyLogForm();
                            }
                        }
                    });
                }

                bindDailyLogForm();

                const $reviewForm = $('#submitReviewForm');
                if ($reviewForm.length) {
                    function validateReview() {
                        let firstInvalid = null;

                        const $summary = $('#summary');
                        const summaryVal = $.trim($summary.val());
                        TaskFlowForm.clearError($summary);
                        if (!summaryVal) {
                            TaskFlowForm.setError($summary, 'Please write what you completed.');
                            firstInvalid = firstInvalid || $summary;
                        } else if (summaryVal.length > 3000) {
                            TaskFlowForm.setError($summary, 'Summary cannot exceed 3000 characters.');
                            firstInvalid = firstInvalid || $summary;
                        }

                        const $next = $('#next_tasks');
                        const nextVal = $.trim($next.val());
                        TaskFlowForm.clearError($next);
                        if (!nextVal) {
                            TaskFlowForm.setError($next, 'Please write what is left or your next tasks.');
                            firstInvalid = firstInvalid || $next;
                        } else if (nextVal.length > 3000) {
                            TaskFlowForm.setError($next, 'Next tasks cannot exceed 3000 characters.');
                            firstInvalid = firstInvalid || $next;
                        }

                        if (firstInvalid) {
                            firstInvalid.trigger('focus');
                            return false;
                        }
                        return true;
                    }

                    // Validate before global data-confirm dialog opens
                    $reviewForm[0].addEventListener('submit', function (e) {
                        if (!validateReview()) {
                            e.preventDefault();
                            e.stopImmediatePropagation();
                        }
                    }, true);

                    TaskFlowForm.bind($reviewForm, validateReview);
                }
            });
        </script>
    </x-slot:scripts>

</x-layouts.dashboard>
