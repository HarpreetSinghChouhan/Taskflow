/**
 * Baseline IT Development - TaskFlow Auth Scripts
 * Enterprise jQuery Implementation
 */

$(document).ready(function () {
    'use strict';

    // ── Cache Selectors ──
    const $loginForm        = $('#loginForm');
    const $emailInput       = $('#email');
    const $passwordInput    = $('#password');
    const $emailError       = $('#emailError');
    const $passwordError    = $('#passwordError');
    const $toggleBtn        = $('#togglePasswordBtn');
    const $toggleIcon       = $('#togglePasswordIcon');
    const $submitBtn        = $('#submitBtn');
    const $btnText          = $('#btnText');
    const $btnIcon          = $('#btnIcon');
    const $btnSpinner       = $('#btnSpinner');
    const $autofillToast    = $('#autofillToast');
    const $autofillRoleName = $('#autofillRoleName');

    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

    // ── Validation Helpers ──
    function setFieldError($input, $errorEl, message) {
        $input.addClass('is-invalid');
        $errorEl.text(message).addClass('d-block');
    }

    function clearFieldError($input, $errorEl) {
        $input.removeClass('is-invalid');
        $errorEl.text('').removeClass('d-block');
    }

    function validateEmail() {
        const value = $.trim($emailInput.val());

        if (value === '') {
            setFieldError($emailInput, $emailError, 'Please enter your registered corporate email.');
            return false;
        }

        if (!emailRegex.test(value)) {
            setFieldError($emailInput, $emailError, 'Please provide a valid corporate email address.');
            return false;
        }

        clearFieldError($emailInput, $emailError);
        return true;
    }

    function validatePassword() {
        const value = $passwordInput.val();

        if (value === '') {
            setFieldError($passwordInput, $passwordError, 'Please enter your password.');
            return false;
        }

        if (value.length < 6) {
            setFieldError($passwordInput, $passwordError, 'Password must be at least 6 characters.');
            return false;
        }

        clearFieldError($passwordInput, $passwordError);
        return true;
    }

    // ── Live Validation Events ──
    $emailInput.on('blur', function () {
        validateEmail();
    });

    $emailInput.on('input', function () {
        if ($emailInput.hasClass('is-invalid')) {
            validateEmail();
        }
    });

    $passwordInput.on('blur', function () {
        validatePassword();
    });

    $passwordInput.on('input', function () {
        if ($passwordInput.hasClass('is-invalid')) {
            validatePassword();
        }
    });

    // ── Password Visibility Toggle ──
    $toggleBtn.on('click', function (e) {
        e.preventDefault();
        const isPassword = $passwordInput.attr('type') === 'password';

        $passwordInput.attr('type', isPassword ? 'text' : 'password');
        $toggleIcon.toggleClass('bi-eye', !isPassword)
                   .toggleClass('bi-eye-slash', isPassword);

        $passwordInput.trigger('focus');
    });

    // ── Quick Demo Autofill (Data Attribute Driven) ──
    $('.demo-role-btn').on('click', function (e) {
        e.preventDefault();

        const email    = $(this).data('email');
        const password = $(this).data('password');
        const role     = $(this).data('role');

        if (!email || !password) return;

        // Populate fields & clear previous errors
        $emailInput.val(email);
        $passwordInput.val(password);
        clearFieldError($emailInput, $emailError);
        clearFieldError($passwordInput, $passwordError);

        // Visual flash feedback on inputs
        $emailInput.add($passwordInput)
            .css('background-color', '#EFF6FF')
            .delay(350)
            .queue(function (next) {
                $(this).css('background-color', '#FFFFFF');
                next();
            });

        // Show confirmation toast with role info
        if ($autofillToast.length) {
            $autofillRoleName.text(`${role} (${email})`);
            $autofillToast.stop(true, true).hide().removeClass('d-none').addClass('d-flex').fadeIn(250);
        }

        // Focus submit button ready for user
        $submitBtn.trigger('focus');
    });

    // ── Form Submit Validation & Loading State ──
    $loginForm.on('submit', function (e) {
        const isEmailValid    = validateEmail();
        const isPasswordValid = validatePassword();

        if (!isEmailValid || !isPasswordValid) {
            e.preventDefault();

            if (!isEmailValid) {
                $emailInput.trigger('focus');
            } else {
                $passwordInput.trigger('focus');
            }
            return false;
        }

        $submitBtn.prop('disabled', true);
        $btnText.text('Authenticating...');
        $btnIcon.addClass('d-none');
        $btnSpinner.removeClass('d-none');
    });

    // ── Auto-hide status notifications after 5 seconds ──
    setTimeout(function () {
        $('.alert.alert-dismissible').fadeOut(400, function () {
            $(this).remove();
        });
    }, 5000);
});
