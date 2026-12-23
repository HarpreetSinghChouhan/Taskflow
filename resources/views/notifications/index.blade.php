<x-layouts.dashboard title="Notifications">

    {{-- Header --}}
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center gap-3 mb-4">
        <div>
            <h3 class="fw-bold text-navy mb-1" style="font-size: 22px; letter-spacing: -0.4px;">
                Notifications
            </h3>
            <p class="text-muted fs-13 mb-0">
                View and manage all your messages and task updates
                @if ($counts['unread'] > 0)
                    &bull; <span class="text-primary fw-semibold">{{ $counts['unread'] }} unread</span>
                @endif
            </p>
        </div>

        @if ($counts['unread'] > 0)
            <form method="POST" action="{{ route('notifications.read-all') }}" class="m-0">
                @csrf
                <button type="submit" class="btn btn-sm text-white px-3 py-2 rounded-3 shadow-sm" style="background: var(--dash-brand); font-size: 13px;">
                    <i class="bi bi-check2-all me-1"></i> Mark All as Read
                </button>
            </form>
        @endif
    </div>

    {{-- Filters --}}
    <div class="dash-card mb-4 p-3">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
            <div class="nav nav-pills gap-1 flex-wrap">
                <a href="{{ route('notifications.index', array_merge(request()->except('status', 'page'), ['status' => 'all'])) }}"
                   class="btn btn-sm {{ $status === 'all' ? 'btn-primary' : 'btn-light text-muted' }} rounded-pill px-3 fs-13">
                    All <span class="badge bg-white {{ $status === 'all' ? 'text-primary' : 'text-dark' }} ms-1">{{ $counts['all'] }}</span>
                </a>
                <a href="{{ route('notifications.index', array_merge(request()->except('status', 'page'), ['status' => 'unread'])) }}"
                   class="btn btn-sm {{ $status === 'unread' ? 'btn-primary' : 'btn-light text-muted' }} rounded-pill px-3 fs-13">
                    Unread <span class="badge bg-white {{ $status === 'unread' ? 'text-primary' : 'text-dark' }} ms-1">{{ $counts['unread'] }}</span>
                </a>
                <a href="{{ route('notifications.index', array_merge(request()->except('status', 'page'), ['status' => 'read'])) }}"
                   class="btn btn-sm {{ $status === 'read' ? 'btn-primary' : 'btn-light text-muted' }} rounded-pill px-3 fs-13">
                    Read <span class="badge bg-white {{ $status === 'read' ? 'text-primary' : 'text-dark' }} ms-1">{{ $counts['read'] }}</span>
                </a>
            </div>

            <form method="GET" action="{{ route('notifications.index') }}" class="d-flex flex-wrap align-items-center gap-2">
                @if ($status !== 'all')
                    <input type="hidden" name="status" value="{{ $status }}">
                @endif
                <div class="input-group input-group-sm" style="max-width: 220px;">
                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control border-start-0" placeholder="Search notifications..." value="{{ $search }}">
                </div>
                <select name="type" class="form-select form-select-sm" style="max-width: 150px;" onchange="this.form.submit()">
                    <option value="all" {{ $type === 'all' ? 'selected' : '' }}>All types</option>
                    <option value="message" {{ $type === 'message' ? 'selected' : '' }}>Messages</option>
                    <option value="task" {{ $type === 'task' ? 'selected' : '' }}>Task Updates</option>
                </select>
                <button type="submit" class="btn btn-sm btn-outline-primary">Filter</button>
                @if ($search !== '' || $status !== 'all' || $type !== 'all')
                    <a href="{{ route('notifications.index') }}" class="btn btn-sm btn-outline-secondary" title="Clear Filters">
                        <i class="bi bi-x-lg"></i>
                    </a>
                @endif
            </form>
        </div>
    </div>

    {{-- Notifications List --}}
    <x-card noBodyPadding="true">
        <div class="list-group list-group-flush">
            @forelse ($notifications as $n)
                @php
                    $isUnread = $n->isUnread();
                    $iconClass = match ($n->type) {
                        'message'       => 'bi-chat-dots-fill text-primary',
                        'task_created'  => 'bi-plus-circle-fill text-info',
                        'task_assigned' => 'bi-person-check-fill text-warning',
                        default         => $n->icon === 'success'
                            ? 'bi-check-circle-fill text-success'
                            : ($n->icon === 'warning'
                                ? 'bi-exclamation-circle-fill text-warning'
                                : 'bi-bell-fill text-primary'),
                    };
                    $typeLabel = match (true) {
                        $n->type === 'message' => 'Message',
                        str_starts_with((string) $n->type, 'task') => 'Task',
                        default => 'Update',
                    };
                @endphp
                <div class="list-group-item px-3 py-3 d-flex flex-column flex-sm-row align-items-start gap-3 {{ $isUnread ? 'bg-primary-subtle bg-opacity-25' : '' }}"
                     style="{{ $isUnread ? 'background: #eef2ff;' : '' }}">
                    <a href="{{ route('notifications.open', $n) }}" class="d-flex align-items-start gap-3 flex-grow-1 text-decoration-none overflow-hidden">
                        <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 mt-1"
                             style="width: 40px; height: 40px; background: {{ $isUnread ? '#ffffff' : '#f1f5f9' }};">
                            <i class="bi {{ $iconClass }} fs-5"></i>
                        </div>
                        <div class="flex-grow-1 overflow-hidden">
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                <span class="fs-14 {{ $isUnread ? 'fw-bold text-navy' : 'fw-medium text-secondary' }}">
                                    {{ $n->title }}
                                </span>
                                @if ($isUnread)
                                    <span class="badge rounded-pill bg-primary fs-11">Unread</span>
                                @endif
                                <span class="badge rounded-pill bg-light text-muted border fs-11">{{ $typeLabel }}</span>
                            </div>
                            @if ($n->message)
                                <div class="fs-13 text-muted mb-1" style="white-space: pre-line;">{{ $n->message }}</div>
                            @endif
                            <small class="text-muted fs-12">
                                <i class="bi bi-clock me-1"></i>{{ $n->created_at?->diffForHumans() }}
                                @if ($n->created_at)
                                    &bull; {{ $n->created_at->format('M d, Y h:i A') }}
                                @endif
                            </small>
                        </div>
                    </a>

                    <div class="d-flex align-items-center gap-2 flex-shrink-0 align-self-sm-center">
                        <a href="{{ route('notifications.open', $n) }}" class="btn btn-sm btn-outline-primary px-2 py-1 fs-12 rounded-2">
                            <i class="bi bi-box-arrow-up-right me-1"></i>Open
                        </a>
                        @if ($isUnread)
                            <form method="POST" action="{{ route('notifications.read', $n) }}" class="m-0">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-sm btn-outline-secondary px-2 py-1 fs-12 rounded-2" title="Mark as read">
                                    <i class="bi bi-envelope-open me-1"></i>Read
                                </button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('notifications.unread', $n) }}" class="m-0">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-sm btn-outline-secondary px-2 py-1 fs-12 rounded-2" title="Mark as unread">
                                    <i class="bi bi-envelope me-1"></i>Unread
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="text-center py-5">
                    <div class="py-4">
                        <i class="bi bi-bell-slash text-muted" style="font-size: 44px;"></i>
                        <h6 class="fw-bold text-navy mt-3 mb-1">No Notifications Found</h6>
                        <p class="text-muted fs-13 mb-0">
                            @if ($search !== '' || $status !== 'all' || $type !== 'all')
                                Try clearing your filters to see all notifications.
                            @else
                                You're all caught up! New messages and task updates will appear here.
                            @endif
                        </p>
                    </div>
                </div>
            @endforelse
        </div>

        @if ($notifications->hasPages())
            <div class="p-3 border-top d-flex justify-content-center">
                {{ $notifications->links() }}
            </div>
        @endif
    </x-card>

</x-layouts.dashboard>
