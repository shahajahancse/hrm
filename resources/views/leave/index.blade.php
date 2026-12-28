@extends('layouts.app')

@section('title', 'Leave & Earn Leave')
@section('page-title', "Leave Management — {$company->name}")

@section('content')
<div class="row g-3 mb-3">
    <div class="col-md-6">
        <div class="card h-100"><div class="card-header bg-white fw-semibold py-2">Leave Application / Manual Leave Entry</div>
            <div class="card-body pt-2 pb-3">
                <form action="{{ route('leave.apply') }}" method="POST" id="leaveApplyForm">@csrf
                    <div class="mb-2"><label class="form-label small mb-1">Employee *</label>
                        <select name="employee_id" id="lvEmp" class="form-select form-select-sm select2-employee" required>
                            @foreach($employees as $e)<option value="{{ $e->id }}" @selected(($selectedEmployeeId ?? null) == $e->id)>{{ $e->employee_code }} - {{ $e->full_name }}</option>@endforeach
                        </select>
                    </div>
                    <div id="leaveBalanceBox" class="border rounded p-2 bg-light mb-2 small d-none"></div>
                    <div class="mb-2"><label class="form-label small">Leave Type *</label>
                        <select name="leave_type_id" id="lvType" class="form-select form-select-sm" required>
                            @foreach($leaveTypes as $lt)<option value="{{ $lt->id }}">{{ $lt->name }} ({{ $lt->annual_days }}d)</option>@endforeach
                        </select>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6"><label class="form-label small">From *</label><input type="date" name="from_date" id="lvFrom" class="form-control form-control-sm" required></div>
                        <div class="col-6"><label class="form-label small">To *</label><input type="date" name="to_date" id="lvTo" class="form-control form-control-sm" required></div>
                    </div>
                    <div class="mb-2"><label class="form-label small">Reason</label><input type="text" name="reason" id="lvReason" class="form-control form-control-sm"></div>
                    @companyCan('leave.manual')
                        <div class="form-check mb-2">
                            <input type="checkbox" name="is_manual_entry" value="1" class="form-check-input" id="manualLeave" checked>
                            <label class="form-check-label small fw-semibold text-primary" for="manualLeave">Manual Leave Entry (Auto-Approve)</label>
                        </div>
                    @endcompanyCan
                    <div class="d-flex gap-2">
                        <button class="btn btn-primary btn-sm flex-fill">Submit Leave</button>
                        <button type="button" id="btnPrintLeaveForm" class="btn btn-outline-dark btn-sm"><i class="fa-solid fa-print me-1"></i> Print / Download Form</button>
                    </div>
                </form>
                <div id="empLeaveListBox" class="border rounded p-2 bg-light mt-3 small d-none"></div>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card h-100"><div class="card-header bg-white fw-semibold py-2">Add &amp; Manage Leave Types</div>
            <div class="card-body pt-2 pb-3">
                <form action="{{ route('leave.types.store') }}" method="POST">@csrf
                    <div class="mb-2"><label class="form-label small mb-1">Name *</label><input type="text" name="name" class="form-control form-control-sm" placeholder="e.g. Casual Leave" required></div>
                    <div class="row g-2 mb-2">
                        <div class="col-6"><label class="form-label small">Code *</label><input type="text" name="code" class="form-control form-control-sm" placeholder="CL" required></div>
                        <div class="col-6"><label class="form-label small">Days/Year *</label><input type="number" name="annual_days" class="form-control form-control-sm" value="10" required></div>
                    </div>
                    <div class="form-check mb-2"><input type="checkbox" name="is_paid" value="1" class="form-check-input" id="paidLv" checked><label class="form-check-label small" for="paidLv">Paid Leave</label></div>
                    <button class="btn btn-outline-primary btn-sm w-100 mb-2">Add Type</button>
                </form>
                <div class="table-responsive mt-2">
                    <table class="table table-bordered table-sm mb-0 no-datatable" style="font-size: 12px;">
                        <thead class="table-light">
                            <tr><th>Name</th><th>Code</th><th>Days</th><th>Paid</th><th>Action</th></tr>
                        </thead>
                        <tbody>
                            @foreach($leaveTypes as $lt)
                                <tr>
                                    <td>{{ $lt->name }}</td>
                                    <td><code>{{ $lt->code }}</code></td>
                                    <td>{{ $lt->annual_days }}</td>
                                    <td>{{ $lt->is_paid ? 'Yes' : 'No' }}</td>
                                    <td class="text-nowrap">
                                        <button type="button" class="btn btn-sm btn-outline-primary py-0 px-1 btn-edit-lt"
                                            data-action="{{ route('leave.types.update', $lt) }}"
                                            data-lt='@json($lt)'>
                                            <i class="fa-solid fa-pen"></i>
                                        </button>
                                        <form action="{{ route('leave.types.destroy', $lt) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this leave type?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger py-0 px-1"><i class="fa-solid fa-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="d-flex justify-content-end mt-2">
    <a href="{{ route('reports.index') }}" class="btn btn-primary btn-sm px-3">
        <i class="fa-solid fa-file-lines me-1"></i> View Reports
    </a>
</div>
<iframe id="leavePrintFrame" class="d-none" title="Leave Form Print"></iframe>

<!-- Edit Leave Application Modal -->
<div class="modal fade" id="editLeaveAppModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <form id="editLeaveAppForm" method="POST">
                @csrf @method('PUT')
                <div class="modal-header py-2">
                    <h6 class="modal-title fw-semibold">Edit Leave Entry</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2"><label class="form-label small">Leave Type *</label>
                        <select name="leave_type_id" id="ela_type" class="form-select form-select-sm" required>
                            @foreach($leaveTypes as $lt)<option value="{{ $lt->id }}">{{ $lt->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="mb-2"><label class="form-label small">From *</label><input type="date" name="from_date" id="ela_from" class="form-control form-control-sm" required></div>
                    <div class="mb-2"><label class="form-label small">To *</label><input type="date" name="to_date" id="ela_to" class="form-control form-control-sm" required></div>
                    <div class="mb-2"><label class="form-label small">Reason</label><input type="text" name="reason" id="ela_reason" class="form-control form-control-sm"></div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-sm btn-primary">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Leave Type Modal -->
<div class="modal fade" id="editLeaveTypeModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <form id="editLeaveTypeForm" method="POST">
                @csrf @method('PUT')
                <div class="modal-header py-2">
                    <h6 class="modal-title fw-semibold">Edit Leave Type</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2"><label class="form-label small">Name *</label><input type="text" name="name" id="elt_name" class="form-control form-control-sm" required></div>
                    <div class="row g-2 mb-2">
                        <div class="col-6"><label class="form-label small">Code *</label><input type="text" name="code" id="elt_code" class="form-control form-control-sm" required></div>
                        <div class="col-6"><label class="form-label small">Days/Year *</label><input type="number" name="annual_days" id="elt_days" class="form-control form-control-sm" required></div>
                    </div>
                    <div class="form-check"><input type="checkbox" name="is_paid" value="1" class="form-check-input" id="elt_paid"><label class="form-check-label small" for="elt_paid">Paid Leave</label></div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-sm btn-primary">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const empSelect = document.getElementById('lvEmp');
    const fromInput = document.getElementById('lvFrom');
    const balBox = document.getElementById('leaveBalanceBox');
    const listBox = document.getElementById('empLeaveListBox');
    const currentYear = new Date().getFullYear();
    let activeBalanceYear = currentYear;

    function buildYearOptions(selectedYr) {
        const years = [currentYear - 1, currentYear, currentYear + 1];
        if (!years.includes(Number(selectedYr))) years.push(Number(selectedYr));
        years.sort((a, b) => a - b);
        return years.map(y => `<option value="${y}" ${Number(selectedYr) === y ? 'selected' : ''}>${y}</option>`).join('');
    }

    async function loadLeaveBalance(empId, yearOverride) {
        if (!empId || !balBox) return;
        if (yearOverride) activeBalanceYear = Number(yearOverride);
        balBox.classList.remove('d-none');
        balBox.innerHTML = '<span class="text-muted">Checking balance...</span>';
        if (listBox) { listBox.classList.add('d-none'); listBox.innerHTML = ''; }
        try {
            const res = await fetch(`/leave/balance/${empId}?year=${activeBalanceYear}`);
            if (!res.ok) return;
            const data = await res.json();
            if (!data.balances || !data.balances.length) {
                balBox.innerHTML = '<span class="text-muted">No leave types configured.</span>';
                return;
            }
            balBox.innerHTML = '<div class="d-flex align-items-center justify-content-between mb-1">' +
                '<span class="fw-semibold text-primary">Leave Balance (' + data.year + '):</span>' +
                '<select id="lvBalYear" class="form-select form-select-sm py-0" style="width:auto;font-size:11px;">' + buildYearOptions(data.year) + '</select>' +
                '</div>' +
                '<div class="d-flex flex-wrap gap-2">' +
                data.balances.map(b => `<span class="badge bg-white text-dark border">${b.code}: <strong>${b.remaining}</strong>/${b.allocated} (Used ${b.used})</span>`).join('') +
                '</div>';
            document.getElementById('lvBalYear')?.addEventListener('change', function () {
                loadLeaveBalance(empId, this.value);
            });

            if (listBox && data.applications && data.applications.length) {
                const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
                listBox.classList.remove('d-none');
                listBox.innerHTML = '<div class="fw-semibold text-secondary mb-1">Employee Leave Entries (' + data.year + '):</div>' +
                    '<div class="table-responsive" style="max-height:160px;overflow-y:auto;"><table class="table table-bordered table-sm mb-0 bg-white no-datatable" style="font-size:11px;">' +
                    '<thead><tr><th>Type</th><th>Dates</th><th>Days</th><th>Status</th><th>Action</th></tr></thead><tbody>' +
                    data.applications.map(a => `
                        <tr>
                            <td><code>${a.type_code}</code></td>
                            <td>${a.from_date} &rarr; ${a.to_date}</td>
                            <td>${a.days}</td>
                            <td><span class="badge bg-${a.status === 'approved' ? 'success' : (a.status === 'rejected' ? 'danger' : 'warning text-dark')}">${a.status}</span></td>
                            <td class="text-nowrap">
                                <div class="dropdown">
                                    <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle py-0 px-2 btn-la-action" data-bs-toggle="dropdown" aria-expanded="false" style="font-size:11px;">Action</button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm" style="font-size:12px;min-width:130px;">
                                        ${a.status === 'pending' ? `<li><form action="/leave/${a.id}/approve" method="POST"><input type="hidden" name="_token" value="${csrf}"><button class="dropdown-item text-success"><i class="fa-solid fa-check me-2"></i>Approve</button></form></li>` : ''}
                                        <li><button type="button" class="dropdown-item btn-print-la" data-la='${JSON.stringify(a).replace(/'/g, "&#39;")}'><i class="fa-solid fa-print me-2"></i>Print Form</button></li>
                                        <li><button type="button" class="dropdown-item text-primary btn-edit-la" data-la='${JSON.stringify(a).replace(/'/g, "&#39;")}'><i class="fa-solid fa-pen me-2"></i>Edit</button></li>
                                        <li><hr class="dropdown-divider my-1"></li>
                                        <li><form action="/leave/${a.id}" method="POST" onsubmit="return confirm('Delete this leave entry and restore balance?')"><input type="hidden" name="_token" value="${csrf}"><input type="hidden" name="_method" value="DELETE"><button class="dropdown-item text-danger"><i class="fa-solid fa-trash me-2"></i>Delete</button></form></li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    `).join('') +
                    '</tbody></table></div>';

                listBox.querySelectorAll('.btn-la-action').forEach(function (toggle) {
                    new bootstrap.Dropdown(toggle, { popperConfig: { strategy: 'fixed' } });
                });

                listBox.querySelectorAll('.btn-print-la').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        const a = JSON.parse(this.dataset.la);
                        printLeaveForm({
                            employee_id: empId,
                            leave_type_id: a.leave_type_id,
                            from_date: a.from_date,
                            to_date: a.to_date,
                            reason: a.reason || '',
                        }, this);
                    });
                });

                listBox.querySelectorAll('.btn-edit-la').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        const a = JSON.parse(this.dataset.la);
                        document.getElementById('editLeaveAppForm').action = `/leave/${a.id}`;
                        document.getElementById('ela_type').value = a.leave_type_id;
                        document.getElementById('ela_from').value = a.from_date;
                        document.getElementById('ela_to').value = a.to_date;
                        document.getElementById('ela_reason').value = a.reason || '';
                        new bootstrap.Modal(document.getElementById('editLeaveAppModal')).show();
                    });
                });
            }
        } catch (e) {
            balBox.classList.add('d-none');
        }
    }

    if (empSelect) {
        if (empSelect.value) loadLeaveBalance(empSelect.value);
        empSelect.addEventListener('change', () => loadLeaveBalance(empSelect.value));
        if (fromInput) {
            fromInput.addEventListener('change', () => {
                const yr = /^\d{4}/.test(fromInput.value) ? Number(fromInput.value.slice(0, 4)) : null;
                if (empSelect.value) loadLeaveBalance(empSelect.value, yr);
            });
        }
        window.addEventListener('load', function () {
            if (window.jQuery) {
                jQuery(empSelect).on('change', function () { loadLeaveBalance(this.value); });
            }
        });
    }

    function printLeaveForm(payload, btn) {
        const params = new URLSearchParams(payload);
        const frame = document.getElementById('leavePrintFrame');
        if (!frame) return;
        if (btn) btn.disabled = true;
        frame.onload = function () {
            if (btn) btn.disabled = false;
            frame.contentWindow.focus();
            frame.contentWindow.print();
        };
        frame.src = `{{ route('leave.application-form', [], false) }}?${params.toString()}`;
    }

    document.getElementById('btnPrintLeaveForm')?.addEventListener('click', function () {
        printLeaveForm({
            employee_id: empSelect?.value || '',
            leave_type_id: document.getElementById('lvType')?.value || '',
            from_date: document.getElementById('lvFrom')?.value || '',
            to_date: document.getElementById('lvTo')?.value || '',
            reason: document.getElementById('lvReason')?.value || '',
        }, this);
    });

    document.querySelectorAll('.btn-edit-lt').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const lt = JSON.parse(this.dataset.lt);
            document.getElementById('editLeaveTypeForm').action = this.dataset.action;
            document.getElementById('elt_name').value = lt.name || '';
            document.getElementById('elt_code').value = lt.code || '';
            document.getElementById('elt_days').value = lt.annual_days ?? 0;
            document.getElementById('elt_paid').checked = !!lt.is_paid;
            new bootstrap.Modal(document.getElementById('editLeaveTypeModal')).show();
        });
    });
});
</script>
@endpush
