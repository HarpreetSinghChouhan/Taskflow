<script>
    $(function () {
        TaskFlowForm.bind($('#pmTaskForm'), function () {
            let firstInvalid = null;

            const $title = $('#title');
            const titleVal = $.trim($title.val());
            TaskFlowForm.clearError($title);
            if (!titleVal) {
                TaskFlowForm.setError($title, 'Task name is required.');
                firstInvalid = firstInvalid || $title;
            } else if (titleVal.length > 150) {
                TaskFlowForm.setError($title, 'Task name cannot exceed 150 characters.');
                firstInvalid = firstInvalid || $title;
            }

            const $desc = $('#description');
            TaskFlowForm.clearError($desc);
            if (($desc.val() || '').length > 5000) {
                TaskFlowForm.setError($desc, 'Description cannot exceed 5000 characters.');
                firstInvalid = firstInvalid || $desc;
            }

            const $tl = $('#assigned_to');
            TaskFlowForm.clearError($tl);
            if (!$tl.val()) {
                TaskFlowForm.setError($tl, 'Please assign a team leader.');
                firstInvalid = firstInvalid || $tl;
            }

            const $priority = $('#priority');
            TaskFlowForm.clearError($priority);
            if (!$priority.val()) {
                TaskFlowForm.setError($priority, 'Please select a priority.');
                firstInvalid = firstInvalid || $priority;
            }

            const $status = $('#status');
            TaskFlowForm.clearError($status);
            if (!$status.val()) {
                TaskFlowForm.setError($status, 'Please select a status.');
                firstInvalid = firstInvalid || $status;
            }

            if (firstInvalid) {
                firstInvalid.trigger('focus');
                return false;
            }
            return true;
        });
    });
</script>
