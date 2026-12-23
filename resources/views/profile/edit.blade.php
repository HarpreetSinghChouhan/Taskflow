<x-layouts.dashboard title="My Profile">

    @php
        $roleLabel = [
            'admin'           => 'Administrator',
            'project_manager' => 'Project Manager',
            'team_leader'     => 'Team Leader',
            'employee'        => 'Employee',
        ][$user->role] ?? ucfirst($user->role);
        $initials = collect(explode(' ', $user->name))->map(fn ($p) => strtoupper(substr($p, 0, 1)))->take(2)->join('');
    @endphp

    <div class="mb-4">
        <h3 class="fw-bold text-navy mb-1" style="font-size: 22px; letter-spacing: -0.4px;">My Profile</h3>
        <p class="text-muted fs-13 mb-0">Update your name, phone number and password.</p>
    </div>

    <div class="row g-4">
        {{-- Account details (read only) --}}
        <div class="col-lg-4">
            <x-card title="Account Details" icon="bi-person-circle">
                <div class="text-center py-3">
                    <div class="rounded-circle d-inline-flex align-items-center justify-content-center text-white fw-bold shadow-sm mb-3"
                         style="width: 72px; height: 72px; background: var(--dash-brand); font-size: 24px;">{{ $initials }}</div>
                    <h6 class="fw-bold text-navy mb-0">{{ $user->name }}</h6>
                    <small class="text-muted">{{ $roleLabel }}</small>
                </div>
                <ul class="list-group list-group-flush fs-13 border-top">
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-muted">Email</span><span class="text-end text-break">{{ $user->email }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-muted">Role</span><span>{{ $roleLabel }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-muted">Designation</span><span>{{ $user->designation ?? '—' }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-muted">Reports to</span><span>{{ $user->manager?->name ?? '—' }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-muted">Joined</span><span>{{ $user->joining_date?->format('M d, Y') ?? '—' }}</span>
                    </li>
                </ul>
                <p class="text-muted fs-12 mt-3 mb-0">Email, role and designation can be changed only by the administrator.</p>
            </x-card>
        </div>

        <div class="col-lg-8">
            {{-- Personal details --}}
            <x-card title="Personal Details" icon="bi-pencil-square" class="mb-4">
                <form id="profileForm" method="POST" action="{{ route('profile.update') }}" novalidate>
                    @csrf
                    @method('PATCH')

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="name" class="form-label fw-semibold text-navy fs-13">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name"
                                   value="{{ old('name', $user->name) }}">
                            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="phone" class="form-label fw-semibold text-navy fs-13">Phone Number</label>
                            <input type="text" class="form-control @error('phone') is-invalid @enderror" id="phone" name="phone"
                                   placeholder="e.g. +91 98765 43210" value="{{ old('phone', $user->phone) }}">
                            @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold text-navy fs-13">Email Address</label>
                            <input type="email" class="form-control" value="{{ $user->email }}" disabled>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold text-navy fs-13">Role</label>
                            <input type="text" class="form-control" value="{{ $roleLabel }}" disabled>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary px-4 py-2 rounded-3" style="background: var(--dash-brand); border: none;">
                        <i class="bi bi-check2 me-1"></i> Save Changes
                    </button>
                </form>
            </x-card>

            {{-- Change password --}}
            <x-card title="Change Password" icon="bi-shield-lock-fill">
                <form id="passwordForm" method="POST" action="{{ route('profile.password') }}" novalidate>
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label for="current_password" class="form-label fw-semibold text-navy fs-13">Current Password <span class="text-danger">*</span></label>
                        <input type="password" class="form-control @error('current_password', 'password') is-invalid @enderror"
                               id="current_password" name="current_password" autocomplete="current-password">
                        @error('current_password', 'password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="row g-3 mb-2">
                        <div class="col-md-6">
                            <label for="password" class="form-label fw-semibold text-navy fs-13">New Password <span class="text-danger">*</span></label>
                            <input type="password" class="form-control @error('password', 'password') is-invalid @enderror"
                                   id="password" name="password" autocomplete="new-password">
                            @error('password', 'password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="password_confirmation" class="form-label fw-semibold text-navy fs-13">Confirm New Password <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" id="password_confirmation" name="password_confirmation"
                                   autocomplete="new-password">
                        </div>
                    </div>
                    <small class="text-muted fs-12 d-block mb-4">
                        Minimum 6 characters with an uppercase letter, a lowercase letter, a number and a special character (@#$%^&amp;*!~?&lt;&gt;).
                    </small>

                    <button type="submit" class="btn btn-primary px-4 py-2 rounded-3" style="background: var(--dash-brand); border: none;">
                        <i class="bi bi-key-fill me-1"></i> Change Password
                    </button>
                </form>
            </x-card>
        </div>
    </div>

    <x-slot:scripts>
        <script>
            $(function () {
                function clearError($input) {
                    $input.removeClass('is-invalid');
                    $input.siblings('.invalid-feedback').remove();
                }

                function setError($input, message) {
                    clearError($input);
                    $input.addClass('is-invalid');
                    $input.after(`<div class="invalid-feedback d-block">${message}</div>`);
                }

                // Clear inline error as soon as the user edits the field
                $('#profileForm input, #passwordForm input').on('input', function () {
                    clearError($(this));
                });

                // Personal Details validation
                $('#profileForm').on('submit', function (e) {
                    let firstInvalid = null;

                    const $name = $('#name');
                    const nameVal = $.trim($name.val());
                    clearError($name);

                    if (!nameVal) {
                        setError($name, 'Full name is required.');
                        firstInvalid = firstInvalid || $name;
                    } else if (nameVal.length < 3) {
                        setError($name, 'Full name must be at least 3 characters.');
                        firstInvalid = firstInvalid || $name;
                    } else if (nameVal.length > 100) {
                        setError($name, 'Full name cannot exceed 100 characters.');
                        firstInvalid = firstInvalid || $name;
                    }

                    const $phone = $('#phone');
                    const phoneVal = $.trim($phone.val());
                    clearError($phone);

                    if (phoneVal) {
                        if (phoneVal.length > 20) {
                            setError($phone, 'Phone number cannot exceed 20 characters.');
                            firstInvalid = firstInvalid || $phone;
                        } else if (!/^[0-9+\-\s()]+$/.test(phoneVal)) {
                            setError($phone, 'Phone number can contain only digits, spaces, +, - and brackets.');
                            firstInvalid = firstInvalid || $phone;
                        }
                    }

                    if (firstInvalid) {
                        e.preventDefault();
                        firstInvalid.trigger('focus');
                    }
                });

                // Change Password validation
                $('#passwordForm').on('submit', function (e) {
                    let firstInvalid = null;

                    const $current = $('#current_password');
                    const $newPass = $('#password');
                    const $confirm = $('#password_confirmation');

                    const currentVal = $current.val();
                    const newVal = $newPass.val();
                    const confirmVal = $confirm.val();

                    clearError($current);
                    clearError($newPass);
                    clearError($confirm);

                    if (!currentVal) {
                        setError($current, 'Current password is required.');
                        firstInvalid = firstInvalid || $current;
                    }

                    if (!newVal) {
                        setError($newPass, 'New password is required.');
                        firstInvalid = firstInvalid || $newPass;
                    } else if (newVal.length < 6) {
                        setError($newPass, 'Password must be at least 6 characters.');
                        firstInvalid = firstInvalid || $newPass;
                    } else if (currentVal && newVal === currentVal) {
                        setError($newPass, 'The new password must be different from the current one.');
                        firstInvalid = firstInvalid || $newPass;
                    } else if (
                        !/[a-z]/.test(newVal) ||
                        !/[A-Z]/.test(newVal) ||
                        !/[0-9]/.test(newVal) ||
                        !/[@#$%^&*!~?<>]/.test(newVal)
                    ) {
                        setError($newPass, 'Password needs 1 uppercase, 1 lowercase, 1 number and 1 special character (@#$%^&*!~?<>).');
                        firstInvalid = firstInvalid || $newPass;
                    }

                    if (!confirmVal) {
                        setError($confirm, 'Please confirm your new password.');
                        firstInvalid = firstInvalid || $confirm;
                    } else if (newVal && confirmVal !== newVal) {
                        setError($confirm, 'Confirm password does not match the new password.');
                        firstInvalid = firstInvalid || $confirm;
                    }

                    if (firstInvalid) {
                        e.preventDefault();
                        firstInvalid.trigger('focus');
                    }
                });
            });
        </script>
    </x-slot:scripts>

</x-layouts.dashboard>