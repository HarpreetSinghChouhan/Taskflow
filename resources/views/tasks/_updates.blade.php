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
            <span class="badge bg-primary-subtle text-primary px-3 py-2 fs-12">
                <i class="bi bi-clock me-1"></i>{{ (float) $log->hours }} h
            </span>
        </div>

        <div class="fs-13 text-navy" style="white-space: pre-line;">{{ $log->note }}</div>

        @if ($log->page_url)
            <a href="{{ $log->page_url }}" target="_blank" rel="noopener noreferrer"
               class="d-inline-flex align-items-center gap-1 mt-2 fs-12 text-decoration-none text-break">
                <i class="bi bi-link-45deg fs-6"></i> {{ \Illuminate\Support\Str::limit($log->page_url, 70) }}
            </a>
        @endif
    </div>
@empty
    <p class="text-muted fs-13 mb-0">No updates yet.</p>
@endforelse