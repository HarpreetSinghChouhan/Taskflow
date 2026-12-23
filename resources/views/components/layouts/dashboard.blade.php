@props(['title' => 'Dashboard', 'user' => null])

@php
    $user = $user ?? Auth::user();
@endphp

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} &bull; Baseline IT TaskFlow</title>
    @vite(['resources/js/app.js'])
    {{-- Google Poppins Font --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    {{-- Bootstrap 5 CSS --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    {{-- Bootstrap Icons --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    {{-- Dashboard Dedicated Stylesheet --}}
    <!-- <link href="{{ asset('/public/assets/css/dashboard.css') }}?v={{ time() }}" rel="stylesheet"> -->
    <link href="{{ asset('/assets/css/dashboard.css') }}?v={{ time() }}" rel="stylesheet">


    {{ $styles ?? '' }}
</head>
<body class="dashboard-body">

    {{-- Mobile Sidebar Backdrop --}}
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <div class="dashboard-wrapper">

        {{-- ── Sidebar Component ── --}}
        <x-sidebar :user="$user" />

        {{-- ── Main Area ── --}}
        <div class="dash-main-area">

            {{-- ── Topnav Component ── --}}
            <x-topnav :title="$title" :user="$user" />

            {{-- ── Body Content ── --}}
            <main class="dash-content-body">
                {{-- Flash Notifications --}}
                <!-- @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm d-flex align-items-center gap-2 mb-4 rounded-3" role="alert">
                        <i class="bi bi-check-circle-fill text-success fs-5"></i>
                        <div class="fw-medium fs-14">{{ session('success') }}</div>
                        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @if (session('info'))
                    <div class="alert alert-info alert-dismissible fade show border-0 shadow-sm d-flex align-items-center gap-2 mb-4 rounded-3" role="alert">
                        <i class="bi bi-info-circle-fill text-info fs-5"></i>
                        <div class="fw-medium fs-14">{{ session('info') }}</div>
                        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @if (session('error'))
                    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm d-flex align-items-center gap-2 mb-4 rounded-3" role="alert">
                        <i class="bi bi-exclamation-triangle-fill text-danger fs-5"></i>
                        <div class="fw-medium fs-14">{{ session('error') }}</div>
                        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif -->

                {{ $slot }}
            </main>

        </div>
    </div>

    {{-- jQuery 3.7.1 --}}
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    {{-- Bootstrap 5 Bundle --}}
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    {{-- Chart.js (for analytics) --}}
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>

    {{-- Dashboard Dedicated Script --}}
    {{-- SweetAlert2 --}}
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>

<script>
    // Toast used for flash messages and AJAX results
    const Toast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 3500,
        timerProgressBar: true,
        didOpen: (toast) => {
            toast.addEventListener('mouseenter', Swal.stopTimer);
            toast.addEventListener('mouseleave', Swal.resumeTimer);
        },
    });

    @if (session('success'))
        Toast.fire({ icon: 'success', title: @json(session('success')) });
    @endif
    @if (session('info'))
        Toast.fire({ icon: 'info', title: @json(session('info')) });
    @endif
    @if (session('error'))
        Toast.fire({ icon: 'error', title: @json(session('error')), timer: 6000 });
    @endif

    // Confirm dialog for any form or submit button with data-confirm
    document.addEventListener('submit', function (e) {
        const form = e.target;
        const source = e.submitter && e.submitter.dataset.confirm ? e.submitter : form;
        const message = source.dataset.confirm;

        if (!message || form.dataset.confirmed) return;

        e.preventDefault();

        Swal.fire({
            title: source.dataset.confirmTitle || 'Are you sure?',
            text: message,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: source.dataset.confirmButton || 'Yes, continue',
            cancelButtonText: 'Cancel',
            confirmButtonColor: source.hasAttribute('data-confirm-danger') ? '#dc2626' : '#4f46e5',
            reverseButtons: true,
            focusCancel: true,
        }).then((result) => {
            if (!result.isConfirmed) return;
            form.dataset.confirmed = '1';
            form.requestSubmit(e.submitter || undefined);   // keeps the clicked button's value
            delete form.dataset.confirmed;
        });
    });
    // Replace the marked regions with fresh HTML from the server (no full reload)
async function refreshRegions(names) {
    const res = await fetch(location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
    const doc = new DOMParser().parseFromString(await res.text(), 'text/html');

    names.forEach((name) => {
        const fresh = doc.querySelector('[data-live="' + name + '"]');
        const current = document.querySelector('[data-live="' + name + '"]');
        if (fresh && current) current.replaceWith(document.importNode(fresh, true));
    });
}

// Remember a dropdown's value so it can be restored if the request fails
document.addEventListener('focusin', (e) => {
    if (e.target.matches('form[data-ajax] select')) e.target.dataset.prev = e.target.value;
});

// Forms with data-ajax are sent with fetch and update the page without a reload
document.addEventListener('submit', async (e) => {
    const form = e.target;
    if (!form.matches('[data-ajax]') || e.defaultPrevented) return;   // confirm dialog may have stopped it
    e.preventDefault();

    const button = e.submitter || form.querySelector('[type="submit"]');
    if (button) button.disabled = true;

    try {
        const res = await fetch(form.action, {
            method: 'POST',   // PATCH and PUT go through the hidden _method field
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: new FormData(form),
        });
        const data = await res.json().catch(() => ({}));

        if (!res.ok) {
            const message = data.errors ? Object.values(data.errors)[0][0] : (data.message || 'Something went wrong.');
            Toast.fire({ icon: 'error', title: message, timer: 6000 });
            form.querySelectorAll('select[data-prev]').forEach((s) => { s.value = s.dataset.prev; });
            return;
        }

        form.querySelectorAll('select').forEach((s) => { s.dataset.prev = s.value; });
        if (data.message) Toast.fire({ icon: 'success', title: data.message });

        const names = (form.dataset.refresh || '').split(',').filter(Boolean);
        if (names.length) await refreshRegions(names);
    } catch (err) {
        Toast.fire({ icon: 'error', title: 'Network error. Please try again.' });
        form.querySelectorAll('select[data-prev]').forEach((s) => { s.value = s.dataset.prev; });
    } finally {
        if (button) button.disabled = false;
    }
});

// Reusable jQuery inline validation + AJAX submit helper for forms
window.TaskFlowForm = (function ($) {
    function clearError($field) {
        if (!$field || !$field.length) return;
        $field.removeClass('is-invalid');
        const $group = $field.closest('.input-group');
        if ($group.length) {
            $group.next('.invalid-feedback').remove();
        } else {
            $field.siblings('.invalid-feedback').remove();
        }
    }

    function setError($field, message) {
        if (!$field || !$field.length) return;
        clearError($field);
        $field.addClass('is-invalid');
        const $group = $field.closest('.input-group');
        if ($group.length) {
            $group.after(`<div class="invalid-feedback d-block">${message}</div>`);
        } else {
            $field.after(`<div class="invalid-feedback d-block">${message}</div>`);
        }
    }

    function bind($form, validateFn, options) {
        options = options || {};
        if (!$form || !$form.length) return;

        $form.on('input change', 'input, textarea, select', function () {
            clearError($(this));
        });

        $form.on('submit', function (e) {
            if (e.isDefaultPrevented()) return;
            e.preventDefault();

            if (typeof validateFn === 'function' && validateFn($form) === false) {
                return;
            }

            const $submitBtn = $form.find('button[type="submit"]').first();
            const originalHtml = $submitBtn.html();
            $submitBtn
                .prop('disabled', true)
                .html('<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Saving...');

            $.ajax({
                url: $form.attr('action'),
                type: 'POST',
                data: new FormData($form[0]),
                processData: false,
                contentType: false,
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                success: function (res) {
                    if (res && res.redirect) {
                        window.location.href = res.redirect;
                        return;
                    }
                    $submitBtn.prop('disabled', false).html(originalHtml);
                    if (typeof options.onSuccess === 'function') {
                        options.onSuccess(res, $form);
                    } else if (res && res.message) {
                        Toast.fire({ icon: 'success', title: res.message });
                    }
                },
                error: function (xhr) {
                    $submitBtn.prop('disabled', false).html(originalHtml);

                    if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                        const errors = xhr.responseJSON.errors;
                        let $firstField = null;

                        Object.keys(errors).forEach(function (field) {
                            let $input = $form.find(`[name="${field}"]`);
                            if (!$input.length) {
                                $input = $form.find(`[name="${field}[]"]`).first();
                            }
                            if ($input.length) {
                                setError($input, errors[field][0]);
                                if (!$firstField) $firstField = $input;
                            }
                        });

                        if ($firstField) {
                            $firstField.trigger('focus');
                        } else {
                            const firstMsg = Object.values(errors)[0][0];
                            Toast.fire({ icon: 'error', title: firstMsg, timer: 5000 });
                        }
                        return;
                    }

                    const msg = (xhr.responseJSON && xhr.responseJSON.message)
                        ? xhr.responseJSON.message
                        : 'Something went wrong. Please try again.';
                    Toast.fire({ icon: 'error', title: msg, timer: 5000 });
                }
            });
        });
    }

    return { clearError, setError, bind };
})(jQuery);
    // Real-time notifications (messages & tasks) across all dashboard pages
    @auth
    (function () {
        const authUserId = @json((int) auth()->id());
        const messagesBaseUrl = @json(route('messages.index'));
        const notifIndexUrl = @json(route('notifications.index'));
        const notifReadAllUrl = @json(route('notifications.read-all'));
        const csrfToken = @json(csrf_token());
        let activeNotifFilter = 'all';

        function escapeHtml(value) {
            const div = document.createElement('div');
            div.textContent = value ?? '';
            return div.innerHTML.replace(/"/g, '&quot;');
        }

        function setNotifCount(count) {
            const safeCount = Math.max(0, parseInt(count, 10) || 0);

            document.querySelectorAll('[data-notif-badge]').forEach((badge) => {
                badge.textContent = safeCount > 99 ? '99+' : String(safeCount);
                badge.style.display = safeCount > 0 ? '' : 'none';
            });

            document.querySelectorAll('[data-notif-header-count]').forEach((el) => {
                el.textContent = `${safeCount} unread`;
            });

            document.querySelectorAll('[data-notif-read-all]').forEach((btn) => {
                btn.style.display = safeCount > 0 ? '' : 'none';
            });
        }

        function getCurrentNotifCount() {
            const header = document.querySelector('[data-notif-header-count]');
            if (!header) return 0;
            return parseInt(header.textContent, 10) || 0;
        }

        function notifIconClass(type, icon) {
            if (type === 'message') return 'bi-chat-dots-fill text-primary';
            if (type === 'task_created') return 'bi-plus-circle-fill text-info';
            if (type === 'task_assigned') return 'bi-person-check-fill text-warning';
            if (icon === 'success') return 'bi-check-circle-fill text-success';
            if (icon === 'warning') return 'bi-exclamation-circle-fill text-warning';
            return 'bi-bell-fill text-primary';
        }

        function setNotifItemReadState(el, isRead) {
            if (!el) return;
            el.dataset.readState = isRead ? 'read' : 'unread';
            el.classList.toggle('notif-unread', !isRead);

            const titleRow = el.querySelector('.notif-title')?.parentElement;
            let dot = el.querySelector('[data-notif-dot]');
            if (isRead && dot) {
                dot.remove();
            } else if (!isRead && !dot && titleRow) {
                titleRow.insertAdjacentHTML('beforeend', '<span class="rounded-circle bg-primary flex-shrink-0" data-notif-dot style="width: 7px; height: 7px;"></span>');
            }

            const toggleBtn = el.querySelector('[data-notif-toggle]');
            if (toggleBtn) {
                const label = isRead ? 'Mark as unread' : 'Mark as read';
                toggleBtn.title = label;
                toggleBtn.setAttribute('aria-label', label);
                const icon = toggleBtn.querySelector('i');
                if (icon) {
                    icon.className = isRead ? 'bi bi-envelope' : 'bi bi-envelope-open';
                }
            }
        }

        function applyNotifFilter() {
            const list = document.querySelector('[data-notif-list]');
            if (!list) return;

            const items = list.querySelectorAll('.notif-item');
            const emptyAll = list.querySelector('[data-notif-empty]');
            const emptyUnread = list.querySelector('[data-notif-empty-unread]');
            let visibleCount = 0;

            items.forEach((el) => {
                const isUnread = el.dataset.readState === 'unread';
                const show = activeNotifFilter === 'all' || isUnread;
                el.classList.toggle('d-none', !show);
                if (show) visibleCount++;
            });

            if (emptyAll) {
                emptyAll.style.display = (items.length === 0 && activeNotifFilter === 'all') ? '' : 'none';
            }
            if (emptyUnread) {
                emptyUnread.style.display = (activeNotifFilter === 'unread' && visibleCount === 0) ? '' : 'none';
            }
        }

        function renderNotificationItem(item) {
            const isUnread = !item.read;
            const href = item.url || '#';
            const readUrl = item.read_url || '';
            const unreadUrl = item.unread_url || '';
            const toggleLabel = isUnread ? 'Mark as read' : 'Mark as unread';
            const toggleIcon = isUnread ? 'bi-envelope-open' : 'bi-envelope';

            return `
                <div class="d-flex align-items-start gap-2 px-3 py-2 border-bottom notif-item ${isUnread ? 'notif-unread' : ''}"
                     data-notif-id="${escapeHtml(item.id ?? '')}"
                     data-read-state="${isUnread ? 'unread' : 'read'}"
                     data-read-url="${escapeHtml(readUrl)}"
                     data-unread-url="${escapeHtml(unreadUrl)}">
                    <a href="${escapeHtml(href)}"
                       class="d-flex align-items-start gap-2 flex-grow-1 overflow-hidden text-decoration-none">
                        <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 mt-1"
                             style="width: 32px; height: 32px; background: #f1f5f9;">
                            <i class="bi ${notifIconClass(item.type, item.icon)} fs-14"></i>
                        </div>
                        <div class="flex-grow-1 overflow-hidden">
                            <div class="d-flex align-items-center gap-2">
                                <span class="fw-semibold text-navy fs-12 text-truncate notif-title">${escapeHtml(item.title || 'Notification')}</span>
                                ${isUnread ? '<span class="rounded-circle bg-primary flex-shrink-0" data-notif-dot style="width: 7px; height: 7px;"></span>' : ''}
                            </div>
                            ${item.message ? `<div class="text-muted fs-12 text-truncate">${escapeHtml(item.message)}</div>` : ''}
                            <small class="text-muted fs-11">${escapeHtml(item.time_human || 'Just now')}</small>
                        </div>
                    </a>
                    ${(readUrl && unreadUrl) ? `
                        <button type="button"
                                class="btn btn-sm notif-toggle-btn flex-shrink-0 mt-1"
                                data-notif-toggle
                                title="${toggleLabel}"
                                aria-label="${toggleLabel}">
                            <i class="bi ${toggleIcon}"></i>
                        </button>
                    ` : ''}
                </div>
            `;
        }

        function prependNotification(item) {
            const list = document.querySelector('[data-notif-list]');
            if (!list) return;

            const empty = list.querySelector('[data-notif-empty]');
            if (empty) empty.remove();

            list.insertAdjacentHTML('afterbegin', renderNotificationItem({ ...item, read: false }));

            const items = list.querySelectorAll('.notif-item');
            if (items.length > 4) {
                for (let i = 4; i < items.length; i++) {
                    items[i].remove();
                }
            }

            setNotifCount(getCurrentNotifCount() + 1);
            applyNotifFilter();
        }

        function refreshNotifications() {
            const list = document.querySelector('[data-notif-list]');
            if (!list) return;

            fetch(notifIndexUrl, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            })
                .then((res) => (res.ok ? res.json() : Promise.reject(res)))
                .then((data) => {
                    const emptyUnreadHtml = `
                        <div class="text-center text-muted py-4 px-3 fs-13" data-notif-empty-unread style="display: none;">
                            <i class="bi bi-check2-circle d-block mb-1 fs-4 opacity-50 text-success"></i>
                            No unread notifications.
                        </div>`;

                    if (Array.isArray(data.notifications) && data.notifications.length > 0) {
                        list.innerHTML = data.notifications.map(renderNotificationItem).join('') + emptyUnreadHtml;
                    } else {
                        list.innerHTML = `
                            <div class="text-center text-muted py-4 px-3 fs-13" data-notif-empty>
                                <i class="bi bi-bell-slash d-block mb-1 fs-4 opacity-50"></i>
                                No notifications yet.
                            </div>` + emptyUnreadHtml;
                    }

                    setNotifCount(data.unread_count ?? 0);
                    applyNotifFilter();
                })
                .catch(() => {});
        }

        window.TaskFlowNotifications = {
            refresh: refreshNotifications,
        };

        document.addEventListener('click', function (e) {
            const filterBtn = e.target.closest('[data-notif-filter]');
            if (filterBtn) {
                activeNotifFilter = filterBtn.dataset.notifFilter || 'all';
                document.querySelectorAll('[data-notif-filter]').forEach((b) => {
                    b.classList.toggle('active', b === filterBtn);
                });
                applyNotifFilter();
                return;
            }

            const toggleBtn = e.target.closest('[data-notif-toggle]');
            if (toggleBtn) {
                e.preventDefault();
                e.stopPropagation();

                const itemEl = toggleBtn.closest('.notif-item');
                if (!itemEl) return;

                const currentlyUnread = itemEl.dataset.readState === 'unread';
                const targetUrl = currentlyUnread ? itemEl.dataset.readUrl : itemEl.dataset.unreadUrl;
                if (!targetUrl) return;

                toggleBtn.disabled = true;

                fetch(targetUrl, {
                    method: 'PATCH',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                })
                    .then((res) => (res.ok ? res.json() : Promise.reject(res)))
                    .then((data) => {
                        setNotifItemReadState(itemEl, Boolean(data.read));
                        setNotifCount(data.unread_count ?? 0);
                        applyNotifFilter();
                    })
                    .catch(() => {
                        Toast.fire({ icon: 'error', title: 'Could not update notification status.' });
                    })
                    .finally(() => {
                        toggleBtn.disabled = false;
                    });
                return;
            }

            const btn = e.target.closest('[data-notif-read-all]');
            if (!btn) return;

            btn.disabled = true;

            fetch(notifReadAllUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            })
                .then((res) => (res.ok ? res.json() : Promise.reject(res)))
                .then(() => {
                    setNotifCount(0);
                    document.querySelectorAll('.notif-item.notif-unread').forEach((el) => {
                        setNotifItemReadState(el, true);
                    });
                    applyNotifFilter();
                })
                .catch(() => {
                    Toast.fire({ icon: 'error', title: 'Could not mark notifications as read.' });
                })
                .finally(() => {
                    btn.disabled = false;
                });
        });

        function bumpSidebarMessageBadge() {
            document.querySelectorAll('[data-sidebar-unread-messages]').forEach((badge) => {
                const count = parseInt(badge.textContent, 10) || 0;
                badge.textContent = count + 1;
                badge.hidden = false;
            });
        }

        function attachEchoListeners() {
            if (!window.Echo) return false;

            const channel = window.Echo.private('users.' + authUserId);

            channel.listen('.message', function (message) {
                if (window.TaskFlowChat && typeof window.TaskFlowChat.handleIncomingMessage === 'function') {
                    if (window.TaskFlowChat.handleIncomingMessage(message)) {
                        return;
                    }
                }

                bumpSidebarMessageBadge();

                const senderId = Number(message.sender_id);
                const targetUrl = message.open_url || (senderId ? `${messagesBaseUrl}/${senderId}` : messagesBaseUrl);

                prependNotification({
                    id: message.notification_id,
                    type: 'message',
                    icon: 'info',
                    title: `New message from ${message.sender_name || 'Someone'}`,
                    message: message.body || 'You have received a new message.',
                    url: targetUrl,
                    read_url: message.read_url || '',
                    unread_url: message.unread_url || '',
                    time_human: message.time_human || 'Just now',
                });

                Toast.fire({
                    icon: 'info',
                    title: `New message from ${message.sender_name || 'Someone'}`,
                    text: message.body || 'You have received a new message.',
                    timer: 5000,
                    didOpen: (toast) => {
                        toast.style.cursor = 'pointer';
                        toast.addEventListener('mouseenter', Swal.stopTimer);
                        toast.addEventListener('mouseleave', Swal.resumeTimer);
                        toast.addEventListener('click', () => {
                            window.location.href = targetUrl;
                        });
                    },
                });
            });

            channel.listen('.messages.read', function (data) {
                if (window.TaskFlowChat && typeof window.TaskFlowChat.handleMessagesRead === 'function') {
                    window.TaskFlowChat.handleMessagesRead(data);
                }
            });

            channel.listen('.message.updated', function (data) {
                if (window.TaskFlowChat && typeof window.TaskFlowChat.handleMessageUpdated === 'function') {
                    window.TaskFlowChat.handleMessageUpdated(data);
                }
            });

            channel.listen('.message.deleted', function (data) {
                if (window.TaskFlowChat && typeof window.TaskFlowChat.handleMessageDeleted === 'function') {
                    window.TaskFlowChat.handleMessageDeleted(data);
                }
            });

            channel.listen('.messages.unread', function (data) {
                if (window.TaskFlowChat && typeof window.TaskFlowChat.handleMessageUnread === 'function') {
                    window.TaskFlowChat.handleMessageUnread(data);
                }
            });

            channel.listen('.task.notification', function (notification) {
                prependNotification({
                    id: notification.notification_id,
                    type: 'task_' + (notification.type || 'update'),
                    icon: notification.icon || 'info',
                    title: notification.title || 'Task Update',
                    message: notification.message || '',
                    url: notification.url || '#',
                    read_url: notification.read_url || '',
                    unread_url: notification.unread_url || '',
                    time_human: notification.time_human || 'Just now',
                });

                Toast.fire({
                    icon: notification.icon || 'info',
                    title: notification.title || 'Task Update',
                    text: notification.message || '',
                    timer: 5000,
                    didOpen: (toast) => {
                        toast.addEventListener('mouseenter', Swal.stopTimer);
                        toast.addEventListener('mouseleave', Swal.resumeTimer);
                        if (notification.url) {
                            toast.style.cursor = 'pointer';
                            toast.addEventListener('click', () => {
                                window.location.href = notification.url;
                            });
                        }
                    },
                });
            });

            return true;
        }

        if (!attachEchoListeners()) {
            window.addEventListener('load', attachEchoListeners, { once: true });
        }
    })();
    @endauth
</script>
    <!-- <script src="{{ asset('/public/assets/js/dashboard.js') }}?v={{ time() }}"></script> -->
    <script src="{{ asset('/assets/js/dashboard.js') }}?v={{ time() }}"></script>

    {{ $scripts ?? '' }}
</body>
</html>
