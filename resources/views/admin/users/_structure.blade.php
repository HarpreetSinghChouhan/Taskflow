@php
    $nameLink = fn ($u) => '<a href="' . route('admin.users.edit', $u) . '" class="js-member-link fw-semibold text-navy text-decoration-none">' . e($u->name) . '</a>';
    $plural = fn ($n, $w) => $n . ' ' . \Illuminate\Support\Str::plural($w, $n);
@endphp

@if ($user->role === 'employee')
    <div class="mt-3 pt-3 border-top fs-13">
        <div class="fw-bold text-navy mb-2">Reporting Structure</div>
        <div class="d-flex justify-content-between py-1">
            <span class="text-muted">Team Leader</span>
            <span>{!! $user->manager ? $nameLink($user->manager) : '—' !!}</span>
        </div>
        <div class="d-flex justify-content-between py-1">
            <span class="text-muted">Project Manager</span>
            <span>{!! $user->manager?->manager ? $nameLink($user->manager->manager) : '—' !!}</span>
        </div>
    </div>

@elseif ($user->role === 'team_leader')
    <div class="mt-3 pt-3 border-top fs-13">
        <div class="fw-bold text-navy mb-2">Reporting Structure</div>
        <div class="d-flex justify-content-between py-1 mb-2">
            <span class="text-muted">Project Manager</span>
            <span>{!! $user->manager ? $nameLink($user->manager) : '—' !!}</span>
        </div>

        <div class="fw-semibold text-navy mb-1">Employees ({{ $user->reports->count() }})</div>
        @forelse ($user->reports as $emp)
            <div class="d-flex justify-content-between align-items-center py-1">
                <span>
                    {!! $nameLink($emp) !!}
                    <small class="text-muted d-block fs-12">{{ $emp->designation ?? 'Employee' }}</small>
                </span>
                @if ($emp->status !== 'active')
                    <span class="badge bg-danger-subtle text-danger fs-11">Inactive</span>
                @endif
            </div>
        @empty
            <p class="text-muted fs-12 mb-0">No employee reports to this team leader yet.</p>
        @endforelse
    </div>

@elseif ($user->role === 'project_manager')
    @php $employeeTotal = $user->reports->sum(fn ($tl) => $tl->reports->count()); @endphp
    <div class="mt-3 pt-3 border-top fs-13">
        <div class="fw-bold text-navy mb-2">
            Team Leaders ({{ $user->reports->count() }}) &bull; {{ $plural($employeeTotal, 'employee') }}
        </div>

        @forelse ($user->reports as $tl)
            <div class="{{ ! $loop->last ? 'mb-3' : '' }}">
                <div class="d-flex justify-content-between align-items-center">
                    <span>
                        {!! $nameLink($tl) !!}
                        <small class="text-muted d-block fs-12">
                            {{ $tl->designation ?? 'Team Leader' }} &bull; {{ $plural($tl->reports->count(), 'employee') }}
                        </small>
                    </span>
                    @if ($tl->status !== 'active')
                        <span class="badge bg-danger-subtle text-danger fs-11">Inactive</span>
                    @endif
                </div>
                @foreach ($tl->reports as $emp)
                    <a href="{{ route('admin.users.edit', $emp) }}" class="js-member-link d-block ms-3 mt-1 fs-12 text-secondary text-decoration-none">
                        <i class="bi bi-arrow-return-right me-1"></i>{{ $emp->name }}
                    </a>
                @endforeach
            </div>
        @empty
            <p class="text-muted fs-12 mb-0">No team leader reports to this project manager yet.</p>
        @endforelse
    </div>
@endif