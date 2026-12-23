<script>
    $(function () {
        const $form = $('#projectForm');
        if (!$form.length) return;

        function clearError($field) {
            $field.removeClass('is-invalid');
            $field.siblings('.invalid-feedback').remove();
        }

        function setError($field, message) {
            clearError($field);
            $field.addClass('is-invalid');
            $field.after(`<div class="invalid-feedback d-block">${message}</div>`);
        }

        // Clear inline error as soon as the user edits or changes a field
        $form.on('input change', 'input, textarea, select', function () {
            clearError($(this));
        });

        function validateForm() {
            let firstInvalid = null;

            const $name = $('#name');
            const nameVal = $.trim($name.val());
            clearError($name);
            if (!nameVal) {
                setError($name, 'Project name is required.');
                firstInvalid = firstInvalid || $name;
            } else if (nameVal.length > 150) {
                setError($name, 'Project name cannot exceed 150 characters.');
                firstInvalid = firstInvalid || $name;
            }

            const $description = $('#description');
            const descVal = $description.val() || '';
            clearError($description);
            if (descVal.length > 5000) {
                setError($description, 'Description cannot exceed 5000 characters.');
                firstInvalid = firstInvalid || $description;
            }

            const $pm = $('#project_manager_id');
            clearError($pm);
            if (!$pm.val()) {
                setError($pm, 'Please assign a project manager.');
                firstInvalid = firstInvalid || $pm;
            }

            const $status = $('#status');
            clearError($status);
            if (!$status.val()) {
                setError($status, 'Please select a project status.');
                firstInvalid = firstInvalid || $status;
            }

            const $start = $('#start_date');
            const $deadline = $('#deadline');
            clearError($start);
            clearError($deadline);

            const startVal = $start.val();
            const deadlineVal = $deadline.val();
            if (startVal && deadlineVal && deadlineVal < startVal) {
                setError($deadline, 'Deadline cannot be before the start date.');
                firstInvalid = firstInvalid || $deadline;
            }

            if (firstInvalid) {
                firstInvalid.trigger('focus');
                return false;
            }

            return true;
        }

        $form.on('submit', function (e) {
            e.preventDefault();

            if (!validateForm()) return;

            const $submitBtn = $form.find('button[type="submit"]');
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
                    Toast.fire({ icon: 'success', title: (res && res.message) || 'Saved successfully.' });
                    $submitBtn.prop('disabled', false).html(originalHtml);
                },
                error: function (xhr) {
                    $submitBtn.prop('disabled', false).html(originalHtml);

                    if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                        const errors = xhr.responseJSON.errors;
                        let $firstField = null;

                        Object.keys(errors).forEach(function (field) {
                            const $input = $form.find(`[name="${field}"]`);
                            if ($input.length) {
                                setError($input, errors[field][0]);
                                if (!$firstField) $firstField = $input;
                            }
                        });

                        if ($firstField) $firstField.trigger('focus');
                        return;
                    }

                    const msg = (xhr.responseJSON && xhr.responseJSON.message)
                        ? xhr.responseJSON.message
                        : 'Something went wrong. Please try again.';
                    Toast.fire({ icon: 'error', title: msg, timer: 5000 });
                }
            });
        });
    });
</script>
