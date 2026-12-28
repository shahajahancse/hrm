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
                    <button class="btn btn-outline-primary btn-sm w-100">Add Type</button>
                </form>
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
});
</script>
@endpush
