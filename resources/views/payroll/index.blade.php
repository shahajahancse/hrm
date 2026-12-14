@extends('layouts.app')

@section('title', 'Payroll Sheet')
@section('page-title', "Payroll Run ({$month}) — {$company->name}")

@section('content')
<div class="card mb-3">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
        <form action="{{ route('payroll.index') }}" method="GET" class="d-flex gap-2 align-items-center">
            <input type="month" name="month" value="{{ $month }}" class="form-control form-control-sm">
            @companyCan('payroll.compliance')
                <select name="sheet_type" class="form-select form-select-sm">
                    <option value="actual" @selected($sheetType === 'actual')>Actual Salary Sheet</option>
                    <option value="compliance" @selected($sheetType === 'compliance')>Compliance Salary Sheet</option>
                </select>
            @endcompanyCan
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
            <a href="{{ route('payroll.bank-advice', ['month' => $month, 'sheet_type' => $sheetType]) }}" target="_blank" class="btn btn-sm btn-outline-info">
                <i class="fa-solid fa-building-columns me-1"></i> Bank Advice
            </a>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white d-flex justify-content-between">
        <span class="fw-semibold text-uppercase">{{ $sheetType }} Salary Sheet — {{ $month }}</span>
        <span class="fw-bold text-primary">Total Net: {{ number_format($sheets->where('is_stopped', false)->sum('net_payable'), 2) }}</span>
    </div>
    <div class="card-body table-responsive">
        <table id="payrollTable" class="table table-bordered table-sm w-100">
            <thead>
                <tr>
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
            <tbody>
                @foreach($sheets as $s)
                    <tr class="{{ $s->is_stopped ? 'table-danger' : '' }}">
                        <td><code>{{ $s->employee?->employee_code }}</code></td>
                        <td>{{ $s->employee?->full_name }}</td>
                        <td>{{ number_format($s->basic_salary, 2) }}</td>
                        <td>{{ number_format($s->gross_salary, 2) }}</td>
                        <td>{{ $s->present_days }} / {{ $s->absent_days }}</td>
                        <td>{{ $s->ot_hours }}h ({{ number_format($s->ot_amount, 2) }})</td>
                        <td>{{ number_format($s->attendance_bonus + $s->piece_rate_amount, 2) }}</td>
                        <td>{{ number_format($s->total_deduction, 2) }}</td>
                        <td class="fw-bold">{{ number_format($s->net_payable, 2) }}</td>
                        <td class="text-nowrap">
                            <a href="{{ route('payroll.payslip', $s) }}" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2" title="Payslip">
                                <i class="fa-solid fa-file-invoice-dollar"></i>
                            </a>
                            @companyCan('payroll.process')
                                <form action="{{ route('payroll.stop', $s) }}" method="POST" class="d-inline">@csrf
                                    <button class="btn btn-sm btn-outline-{{ $s->is_stopped ? 'success' : 'danger' }} py-0 px-2">
                                        {{ $s->is_stopped ? 'Release' : 'Stop' }}
                                    </button>
                                </form>
                            @endcompanyCan
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>document.addEventListener('DOMContentLoaded', function () { $('#payrollTable').DataTable({ pageLength: 25 }); });</script>
@endpush
