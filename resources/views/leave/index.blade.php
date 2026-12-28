@extends('layouts.app')

@section('title', 'Leave & Earn Leave')
@section('page-title', "Leave Management — {$company->name}")

@section('content')
<div class="row g-3 mb-3">
    <div class="col-md-5">
        <div class="card h-100"><div class="card-header bg-white fw-semibold">Leave Application / Manual Leave Entry</div>
            <div class="card-body">
                <form action="{{ route('leave.apply') }}" method="POST" id="leaveApplyForm">@csrf
                    <div class="mb-2"><label class="form-label small">Employee *</label>
                        <select name="employee_id" id="lvEmp" class="form-select form-select-sm select2-employee" required>
                            @foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->employee_code }} - {{ $e->full_name }}</option>@endforeach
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
                            <input type="checkbox" name="is_manual_entry" value="1" class="form-check-input" id="manualLeave">
                            <label class="form-check-label small fw-semibold text-primary" for="manualLeave">Manual Leave Entry (Auto-Approve)</label>
                        </div>
                    @endcompanyCan
                    <div class="d-flex gap-2">
                        <button class="btn btn-primary btn-sm flex-fill">Submit Leave</button>
                        <button type="button" id="btnPrintLeaveForm" class="btn btn-outline-dark btn-sm"><i class="fa-solid fa-print me-1"></i> Print / Download Form</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card h-100"><div class="card-header bg-white fw-semibold">Add Leave Type</div>
            <div class="card-body">
                <form action="{{ route('leave.types.store') }}" method="POST">@csrf
                    <div class="mb-2"><label class="form-label small">Name *</label><input type="text" name="name" class="form-control form-control-sm" placeholder="e.g. Casual Leave" required></div>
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

    <div class="col-md-3">
        <div class="card h-100"><div class="card-header bg-white fw-semibold">Earn Leave &amp; Maternity</div>
            <div class="card-body d-flex flex-column justify-content-between">
                <form action="{{ route('leave.earn.calculate') }}" method="POST" class="mb-2">@csrf
                    <label class="form-label small">Calculate Earn Leave (Year)</label>
                    <div class="input-group input-group-sm">
                        <input type="number" name="year" value="{{ now()->year }}" class="form-control">
                        <button class="btn btn-primary">Run</button>
                    </div>
                </form>
                @companyCan('maternity.manage')
                    <a href="{{ route('maternity.index') }}" class="btn btn-sm btn-outline-danger w-100">
                        <i class="fa-solid fa-person-pregnant me-1"></i> Maternity Entry
                    </a>
                @endcompanyCan
            </div>
        </div>
    </div>
</div>

<div class="d-flex justify-content-end mt-2">
    <a href="{{ route('reports.index') }}" class="btn btn-primary btn-sm px-3">
        <i class="fa-solid fa-file-lines me-1"></i> View Reports
    </a>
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
    const balBox = document.getElementById('leaveBalanceBox');

    async function loadLeaveBalance(empId) {
        if (!empId || !balBox) return;
        balBox.classList.remove('d-none');
        balBox.innerHTML = '<span class="text-muted">Checking balance...</span>';
        try {
            const res = await fetch(`/leave/balance/${empId}`);
            if (!res.ok) return;
            const data = await res.json();
            if (!data.balances || !data.balances.length) {
                balBox.innerHTML = '<span class="text-muted">No leave types configured.</span>';
                return;
            }
            balBox.innerHTML = '<div class="fw-semibold text-primary mb-1">Leave Balance (' + data.year + '):</div>' +
                '<div class="d-flex flex-wrap gap-2">' +
                data.balances.map(b => `<span class="badge bg-white text-dark border">${b.code}: <strong>${b.remaining}</strong>/${b.allocated} (Used ${b.used})</span>`).join('') +
                '</div>';
        } catch (e) {
            balBox.classList.add('d-none');
        }
    }

    if (empSelect) {
        if (empSelect.value) loadLeaveBalance(empSelect.value);
        empSelect.addEventListener('change', () => loadLeaveBalance(empSelect.value));
        window.addEventListener('load', function () {
            if (window.jQuery) {
                jQuery(empSelect).on('change', function () { loadLeaveBalance(this.value); });
            }
        });
    }

    document.getElementById('btnPrintLeaveForm')?.addEventListener('click', function () {
        const params = new URLSearchParams({
            employee_id: empSelect?.value || '',
            leave_type_id: document.getElementById('lvType')?.value || '',
            from_date: document.getElementById('lvFrom')?.value || '',
            to_date: document.getElementById('lvTo')?.value || '',
            reason: document.getElementById('lvReason')?.value || '',
        });
        window.open("{{ route('leave.application-form', [], false) }}?" + params.toString(), '_blank');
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
