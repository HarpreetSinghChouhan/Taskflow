<script>
    $(function () {
        const todayStr = @json(now()->toDateString());

        function bindTlEditLogForms() {
            $('.tl-edit-log-form').each(function () {
                const $form = $(this);
                if ($form.data('tf-bound')) return;
                $form.data('tf-bound', true);

                TaskFlowForm.bind($form, function () {
                    let firstInvalid = null;

                    const $date = $form.find('[name="log_date"]');
                    const dateVal = $date.val();
                    TaskFlowForm.clearError($date);
                    if (!dateVal) {
                        TaskFlowForm.setError($date, 'Date is required.');
                        firstInvalid = firstInvalid || $date;
                    } else if (dateVal > todayStr) {
                        TaskFlowForm.setError($date, 'Date cannot be in the future.');
                        firstInvalid = firstInvalid || $date;
                    }

                    const $hours = $form.find('[name="hours"]');
                    const hoursRaw = $.trim($hours.val());
                    const hoursNum = parseFloat(hoursRaw);
                    const otherLogged = parseFloat($form.data('other-logged') || '0');
                    const approvedHours = parseFloat($form.data('approved-hours') || '0');
                    TaskFlowForm.clearError($hours);
                    if (hoursRaw === '' || Number.isNaN(hoursNum)) {
                        TaskFlowForm.setError($hours, 'Hours spent is required.');
                        firstInvalid = firstInvalid || $hours;
                    } else if (hoursNum < 0 || hoursNum > 24) {
                        TaskFlowForm.setError($hours, 'Hours must be between 0 and 24.');
                        firstInvalid = firstInvalid || $hours;
                    } else if (Math.round((otherLogged + hoursNum) * 100) > Math.round(approvedHours * 100)) {
                        const remaining = Math.max(0, Math.round((approvedHours - otherLogged) * 100) / 100);
                        TaskFlowForm.setError($hours, `Total logged hours cannot exceed ${approvedHours} approved hours (at most ${remaining} h for this entry).`);
                        firstInvalid = firstInvalid || $hours;
                    }

                    const $note = $form.find('[name="note"]');
                    const noteVal = $.trim($note.val());
                    TaskFlowForm.clearError($note);
                    if (!noteVal) {
                        TaskFlowForm.setError($note, 'Work details are required.');
                        firstInvalid = firstInvalid || $note;
                    } else if (noteVal.length > 2000) {
                        TaskFlowForm.setError($note, 'Work details cannot exceed 2000 characters.');
                        firstInvalid = firstInvalid || $note;
                    }

                    const $url = $form.find('[name="page_url"]');
                    const urlVal = $.trim($url.val());
                    TaskFlowForm.clearError($url);
                    if (urlVal) {
                        if (urlVal.length > 500) {
                            TaskFlowForm.setError($url, 'Page URL cannot exceed 500 characters.');
                            firstInvalid = firstInvalid || $url;
                        } else if (!/^https?:\/\/.+/i.test(urlVal)) {
                            TaskFlowForm.setError($url, 'Please enter the full page link, starting with http:// or https://');
                            firstInvalid = firstInvalid || $url;
                        }
                    }

                    if (firstInvalid) {
                        firstInvalid.trigger('focus');
                        return false;
                    }
                    return true;
                }, {
                    onSuccess: async function (res) {
                        Toast.fire({ icon: 'success', title: (res && res.message) || 'Employee working details updated.' });
                        if (typeof refreshRegions === 'function') {
                            await refreshRegions(['task-updates', 'allotted-hours']);
                            bindTlEditLogForms();
                            if (typeof window.bindAdminEditHoursForms === 'function') {
                                window.bindAdminEditHoursForms();
                            }
                        } else {
                            window.location.reload();
                        }
                    }
                });
            });
        }

        window.bindTlEditLogForms = bindTlEditLogForms;
        bindTlEditLogForms();
    });
</script>
