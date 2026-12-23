/**
 * Baseline IT Development - TaskFlow Dashboard Script
 * Pure jQuery Implementation
 */

$(document).ready(function () {

    'use strict';

    const $sidebar = $('#dashSidebar');
    const $backdrop = $('#sidebarBackdrop');
    const $toggleBtn = $('#sidebarToggleBtn');

    // Sidebar Toggle: Desktop + Mobile
    $toggleBtn.on('click', function (e) {
        e.preventDefault();

        if ($(window).width() > 991) {
            $('body').toggleClass('sidebar-collapsed');
        } else {
            $sidebar.toggleClass('show');
            $backdrop.toggleClass('show');
        }
    });

    // Close sidebar on backdrop click
    $backdrop.on('click', function () {
        $sidebar.removeClass('show');
        $backdrop.removeClass('show');
    });

    // Resize handling
    $(window).on('resize', function () {

        if ($(window).width() > 991) {
            $sidebar.removeClass('show');
            $backdrop.removeClass('show');
        } else {
            $('body').removeClass('sidebar-collapsed');
        }

    });

});