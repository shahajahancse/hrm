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
    // Global CSRF token for jQuery AJAX requests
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

    // Initialize Select2 on elements with .select2 class
    $('.select2').select2({
        theme: 'bootstrap-5',
        width: '100%',
    });
});
