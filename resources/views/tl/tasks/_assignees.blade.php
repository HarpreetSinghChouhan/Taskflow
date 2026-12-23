@php
    $hoursBy = $task->logs->groupBy('user_id')->map(fn ($rows) => (float) $rows->sum('hours'));
    $submitter = $task->reviewEvents->where('type', 'submitted')->last()?->user_id;
@endphp
<x-card title="Team on this Task ({{ $task->employees->count() }})" icon="bi-people-fill" class="mt-4">
    @forelse ($task->employees as $emp)
        <div class="d-flex justify-content-between align-items-center py-2 {{ ! $loop->last ? 'border-bottom' : '' }}">
            <div>
                <div class="fw-semibold text-navy fs-13">{{ $emp->name }}</div>
                <small class="text-muted fs-12">{{ $emp->designation ?? 'Employee' }}</small>
            </div>
            <div class="text-end">
                <span class="badge bg-primary-subtle text-primary">{{ $hoursBy[$emp->id] ?? 0 }} h</span>
                @if ($submitter === $emp->id)
                    <small class="d-block text-success fs-11">Submitted for review</small>
                @endif
            </div>
        </div>
    @empty
        <p class="text-muted fs-13 mb-0">No employee is assigned yet.</p>
    @endforelse
</x-card>