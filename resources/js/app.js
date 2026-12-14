import $ from 'jquery';
window.$ = window.jQuery = $;

import * as bootstrap from 'bootstrap';
window.bootstrap = bootstrap;

import 'datatables.net-bs5';
import select2 from 'select2';
select2($);

import Swal from 'sweetalert2';
window.Swal = Swal;

$(function () {
    const csrfToken = $('meta[name="csrf-token"]').attr('content');
    if (csrfToken) {
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': csrfToken,
            },
        });
    }

    // Sidebar toggle
    $('#sidebarToggle').on('click', function () {
        $('#hrmSidebar').toggleClass('collapsed');
    });

    // Quick Menu Search in Sidebar (Smart HRM-inspired UX)
    $('#sidebarMenuSearch').on('input', function () {
        const query = $(this).val().toString().toLowerCase().trim();
        const $items = $('#hrmSidebar .menu-searchable');

        if (!query) {
            $items.show();
            return;
        }

        $items.each(function () {
            const text = $(this).text().toLowerCase();
            $(this).toggle(text.includes(query));
        });

        // Auto-expand matching treeviews
        $('#hrmSidebar .treeview-menu').each(function () {
            const hasVisible = $(this).find('.menu-searchable:visible').length > 0;
            if (hasVisible) {
                $(this).addClass('show');
            }
        });
    });

    // Initialize Select2 on elements with .select2 class
    $('.select2').select2({
        theme: 'bootstrap-5',
        width: '100%',
    });
});
