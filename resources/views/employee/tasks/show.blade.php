<x-layouts.dashboard title="Task Details">

    @include('employee.tasks._header', ['active' => 'details'])

    <div class="row g-4">
        <div class="col-lg-8">

            {{-- Project details --}}
            @php $project = $task->project; @endphp
            <x-card title="Project Details" icon="bi-folder2-open" class="mb-4">
                @if ($project)
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <div class="fw-bold text-navy">{{ $project->name }}</div>
                        <span class="badge bg-primary-subtle text-primary text-capitalize">{{ str_replace('_', ' ', $project->status) }}</span>
                    </div>
                    @if ($project->description)
                        <p class="text-muted fs-13" style="white-space: pre-line;">{{ $project->description }}</p>
                    @endif
                    <ul class="list-unstyled fs-13 mb-0">
                        <li class="d-flex justify-content-between py-1"><span class="text-muted">Project manager</span><span>{{ $project->manager?->name ?? '—' }}</span></li>
                        <li class="d-flex justify-content-between py-1"><span class="text-muted">Start date</span><span>{{ $project->start_date?->format('M d, Y') ?? '—' }}</span></li>
                        <li class="d-flex justify-content-between py-1"><span class="text-muted">Deadline</span><span>{{ $project->deadline?->format('M d, Y') ?? '—' }}</span></li>
                    </ul>
                @else
                    <p class="text-muted fs-13 mb-0">Project details are not available.</p>
                @endif
            </x-card>

            {{-- Reply to the project manager --}}
            @can('replyReason', $task)
                <x-card title="Reply to Project Manager" icon="bi-chat-left-text" class="mb-4">
                    <p class="text-muted fs-12">Your project manager asked why this task is not complete. Give a proper reason.</p>
                    <form method="POST" action="{{ route('employee.tasks.reason', $task) }}">
                        @csrf
                        <div class="mb-3">
                            <textarea class="form-control @error('body') is-invalid @enderror" name="body" rows="4" placeholder="Write the reason..." required>{{ old('body') }}</textarea>
                            @error('body') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <button type="submit" class="btn btn-primary px-4" style="background: var(--dash-brand); border: none;">
                            <i class="bi bi-send me-1"></i> Send Reason
                        </button>
                    </form>
                </x-card>
            @endcan

            {{-- Review timeline --}}
            @include('tasks._review-timeline', ['events' => $task->reviewEvents])
        </div>

        <div class="col-lg-4">
            @include('employee.tasks._summary')
            @include('tasks._assignees')
        </div>
    </div>

</x-layouts.dashboard>  