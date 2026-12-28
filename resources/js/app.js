import $ from 'jquery';
window.$ = window.jQuery = $;

import * as bootstrap from 'bootstrap';
window.bootstrap = bootstrap;

import DataTable from 'datatables.net-bs5';
window.DataTable = DataTable;
if (! $.fn.dataTable) {
    $.fn.dataTable = DataTable;
}
if (! $.fn.DataTable) {
    $.fn.DataTable = DataTable;
}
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

    // High-scale AJAX Select2 for employee dropdowns (5k+ employees ready)
    $('.select2-employee').select2({
        theme: 'bootstrap-5',
        width: '100%',
        placeholder: 'Search employee by code or name...',
        allowClear: true,
        minimumInputLength: 0,
        ajax: {
            url: '/employees/search',
            dataType: 'json',
            delay: 250,
            data: function (params) {
                return {
                    q: params.term || '',
                    page: params.page || 1,
                };
            },
            processResults: function (data) {
                return data;
            },
            cache: true,
        },
    });

    // Global auto-DataTable for standard tables (adds SL if missing + Search + Pagination)
    $('table.table').each(function () {
        const $table = $(this);
        if ($table.hasClass('no-datatable') || $.fn.DataTable.isDataTable(this)) {
            return;
        }
        const $headerRows = $table.find('thead tr');
        const $bodyRows = $table.find('tbody tr');
        if ($headerRows.length !== 1 || $table.find('thead th').length === 0) {
            return;
        }
        if ($table.find('tbody td[colspan]').length > 0 || $table.find('thead th[colspan]').length > 0) {
            return;
        }

        const firstTh = $table.find('thead tr:first th:first').text().trim().toUpperCase();
        if (firstTh !== 'SL' && firstTh !== '#' && firstTh !== '') {
            $table.find('thead tr:first').prepend('<th style="width:45px;">SL</th>');
            $bodyRows.each(function (idx) {
                $(this).prepend('<td class="text-muted">' + (idx + 1) + '</td>');
            });
        }

        $table.DataTable({
            pageLength: 25,
            lengthMenu: [15, 25, 50, 100, 250],
            ordering: true,
        });
    });

    // Preserve active Bootstrap tab/pill across reloads & POST redirects globally (zero server overhead)
    const tabStorageKey = 'activeTab:' + window.location.pathname;
    const urlParams = new URLSearchParams(window.location.search);
    if (!urlParams.has('tab')) {
        const savedTarget = window.location.hash || sessionStorage.getItem(tabStorageKey);
        if (savedTarget && savedTarget.startsWith('#')) {
            const tabBtn = document.querySelector(
                `[data-bs-toggle="tab"][data-bs-target="${savedTarget}"], [data-bs-toggle="pill"][data-bs-target="${savedTarget}"], [data-bs-toggle="tab"][href="${savedTarget}"], [data-bs-toggle="pill"][href="${savedTarget}"]`
            );
            if (tabBtn && window.bootstrap?.Tab) {
                window.bootstrap.Tab.getOrCreateInstance(tabBtn).show();
            }
        }
    } else {
        sessionStorage.removeItem(tabStorageKey);
    }
    document.querySelectorAll('[data-bs-toggle="tab"], [data-bs-toggle="pill"]').forEach(function (btn) {
        btn.addEventListener('shown.bs.tab', function (e) {
            const target = e.target.getAttribute('data-bs-target') || e.target.getAttribute('href');
            if (target && target.startsWith('#')) {
                sessionStorage.setItem(tabStorageKey, target);
                history.replaceState(null, '', window.location.pathname + window.location.search + target);
            }
        });
    });
});
