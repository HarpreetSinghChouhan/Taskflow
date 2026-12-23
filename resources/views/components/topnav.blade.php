@props(['title' => 'Dashboard', 'user' => null])

@php
    $user = $user ?? Auth::user();
    $role = $user->role ?? 'employee';
    $roleLabels = [
        'admin'           => 'Administrator',
        'project_manager' => 'Project Manager',
        'team_leader'     => 'Team Leader',
        'employee'        => 'Software Engineer',
    ];
    $roleTitle = $roleLabels[$role] ?? 'Team Member';
    $unreadNotifCount = \App\Models\AppNotification::where('user_id', $user->id)->unread()->count();
    $latestNotifications = \App\Models\AppNotification::where('user_id', $user->id)
        ->latest('id')
        ->limit(4)
        ->get();
@endphp

<header class="dash-topnav">
    <div class="topnav-left">
        <button type="button" class="sidebar-toggle-btn" id="sidebarToggleBtn" aria-label="Toggle Sidebar">
            <i class="bi bi-list"></i>
        </button>

        <div class="topnav-breadcrumbs d-none d-md-flex">
            <a href="{{ route('home') }}">TaskFlow</a>
            <i class="bi bi-chevron-right fs-11"></i>
            <span class="fw-medium text-navy">{{ $title }}</span>
        </div>
    </div>

    <div class="topnav-right">
        {{-- Today's Date / Live Clock --}}
        <div class="d-none d-sm-flex align-items-center gap-2 text-muted fs-13 border-end pe-3">
            <i class="bi bi-calendar3"></i>
            <span>{{ now()->format('D, M d, Y') }}</span>
            <span class="badge px-2 py-1 fs-12 ms-1 rounded-pill" style="background: #F1F5F9; color: #1E293B; border: 1px solid #CBD5E1; font-weight: 600;" id="liveClock">{{ now('Asia/Kolkata')->format('h:i A') }}</span>
        </div>

        {{-- Notifications Bell & Dropdown --}}
        <div class="dropdown">
            <button type="button"
                    class="topnav-icon-btn position-relative"
                    id="notifDropdownBtn"
                    data-bs-toggle="dropdown"
                    data-bs-auto-close="outside"
                    aria-expanded="false"
                    title="Notifications">
                <i class="bi bi-bell"></i>
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"
                      data-notif-badge
                      style="font-size: 10px; min-width: 18px; padding: 3px 5px; {{ $unreadNotifCount > 0 ? '' : 'display: none;' }}">{{ $unreadNotifCount > 99 ? '99+' : $unreadNotifCount }}</span>
            </button>

            <div class="dropdown-menu dropdown-menu-end shadow border-0 rounded-4 p-0 mt-2 overflow-hidden"
                 aria-labelledby="notifDropdownBtn"
                 style="width: 350px; max-width: calc(100vw - 24px);">
                <div class="d-flex align-items-center justify-content-between px-3 py-2 border-bottom bg-light">
                    <div class="d-flex align-items-center gap-2">
                        <span class="fw-semibold text-navy fs-13">Notifications</span>
                        <span class="badge rounded-pill bg-primary-subtle text-primary fs-11" data-notif-header-count>{{ $unreadNotifCount }} unread</span>
                    </div>
                    <button type="button"
                            class="btn btn-link btn-sm p-0 text-decoration-none fs-12 fw-medium"
                            data-notif-read-all
                            style="{{ $unreadNotifCount > 0 ? '' : 'display: none;' }}">
                        Mark all read
                    </button>
                </div>

                <div class="d-flex align-items-center gap-1 px-3 py-1 border-bottom bg-white" data-notif-filters>
                    <button type="button" class="btn btn-sm notif-filter-btn active" data-notif-filter="all">All</button>
                    <button type="button" class="btn btn-sm notif-filter-btn" data-notif-filter="unread">Unread</button>
                </div>

                <div data-notif-list>
                    @forelse ($latestNotifications as $n)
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
                        @endphp
                        <div class="d-flex align-items-start gap-2 px-3 py-2 border-bottom notif-item {{ $isUnread ? 'notif-unread' : '' }}"
                             data-notif-id="{{ $n->id }}"
                             data-read-state="{{ $isUnread ? 'unread' : 'read' }}"
                             data-read-url="{{ route('notifications.read', $n) }}"
                             data-unread-url="{{ route('notifications.unread', $n) }}">
                            <a href="{{ route('notifications.open', $n) }}"
                               class="d-flex align-items-start gap-2 flex-grow-1 overflow-hidden text-decoration-none">
                                <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 mt-1"
                                     style="width: 32px; height: 32px; background: #f1f5f9;">
                                    <i class="bi {{ $iconClass }} fs-14"></i>
                                </div>
                                <div class="flex-grow-1 overflow-hidden">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="fw-semibold text-navy fs-12 text-truncate notif-title">{{ $n->title }}</span>
                                        @if ($isUnread)
                                            <span class="rounded-circle bg-primary flex-shrink-0" data-notif-dot style="width: 7px; height: 7px;"></span>
                                        @endif
                                    </div>
                                    @if ($n->message)
                                        <div class="text-muted fs-12 text-truncate">{{ $n->message }}</div>
                                    @endif
                                    <small class="text-muted fs-11">{{ $n->created_at?->diffForHumans() }}</small>
                                </div>
                            </a>
                            <button type="button"
                                    class="btn btn-sm notif-toggle-btn flex-shrink-0 mt-1"
                                    data-notif-toggle
                                    title="{{ $isUnread ? 'Mark as read' : 'Mark as unread' }}"
                                    aria-label="{{ $isUnread ? 'Mark as read' : 'Mark as unread' }}">
                                <i class="bi {{ $isUnread ? 'bi-envelope-open' : 'bi-envelope' }}"></i>
                            </button>
                        </div>
                    @empty
                        <div class="text-center text-muted py-4 px-3 fs-13" data-notif-empty>
                            <i class="bi bi-bell-slash d-block mb-1 fs-4 opacity-50"></i>
                            No notifications yet.
                        </div>
                    @endforelse
                    <div class="text-center text-muted py-4 px-3 fs-13" data-notif-empty-unread style="display: none;">
                        <i class="bi bi-check2-circle d-block mb-1 fs-4 opacity-50 text-success"></i>
                        No unread notifications.
                    </div>
                </div>

                <div class="border-top bg-light text-center py-2 px-3">
                    <a href="{{ route('notifications.index') }}" class="text-decoration-none fw-semibold fs-12 text-primary d-inline-flex align-items-center gap-1">
                        Read all messages <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>

        <style>
            .notif-item { background: #fff; transition: background .15s ease; }
            .notif-item:hover { background: #f8fafc; }
            .notif-item.notif-unread { background: #eef2ff; }
            .notif-item.notif-unread:hover { background: #e0e7ff; }
            .notif-item:not(.notif-unread) .notif-title { font-weight: 500 !important; color: #475569 !important; }
            .notif-filter-btn { font-size: 11px; font-weight: 600; padding: 2px 10px; border-radius: 999px; color: #64748b; border: none; background: transparent; }
            .notif-filter-btn:hover { color: #1e293b; background: #f1f5f9; }
            .notif-filter-btn.active { color: #4f46e5; background: #eef2ff; }
            .notif-toggle-btn { padding: 2px 6px; border: none; background: transparent; color: #64748b; border-radius: 6px; line-height: 1.2; }
            .notif-toggle-btn:hover { background: rgba(79, 70, 229, 0.1); color: #4f46e5; }
        </style>

        {{-- User Profile Pill Dropdown --}}
        <div class="dropdown">
            <div class="topnav-user-dropdown" data-bs-toggle="dropdown" aria-expanded="false">
                <div class="user-avatar-sm" style="background: var(--dash-brand);">
                    {{ strtoupper(substr($user->name ?? 'U', 0, 1)) }}
                </div>
                <div class="d-none d-md-flex flex-column lh-1 text-start">
                    <span class="fs-13 fw-semibold text-navy">{{ $user->name }}</span>
                    <small class="text-muted fs-11">{{ $roleTitle }}</small>
                </div>
                <i class="bi bi-chevron-down fs-11 text-muted ms-1"></i>
            </div>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3 p-2 mt-2" style="min-width: 200px;">
                <li class="px-3 py-2 border-bottom mb-1">
                    <div class="fw-semibold text-navy fs-13">{{ $user->name }}</div>
                    <small class="text-muted fs-11">{{ $user->email }}</small>
                </li>
                <li>
                    <a class="dropdown-item rounded-2 fs-13 py-2" href="{{ route('profile.edit') }}">
                        <i class="bi bi-person-circle me-2 text-muted"></i> My Profile
                    </a>
                </li>
                <li>
                    <a class="dropdown-item rounded-2 fs-13 py-2" href="{{ route('home') }}">
                        <i class="bi bi-house me-2 text-muted"></i> Return to Home
                    </a>
                </li>
                <li><hr class="dropdown-divider my-1"></li>
                <li>
                    <form method="POST" action="{{ route('logout') }}" class="m-0">
                        @csrf
                        <button type="submit" class="dropdown-item rounded-2 fs-13 py-2 text-danger">
                            <i class="bi bi-box-arrow-right me-2"></i> Log Out
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
    <script>
    function updateLiveClock() {
        const clock = document.getElementById('liveClock');

        if (!clock) return;

        const currentTime = new Date().toLocaleTimeString('en-IN', {
            timeZone: 'Asia/Kolkata',
            hour: '2-digit',
            minute: '2-digit',
            hour12: true
        });

        clock.textContent = currentTime;
    }

    updateLiveClock();
    setInterval(updateLiveClock, 60000);
</script>
</header>
