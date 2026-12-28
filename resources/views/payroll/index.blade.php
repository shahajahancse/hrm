@extends('layouts.app')

@section('title', 'Payroll Sheet')
@section('page-title', "Payroll Run ({$month}) — {$company->name}")

@section('content')
<div class="card mb-3">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
        <form action="{{ route('payroll.index') }}" method="GET" class="d-flex flex-wrap gap-2 align-items-center">
            <input type="month" name="month" value="{{ $month }}" class="form-control form-control-sm" style="width:auto;">
            @companyCan('payroll.compliance')
                <select name="sheet_type" class="form-select form-select-sm" style="width:auto;">
                    <option value="actual" @selected($sheetType === 'actual')>Actual Salary Sheet</option>
                    <option value="compliance" @selected($sheetType === 'compliance')>Compliance Salary Sheet</option>
                </select>
            @endcompanyCan
            <select name="department_id" class="form-select form-select-sm" style="width:auto;">
                <option value="">All Departments</option>
                @foreach($departments as $dept)
                    <option value="{{ $dept->id }}" @selected(($departmentId ?? '') == $dept->id)>{{ $dept->name }}</option>
                @endforeach
            </select>
            <button class="btn btn-sm btn-outline-dark">View</button>
        </form>

        <div class="d-flex gap-2">
            @companyCan('payroll.process')
                <form action="{{ route('payroll.process') }}" method="POST">@csrf
                    <input type="hidden" name="salary_month" value="{{ $month }}">
                    <button class="btn btn-sm btn-primary" @disabled($run?->is_locked)>
                        <i class="fa-solid fa-calculator me-1"></i> Process {{ $month }}
                    </button>
                </form>
                @if($run)
                    <form action="{{ route('payroll.lock', $run) }}" method="POST">@csrf
                        <button class="btn btn-sm btn-outline-{{ $run->is_locked ? 'success' : 'danger' }}">
                            <i class="fa-solid fa-{{ $run->is_locked ? 'unlock' : 'lock' }} me-1"></i>
                            {{ $run->is_locked ? 'Unlock' : 'Final Lock' }}
                        </button>
                    </form>
                @endif
            @endcompanyCan
            <a href="{{ route('reports.view', ['report' => 'salary_sheet', 'month' => $month, 'sheet_type' => $sheetType, 'department_id' => $departmentId]) }}" target="_blank" class="btn btn-sm btn-outline-secondary">
                <i class="fa-solid fa-print me-1"></i> Print Sheet
            </a>
            <a href="{{ route('payroll.bank-advice', ['month' => $month, 'sheet_type' => $sheetType]) }}" target="_blank" class="btn btn-sm btn-outline-info">
                <i class="fa-solid fa-building-columns me-1"></i> Bank Advice
            </a>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white d-flex justify-content-between">
        <span class="fw-semibold text-uppercase">{{ $sheetType }} Salary Sheet — {{ $month }}</span>
        <span class="fw-bold text-primary">Total Net: {{ number_format($totalNet, 2) }}</span>
    </div>
    <div class="card-body table-responsive">
        <table id="payrollTable" class="table table-bordered table-sm w-100">
            <thead>
                <tr>
                    <th style="width: 45px;">SL</th>
                    <th>Code</th>
                    <th>Employee</th>
                    <th>Basic</th>
                    <th>Gross</th>
                    <th>Present / Absent</th>
                    <th>OT (h / Amt)</th>
                    <th>Bonus / Prod</th>
                    <th>Deductions</th>
                    <th>Net Payable</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    $('#payrollTable').DataTable({
        processing: true,
        serverSide: true,
        searchDelay: 350,
        pageLength: 25,
        lengthMenu: [15, 25, 50, 100, 250],
        ajax: "{{ route('payroll.index', ['month' => $month, 'sheet_type' => $sheetType, 'department_id' => $departmentId]) }}",
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'employee_code', name: 'employee_code', orderable: false },
            { data: 'employee_name', name: 'employee_name', orderable: false },
            { data: 'basic_salary', name: 'basic_salary' },
            { data: 'gross_salary', name: 'gross_salary' },
            { data: 'present_absent', name: 'present_days' },
            { data: 'ot_info', name: 'ot_amount' },
            { data: 'bonus_prod', name: 'attendance_bonus' },
            { data: 'total_deduction', name: 'total_deduction' },
            { data: 'net_payable', name: 'net_payable' },
            { data: 'actions', name: 'actions', orderable: false, searchable: false }
        ]
    });
});
</script>
@endpush
