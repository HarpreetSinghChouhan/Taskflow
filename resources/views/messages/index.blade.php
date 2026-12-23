<x-layouts.dashboard title="Messages">

    @php
        $roleLabel = ['project_manager' => 'Project Manager', 'team_leader' => 'Team Leader', 'employee' => 'Employee'];
        $initials = fn ($name) => collect(explode(' ', $name))
    ->map(fn ($p) => strtoupper(substr($p, 0, 1)))
    ->take(2)
    ->join('');
        $meId = auth()->id();
    @endphp

    <div class="mb-4">
        <h3 class="fw-bold text-navy mb-1" style="font-size: 22px; letter-spacing: -0.4px;">Messages</h3>
        <p class="text-muted fs-13 mb-0">Ask your team leader or project manager, and reply to the people who report to you.</p>
    </div>

    <div class="row g-3">
        {{-- People you can message --}}
        <div class="col-lg-4">
            <x-card title="People" icon="bi-people-fill" noBodyPadding="true">
                @forelse ($contacts as $c)
                    <a href="{{ route('messages.show', $c) }}"
   data-user-id="{{ $c->id }}"
   class="contact-item d-flex align-items-center gap-3 px-3 py-3 border-bottom text-decoration-none {{ $active?->id === $c->id ? 'active' : '' }}">
                    <!-- <a href="{{ route('messages.show', $c) }}"
                       class="contact-item d-flex align-items-center gap-3 px-3 py-3 border-bottom text-decoration-none {{ $active?->id === $c->id ? 'active' : '' }}"> -->
                        <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold flex-shrink-0"
                             style="width: 40px; height: 40px; background: #eef2ff; color: #4f46e5; font-size: 13px;">{{ $initials($c->name) }}</div>
                        <div class="flex-grow-1 text-truncate">
                            <div class="d-flex justify-content-between gap-2">
                                <span class="fw-semibold text-navy fs-13 text-truncate">{{ $c->name }}</span>
                                <small class="text-muted fs-11 text-nowrap">{{ $c->last_message?->created_at->diffForHumans(null, true) }}</small>
                            </div>
                            <small class="text-muted fs-12">{{ $roleLabel[$c->role] ?? '' }}</small>
                                @if(auth()->user()->isProjectManager() && $c->isEmployee())
                                    <small class="text-muted fs-11 d-block">
                                        Under: {{ $c->manager?->name ?? 'Not assigned' }}
                            </small>
                                @endif
                            <div class="text-muted fs-12 text-truncate">
                                @if ($c->last_message)
                                    @if ($c->last_message->sender_id === $meId)
                                        @php $lastSeen = $c->last_message->read_at !== null; @endphp
                                        <i class="bi {{ $lastSeen ? 'bi-eye-fill text-primary' : 'bi-check2-all text-muted' }} me-1"
                                           data-contact-status="{{ $c->id }}"
                                           title="{{ $lastSeen ? 'Seen' : 'Sent' }}"></i>
                                    @endif
                                    {{ \Illuminate\Support\Str::limit($c->last_message->body, 38) }}
                                @else
                                    No messages yet
                                @endif
                            </div>
                        </div>
                        <span class="badge bg-danger rounded-pill" data-unread="{{ $c->id }}" {{ $c->unread ? '' : 'hidden' }}>{{ $c->unread }}</span>
                    </a>
                @empty
                    <p class="text-muted fs-13 p-3 mb-0">There is nobody to message yet. You can message the person you report to and the people who report to you.</p>
                @endforelse
            </x-card>
        </div>

        {{-- Conversation --}}
        <!-- <div class="col-lg-8"> -->
            <div class="col-lg-8" id="conversationPanel">
            @if ($active)
                <div class="dash-card chat-card">
                    <div class="chat-head d-flex align-items-center gap-3">
                        <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold"
                             style="width: 40px; height: 40px; background: #eef2ff; color: #4f46e5; font-size: 13px;">{{ $initials($active->name) }}</div>
                        <div>
                            <div class="fw-semibold text-navy">{{ $active->name }}</div>
                            <small class="text-muted">{{ $roleLabel[$active->role] ?? '' }}@if ($active->designation) &bull; {{ $active->designation }}@endif</small>
                        </div>
                    </div>

                    <div id="thread" class="chat-thread">
                        @forelse ($thread as $m)
                            @php
                                $mine = $m->sender_id === $meId;
                                $isRead = $m->read_at !== null;
                                $isEdited = $m->edited_at !== null;
                                $readAtTitle = $isRead
                                    ? 'Seen ' . \Illuminate\Support\Carbon::parse($m->getRawOriginal('read_at'), 'UTC')->setTimezone('Asia/Kolkata')->format('M d, h:i A')
                                    : 'Sent';
                                $editedAtTitle = $isEdited
                                    ? 'Edited ' . \Illuminate\Support\Carbon::parse($m->getRawOriginal('edited_at'), 'UTC')->setTimezone('Asia/Kolkata')->format('M d, h:i A')
                                    : '';
                            @endphp
                            <div class="msg {{ $mine ? 'mine' : 'theirs' }} {{ !$mine && !$isRead ? 'is-unread' : '' }}"
                                 data-msg-id="{{ $m->id }}"
                                 data-update-url="{{ route('messages.update', $m) }}"
                                 data-delete-url="{{ route('messages.destroy', $m) }}"
                                 data-unread-url="{{ route('messages.unread', $m) }}">
                                @if ($mine)
                                    <div class="msg-actions dropdown">
                                        <button type="button"
                                                class="msg-action-btn"
                                                data-bs-toggle="dropdown"
                                                aria-expanded="false"
                                                title="Message options"
                                                aria-label="Message options">
                                            <i class="bi bi-three-dots-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3 py-1 msg-menu">
                                            <li>
                                                <button type="button" class="dropdown-item fs-12 py-1 d-flex align-items-center gap-2" data-msg-edit>
                                                    <i class="bi bi-pencil text-muted"></i> Edit
                                                </button>
                                            </li>
                                            <li>
                                                <button type="button" class="dropdown-item fs-12 py-1 d-flex align-items-center gap-2 text-danger" data-msg-delete>
                                                    <i class="bi bi-trash"></i> Delete
                                                </button>
                                            </li>
                                        </ul>
                                    </div>
                                @endif
                                <div class="bubble">
                                    @if ($m->task)
    <span class="task-chip">
        <i class="bi bi-list-task me-1"></i>
        {{ $m->task->title }}
    </span>
@endif
                                    <div class="text" data-msg-text>{{ $m->body }}</div>
                                    <small class="time">
    <span class="msg-edited {{ $isEdited ? '' : 'd-none' }}" data-msg-edited title="{{ $editedAtTitle }}">Edited</span>
    {{ \Illuminate\Support\Carbon::parse($m->getRawOriginal('created_at'), 'UTC')
        ->setTimezone('Asia/Kolkata')
        ->format('M d, h:i A') }}
    @if ($mine)
        <span class="msg-status {{ $isRead ? 'seen' : '' }}" data-msg-status title="{{ $readAtTitle }}">
            <i class="bi {{ $isRead ? 'bi-eye-fill' : 'bi-check2-all' }}"></i>
        </span>
    @endif
</small>
                                </div>
                                @if (!$mine)
                                    <div class="msg-actions dropdown">
                                        <button type="button"
                                                class="msg-action-btn"
                                                data-bs-toggle="dropdown"
                                                aria-expanded="false"
                                                title="Message options"
                                                aria-label="Message options">
                                            <i class="bi bi-three-dots-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu shadow-sm border-0 rounded-3 py-1 msg-menu">
                                            <li>
                                                <button type="button" class="dropdown-item fs-12 py-1 d-flex align-items-center gap-2" data-msg-mark-unread>
                                                    <i class="bi bi-envelope text-muted"></i> Mark as unread
                                                </button>
                                            </li>
                                        </ul>
                                    </div>
                                @endif
                            </div>
                        @empty
                            <p id="emptyChat" class="text-muted fs-13 text-center my-auto">No messages yet. Write the first message below.</p>
                        @endforelse
                    </div>

                    <form id="chatForm" action="{{ route('messages.store', $active) }}" class="chat-form">
                        @if ($task)
                            <div id="taskBanner" class="d-flex justify-content-between align-items-center bg-light border rounded-3 px-3 py-2 mb-2 fs-12">
                                <span><i class="bi bi-list-task me-1"></i>About task: <strong>{{ $task->title }}</strong></span>
                                <button type="button" id="dropTask" class="btn-close btn-sm" aria-label="Remove task"></button>
                                <input type="hidden" name="task_id" value="{{ $task->id }}">
                            </div>
                        @endif
                        <div class="d-flex gap-2">
                            <textarea id="chatBody" name="body" rows="2" maxlength="2000" class="form-control"
                                      placeholder="Type your message (Enter to send, Shift + Enter for a new line)" required></textarea>
                            <button type="submit" id="sendBtn" class="btn btn-primary px-3" style="background: var(--dash-brand); border: none;">
                                <i class="bi bi-send-fill"></i>
                            </button>
                        </div>
                    </form>
                </div>
            @else
                <div class="dash-card p-5 text-center">
                    <i class="bi bi-chat-dots text-muted" style="font-size: 44px;"></i>
                    <h6 class="fw-bold text-navy mt-3 mb-1">Select a person</h6>
                    <p class="text-muted fs-13 mb-0">Choose someone from the list to start or continue a conversation.</p>
                </div>
            @endif
        </div>
    </div>

    <x-slot:styles>
        <style>
            .contact-item:hover, .contact-item.active { background: #f1f5f9; }
            .chat-card { display: flex; flex-direction: column; height: 70vh; min-height: 480px; padding: 0; overflow: hidden; }
            .chat-head { padding: 14px 18px; border-bottom: 1px solid var(--dash-border); }
            .chat-thread { flex: 1; overflow-y: auto; padding: 18px; background: #f8fafc; display: flex; flex-direction: column; gap: 10px; }
            .msg { display: flex; align-items: flex-end; gap: 6px; }
            .msg.mine { justify-content: flex-end; }
            .msg.theirs.is-unread .bubble { border-color: #818cf8; background: #eef2ff; }
            .msg-actions { display: flex; align-items: center; gap: 4px; opacity: 0; transition: opacity .15s ease; margin-bottom: 4px; }
            .msg:hover .msg-actions, .msg:focus-within .msg-actions, .msg-actions:has(.dropdown-menu.show) { opacity: 1; }
            .msg-menu { min-width: 145px; font-size: 12px; }
            .msg-menu .dropdown-item:hover { background: #f1f5f9; }
            .msg-menu .dropdown-item.text-danger:hover { background: #fef2f2; }
            .msg-action-btn { border: 1px solid var(--dash-border); background: #fff; color: #64748b; width: 26px; height: 26px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 11px; padding: 0; cursor: pointer; }
            .msg-action-btn:hover { color: var(--dash-brand); border-color: var(--dash-brand); background: #eef2ff; }
            .msg-edited { font-style: italic; opacity: .85; margin-right: 2px; }
            .msg.is-editing .bubble { background: transparent !important; padding: 0 !important; border: none !important; box-shadow: none !important; max-width: min(460px, 85%); width: 100%; }
            .msg.is-editing .time, .msg.is-editing .msg-actions { display: none !important; }
            .msg-edit-box { background: #fff; border: 1.5px solid var(--dash-brand); border-radius: 12px; padding: 10px 12px 8px; box-shadow: 0 4px 16px rgba(79, 70, 229, 0.12); width: 100%; }
            .msg-edit-label { font-size: 10px; font-weight: 600; color: var(--dash-brand); text-transform: uppercase; letter-spacing: .3px; margin-bottom: 4px; display: flex; align-items: center; gap: 4px; }
            .msg-edit-box textarea { border: none; padding: 2px 0; font-size: 13px; color: #1e293b; background: transparent; resize: none; box-shadow: none !important; line-height: 1.45; }
            .msg-edit-box textarea:focus { outline: none; box-shadow: none; }
            .msg-edit-footer { display: flex; align-items: center; justify-content: space-between; margin-top: 6px; padding-top: 6px; border-top: 1px solid #f1f5f9; gap: 8px; }
            .msg-edit-hint { font-size: 10px; color: #94a3b8; }
            .msg-edit-icon-btn { width: 28px; height: 28px; border-radius: 50%; border: none; display: inline-flex; align-items: center; justify-content: center; font-size: 14px; transition: background .15s ease, transform .1s ease; cursor: pointer; }
            .msg-edit-icon-btn:active { transform: scale(0.95); }
            .msg-edit-cancel { background: #f1f5f9; color: #475569; }
            .msg-edit-cancel:hover { background: #e2e8f0; color: #1e293b; }
            .msg-edit-save { background: var(--dash-brand); color: #fff; }
            .msg-edit-save:hover { filter: brightness(0.92); }
            .msg-edit-save:disabled { opacity: .6; cursor: not-allowed; }
            .bubble { max-width: 75%; padding: 9px 13px; border-radius: 14px; font-size: 13px; }
            .mine .bubble { background: var(--dash-brand); color: #fff; border-bottom-right-radius: 4px; }
            .theirs .bubble { background: #fff; border: 1px solid var(--dash-border); color: #1e293b; border-bottom-left-radius: 4px; }
            .bubble .text { white-space: pre-line; word-break: break-word; }
            .bubble .time { display: flex; align-items: center; justify-content: flex-end; gap: 4px; font-size: 10px; opacity: .78; margin-top: 3px; text-align: right; }
            .msg-status { display: inline-flex; align-items: center; font-size: 12px; line-height: 1; opacity: .85; }
            .msg-status.seen { opacity: 1; }
            .msg-status .bi-eye-fill { font-size: 11px; }
            .task-chip { display: inline-block; font-size: 11px; padding: 2px 8px; border-radius: 20px; background: rgba(0,0,0,.08); color: inherit; text-decoration: none; margin-bottom: 5px; }
            .chat-form { padding: 12px 18px; border-top: 1px solid var(--dash-border); }
        </style>
    </x-slot:styles>

    <x-slot:scripts>
        <script>
$(function () {
const initialThread = $('#thread');

if (initialThread.length) {
    requestAnimationFrame(() => {
        initialThread.scrollTop(initialThread[0].scrollHeight);
    });
}
    const meId = @json((int) auth()->id());
    // Scroll to latest message when page initially opens
    const csrf = @json(csrf_token());

    let activeUser = @json($active?->id);
    let currentReadUrl = @json(
        $active ? route('messages.read', $active) : null
    );

    const roleLabels = {
        project_manager: 'Project Manager',
        team_leader: 'Team Leader',
        employee: 'Employee'
    };

    // Escape HTML to prevent unsafe message content
    function esc(value) {
        return $('<div>').text(value ?? '').html()
            .replace(/"/g, '&quot;');
    }

    // Generate user initials
    function initials(name) {
        return String(name || '')
            .trim()
            .split(/\s+/)
            .map(part => part.charAt(0).toUpperCase())
            .slice(0, 2)
            .join('');
    }

    // Generate message status indicator (eye when seen, double-tick when sent/unseen)
    function statusHtml(message) {
        if (!message.mine) return '';

        const isRead = Boolean(message.read);
        const title = isRead
            ? (message.read_at ? `Seen ${message.read_at}` : 'Seen')
            : 'Sent';
        const icon = isRead ? 'bi-eye-fill' : 'bi-check2-all';

        return `
            <span class="msg-status ${isRead ? 'seen' : ''}" data-msg-status title="${esc(title)}">
                <i class="bi ${icon}"></i>
            </span>
        `;
    }

    // Generate message bubble
    function bubbleHtml(message) {

        const chip = message.task_title
            ? `<span class="task-chip">
                    <i class="bi bi-list-task me-1"></i>
                    ${esc(message.task_title)}
               </span>`
            : '';

        const isEdited = Boolean(message.edited);
        const editedTitle = isEdited && message.edited_at ? `Edited ${message.edited_at}` : '';
        const updateUrl = message.update_url || '';
        const deleteUrl = message.delete_url || '';
        const unreadUrl = message.message_unread_url || message.unread_url || '';

        const mineActions = message.mine && (updateUrl || deleteUrl)
            ? `<div class="msg-actions dropdown">
                    <button type="button"
                            class="msg-action-btn"
                            data-bs-toggle="dropdown"
                            aria-expanded="false"
                            title="Message options"
                            aria-label="Message options">
                        <i class="bi bi-three-dots-vertical"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3 py-1 msg-menu">
                        ${updateUrl ? `<li>
                            <button type="button" class="dropdown-item fs-12 py-1 d-flex align-items-center gap-2" data-msg-edit>
                                <i class="bi bi-pencil text-muted"></i> Edit
                            </button>
                        </li>` : ''}
                        ${deleteUrl ? `<li>
                            <button type="button" class="dropdown-item fs-12 py-1 d-flex align-items-center gap-2 text-danger" data-msg-delete>
                                <i class="bi bi-trash"></i> Delete
                            </button>
                        </li>` : ''}
                    </ul>
               </div>`
            : '';

        const theirActions = !message.mine && unreadUrl
            ? `<div class="msg-actions dropdown">
                    <button type="button"
                            class="msg-action-btn"
                            data-bs-toggle="dropdown"
                            aria-expanded="false"
                            title="Message options"
                            aria-label="Message options">
                        <i class="bi bi-three-dots-vertical"></i>
                    </button>
                    <ul class="dropdown-menu shadow-sm border-0 rounded-3 py-1 msg-menu">
                        <li>
                            <button type="button" class="dropdown-item fs-12 py-1 d-flex align-items-center gap-2" data-msg-mark-unread>
                                <i class="bi bi-envelope text-muted"></i> Mark as unread
                            </button>
                        </li>
                    </ul>
               </div>`
            : '';

        return `
            <div class="msg ${message.mine ? 'mine' : 'theirs'}"
                 data-msg-id="${esc(message.id ?? '')}"
                 data-update-url="${esc(updateUrl)}"
                 data-delete-url="${esc(deleteUrl)}"
                 data-unread-url="${esc(unreadUrl)}">
                ${mineActions}
                <div class="bubble">
                    ${chip}
                    <div class="text" data-msg-text>${esc(message.body)}</div>
                    <small class="time">
                        <span class="msg-edited ${isEdited ? '' : 'd-none'}" data-msg-edited title="${esc(editedTitle)}">Edited</span>
                        ${esc(message.time)}${statusHtml(message)}
                    </small>
                </div>
                ${theirActions}
            </div>
        `;
    }

    // Add message to current conversation
    function addBubble(message, mine) {

        const $thread = $('#thread');

        if (!$thread.length) return;

        $('#emptyChat').remove();

        $thread.append(bubbleHtml({
            ...message,
            mine: mine
        }));

        $thread.scrollTop($thread[0].scrollHeight);
    }

    // Load selected user's conversation without refreshing page
    function renderConversation(data) {

        const user = data.user;

        activeUser = Number(user.id);
        currentReadUrl = data.read_url;

        const label = roleLabels[user.role] || '';

        const messages = data.messages || [];

        const messageHtml = messages.length
            ? messages.map(bubbleHtml).join('')
            : `<p id="emptyChat"
                    class="text-muted fs-13 text-center my-auto">
                    No messages yet. Write the first message below.
               </p>`;

        let taskBanner = '';

        if (data.task) {
            taskBanner = `
                <div id="taskBanner"
                     class="d-flex justify-content-between align-items-center bg-light border rounded-3 px-3 py-2 mb-2 fs-12">

                    <span>
                        <i class="bi bi-list-task me-1"></i>
                        About task:
                        <strong>${esc(data.task.title)}</strong>
                    </span>

                    <button type="button"
                            id="dropTask"
                            class="btn-close btn-sm"
                            aria-label="Remove task">
                    </button>

                    <input type="hidden"
                           name="task_id"
                           value="${Number(data.task.id)}">
                </div>
            `;
        }

        const designation = user.designation
            ? ` &bull; ${esc(user.designation)}`
            : '';

        // Replace only conversation panel, not entire page
        $('#conversationPanel').html(`

            <div class="dash-card chat-card">

                <div class="chat-head d-flex align-items-center gap-3">

                    <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold"
                         style="width:40px;height:40px;background:#eef2ff;color:#4f46e5;font-size:13px;">

                        ${esc(initials(user.name))}

                    </div>

                    <div>
                        <div class="fw-semibold text-navy">
                            ${esc(user.name)}
                        </div>

                        <small class="text-muted">
                            ${esc(label)}${designation}
                        </small>
                    </div>

                </div>

                <div id="thread" class="chat-thread">
                    ${messageHtml}
                </div>

                <form id="chatForm"
                      action="${esc(data.store_url)}"
                      class="chat-form">

                    ${taskBanner}

                    <div class="d-flex gap-2">

                        <textarea id="chatBody"
                                  name="body"
                                  rows="2"
                                  maxlength="2000"
                                  class="form-control"
                                  placeholder="Type your message (Enter to send, Shift + Enter for a new line)"
                                  required></textarea>

                        <button type="submit"
                                id="sendBtn"
                                class="btn btn-primary px-3"
                                style="background:var(--dash-brand);border:none;">

                            <i class="bi bi-send-fill"></i>

                        </button>

                    </div>

                </form>

            </div>

        `);

        // Active contact highlight
        // $('.contact-item').removeClass('active');

        // $(`.contact-item[href="${esc(window.location.origin + window.location.pathname)}"]`)
        //     .removeClass('active');
        $('.contact-item').removeClass('active');

        $(`.contact-item[data-user-id="${user.id}"]`).addClass('active');
        // $(`[data-user-id="${user.id}"]`).addClass('active');

        // Reset unread badge
        const $badge = $(`[data-unread="${user.id}"]`);

        $badge.text('0').prop('hidden', true);

        if (window.TaskFlowNotifications && typeof window.TaskFlowNotifications.refresh === 'function') {
            window.TaskFlowNotifications.refresh();
        }

        $('#chatBody').trigger('focus');

        $('#thread').scrollTop(
            $('#thread')[0].scrollHeight
        );
    }

    // Select user without page reload
    $(document).on('click', '.contact-item', function (e) {

        e.preventDefault();

        const $link = $(this);
        const url = $link.attr('href');

        if (!url) return;

        $link.addClass('loading');

        $.ajax({
            url: url,
            type: 'GET',
            dataType: 'json',
             headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                      },
            success: function (data) {

                renderConversation(data);

                // Update browser URL without reloading page
                window.history.pushState(
                    { userId: data.user.id },
                    '',
                    url
                );

            },
            error: function (xhr, textStatus, errorThrown) {

                console.error('Conversation Loading Failed:', {
                    status: xhr.status,
                    statusText: xhr.statusText,
                    textStatus: textStatus,
                    error: errorThrown,
                    response: xhr.responseText
                    });

                let message = 'Unable to load conversation.';

                if (xhr.status === 403) {
                    message = 'You are not authorized to chat with this user.';
                } else if (xhr.status === 404) {
                    message = 'User or conversation not found.';
                } else if (xhr.status === 500) {
                    message = 'Server error. Check Laravel logs.';
                }

                Toast.fire({
                    icon: 'error',
                    title: message
                });
            },
            complete: function () {
                $link.removeClass('loading');
            }
        });

    });

    // Send message using jQuery AJAX
    $(document).on('submit', '#chatForm', function (e) {
        e.preventDefault();
        const form = this;
        const $form = $(form);
        const $input = $form.find('#chatBody');
        const $send = $form.find('#sendBtn');

        if (!$input.val().trim()) return;

        $send.prop('disabled', true);

        $.ajax({

            url: form.action,
            type: 'POST',
            data: new FormData(form),
            processData: false,
            contentType: false,
            dataType: 'json',

            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf
            },

            success: function (data) {

                addBubble(data, true);

                $input.val('');

            },

            error: function (xhr) {

                console.error('Message sending error:', xhr.responseText);

                const data = xhr.responseJSON || {};

                const errorMessage = data.errors
                    ? Object.values(data.errors)[0][0]
                    : (data.message || 'Message could not be sent.');

                Toast.fire({
                    icon: 'error',
                    title: errorMessage
                });

            },

            complete: function () {

                $send.prop('disabled', false);

                $input.trigger('focus');

            }

        });

    });

    // Enter sends message, Shift + Enter creates new line
    $(document).on('keydown', '#chatBody', function (e) {

        if (e.key === 'Enter' && !e.shiftKey) {

            e.preventDefault();

            $(this).closest('form').trigger('submit');

        }

    });

    // Remove task from message form
    $(document).on('click', '#dropTask', function () {

        $('#taskBanner').remove();

    });

    // Inline edit for my sent message (Teams-style card with check / cancel icons)
    $(document).on('click', '[data-msg-edit]', function () {
        const $msg = $(this).closest('.msg');
        if ($msg.find('.msg-edit-box').length) return;

        const $text = $msg.find('[data-msg-text]');
        const original = $text.text();

        $msg.addClass('is-editing');
        $text.data('original', original).addClass('d-none');

        const $box = $(`
            <div class="msg-edit-box">
                <div class="msg-edit-label">
                    <i class="bi bi-pencil-fill"></i> Editing message
                </div>
                <textarea class="form-control form-control-sm" rows="2" maxlength="2000"></textarea>
                <div class="msg-edit-footer">
                    <span class="msg-edit-hint">Enter to save &bull; Esc to cancel</span>
                    <div class="d-flex align-items-center gap-1">
                        <button type="button" class="msg-edit-icon-btn msg-edit-cancel" data-msg-edit-cancel title="Cancel (Esc)" aria-label="Cancel">
                            <i class="bi bi-x-lg"></i>
                        </button>
                        <button type="button" class="msg-edit-icon-btn msg-edit-save" data-msg-edit-save title="Save (Enter)" aria-label="Save">
                            <i class="bi bi-check-lg"></i>
                        </button>
                    </div>
                </div>
            </div>
        `);

        const $textarea = $box.find('textarea');
        $textarea.val(original);
        $text.after($box);

        // Auto-grow height and place cursor at end
        $textarea.css('height', 'auto').css('height', Math.min($textarea[0].scrollHeight, 160) + 'px');
        $textarea.on('input', function () {
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 160) + 'px';
        });
        const len = original.length;
        $textarea.trigger('focus')[0].setSelectionRange(len, len);
    });

    $(document).on('click', '[data-msg-edit-cancel]', function () {
        const $msg = $(this).closest('.msg');
        $msg.removeClass('is-editing');
        $msg.find('.msg-edit-box').remove();
        $msg.find('[data-msg-text]').removeClass('d-none');
    });

    $(document).on('keydown', '.msg-edit-box textarea', function (e) {
        if (e.key === 'Escape') {
            $(this).closest('.msg').find('[data-msg-edit-cancel]').trigger('click');
        } else if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            $(this).closest('.msg').find('[data-msg-edit-save]').trigger('click');
        }
    });

    $(document).on('click', '[data-msg-edit-save]', function () {
        const $btn = $(this);
        const $msg = $btn.closest('.msg');
        const updateUrl = $msg.data('update-url');
        const newBody = $msg.find('.msg-edit-box textarea').val().trim();

        if (!newBody || !updateUrl) return;

        $btn.prop('disabled', true);

        $.ajax({
            url: updateUrl,
            type: 'PATCH',
            data: { body: newBody },
            dataType: 'json',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf
            },
            success: function (data) {
                $msg.removeClass('is-editing');
                $msg.find('[data-msg-text]').text(data.body).removeClass('d-none');
                $msg.find('[data-msg-edited]')
                    .removeClass('d-none')
                    .attr('title', data.edited_at ? `Edited ${data.edited_at}` : 'Edited');
                $msg.find('.msg-edit-box').remove();
            },
            error: function () {
                Toast.fire({ icon: 'error', title: 'Could not edit message.' });
            },
            complete: function () {
                $btn.prop('disabled', false);
            }
        });
    });

    // Delete my sent message
    $(document).on('click', '[data-msg-delete]', function () {
        const $msg = $(this).closest('.msg');
        const deleteUrl = $msg.data('delete-url');

        if (!deleteUrl) return;

        Swal.fire({
            title: 'Delete message?',
            text: 'This message will be removed for both of you.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            confirmButtonText: 'Delete',
            cancelButtonText: 'Cancel',
        }).then((result) => {
            if (!result.isConfirmed) return;

            $.ajax({
                url: deleteUrl,
                type: 'DELETE',
                dataType: 'json',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf
                },
                success: function () {
                    $msg.remove();
                    if (!$('#thread .msg').length) {
                        $('#thread').html('<p id="emptyChat" class="text-muted fs-13 text-center my-auto">No messages yet. Write the first message below.</p>');
                    }
                    Toast.fire({ icon: 'success', title: 'Message deleted.' });
                },
                error: function () {
                    Toast.fire({ icon: 'error', title: 'Could not delete message.' });
                }
            });
        });
    });

    // Mark a received message back as unread
    $(document).on('click', '[data-msg-mark-unread]', function () {
        const $btn = $(this);
        const $msg = $btn.closest('.msg');
        const unreadUrl = $msg.data('unread-url');

        if (!unreadUrl) return;

        $btn.prop('disabled', true);

        $.ajax({
            url: unreadUrl,
            type: 'PATCH',
            dataType: 'json',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf
            },
            success: function (data) {
                $msg.addClass('is-unread');

                const $contactBadge = $(`[data-unread="${data.sender_id}"]`);
                if ($contactBadge.length) {
                    const count = Number(data.sender_unread) || 0;
                    $contactBadge.text(count).prop('hidden', count <= 0);
                }

                document.querySelectorAll('[data-sidebar-unread-messages]').forEach((badge) => {
                    const total = Number(data.total_unread) || 0;
                    badge.textContent = total;
                    badge.hidden = total <= 0;
                });

                Toast.fire({ icon: 'info', title: 'Message marked as unread.' });
            },
            error: function () {
                Toast.fire({ icon: 'error', title: 'Could not mark message as unread.' });
            },
            complete: function () {
                $btn.prop('disabled', false);
            }
        });
    });

    // Register incoming message handler for the global Echo listener in dashboard layout
    window.TaskFlowChat = {
        handleIncomingMessage: function (message) {
            const senderId = Number(message.sender_id);

            if (activeUser && Number(activeUser) === senderId) {
                // Current chat is already open: append bubble and mark as read
                addBubble(message, false);

                if (currentReadUrl) {
                    $.ajax({
                        url: currentReadUrl,
                        type: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrf,
                            'Accept': 'application/json'
                        }
                    });
                }

                return true;
            }

            // Another chat is open: update contact unread badge; global layout handles toast & sidebar badge
            const badge = $(`[data-unread="${senderId}"]`);

            if (badge.length) {
                const count = parseInt(badge.text(), 10) || 0;
                badge.text(count + 1).prop('hidden', false);
            }

            return false;
        },

        handleMessagesRead: function (payload) {
            const readerId = Number(payload.reader_id);
            const readAtTitle = payload.read_at ? `Seen ${payload.read_at}` : 'Seen';

            // Update left sidebar contact preview icon if the last message was mine
            const $contactStatus = $(`[data-contact-status="${readerId}"]`);
            if ($contactStatus.length) {
                $contactStatus
                    .removeClass('bi-check2-all text-muted')
                    .addClass('bi-eye-fill text-primary')
                    .attr('title', readAtTitle);
            }

            // Flip all double-ticks to eye icons in the open conversation
            if (activeUser && Number(activeUser) === readerId) {
                $('#thread .msg.mine [data-msg-status]').each(function () {
                    const $status = $(this);
                    $status.addClass('seen').attr('title', readAtTitle);
                    $status.find('i').removeClass('bi-check2-all').addClass('bi-eye-fill');
                });
            }
        },

        handleMessageUpdated: function (payload) {
            const $msg = $(`#thread .msg[data-msg-id="${Number(payload.id)}"]`);
            if (!$msg.length) return;

            $msg.find('[data-msg-text]').text(payload.body);
            $msg.find('[data-msg-edited]')
                .removeClass('d-none')
                .attr('title', payload.edited_at ? `Edited ${payload.edited_at}` : 'Edited');
        },

        handleMessageUnread: function (payload) {
            const readerId = Number(payload.reader_id);
            const msgId = Number(payload.message_id);

            const $msg = $(`#thread .msg.mine[data-msg-id="${msgId}"]`);
            if ($msg.length) {
                const $status = $msg.find('[data-msg-status]');
                $status.removeClass('seen').attr('title', 'Sent');
                $status.find('i').removeClass('bi-eye-fill').addClass('bi-check2-all');
            }

            const $contactStatus = $(`[data-contact-status="${readerId}"]`);
            if ($contactStatus.length) {
                $contactStatus
                    .removeClass('bi-eye-fill text-primary')
                    .addClass('bi-check2-all text-muted')
                    .attr('title', 'Sent');
            }
        },

        handleMessageDeleted: function (payload) {
            const $msg = $(`#thread .msg[data-msg-id="${Number(payload.id)}"]`);
            if (!$msg.length) return;

            $msg.remove();
            if (!$('#thread .msg').length) {
                $('#thread').html('<p id="emptyChat" class="text-muted fs-13 text-center my-auto">No messages yet. Write the first message below.</p>');
            }
        }
    };

});
</script>
    </x-slot:scripts>

</x-layouts.dashboard>