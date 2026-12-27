@extends('layouts.app')

@section('title', 'Employee Job Card')
@section('page-title', "Job Card (Single & Bulk) — {$company->name}")

@push('styles')
<style>
@media print {
    @page { size: A4 portrait; margin: 8mm; }
    html, body, .hrm-wrapper, .hrm-main, .hrm-content {
        height: auto !important;
        min-height: 0 !important;
        max-height: none !important;
        overflow: visible !important;
        display: block !important;
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
        background: #fff !important;
    }
    #hrmSidebar, .hrm-topbar, .no-print { display: none !important; }
    .job-card-sheet {
        page-break-after: always;
        break-after: page;
        border: 1px solid #333 !important;
        box-shadow: none !important;
        margin-bottom: 8px !important;
    }
    .job-card-sheet:last-child { page-break-after: auto; break-after: auto; }
    .job-card-sheet .card-header { padding: 4px 8px !important; }
    .job-card-sheet .card-body { padding: 4px 8px !important; }
    .job-card-sheet table { font-size: 10.5px !important; margin-bottom: 4px !important; }
    .job-card-sheet th, .job-card-sheet td { padding: 2px 5px !important; line-height: 1.2 !important; }
}
</style>
@endpush

@section('content')
<div class="card mb-3 no-print">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-semibold">Filter Job Card (Single, Multiple, Dept, Section or Line)</span>
        <div class="d-flex gap-2">
            <a href="{{ route('reports.index') }}" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-file-lines me-1"></i> All Garments &amp; Attendance Reports</a>
            @if($cards->isNotEmpty())
                <button type="button" onclick="window.print()" class="btn btn-sm btn-dark"><i class="fa-solid fa-print me-1"></i> Print / PDF ({{ $cards->count() }})</button>
            @endif
        </div>
    </div>
    <div class="card-body">
        <form action="{{ route('attendance.job-card') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small">Single / Multiple Employees</label>
                <select name="employee_ids[]" class="form-select form-select-sm select2-employee" multiple></select>
            </div>
            @if($company->industry_type !== \App\Models\Company::INDUSTRY_BANK)
            <div class="col-md-2">
                <label class="form-label small">Unit</label>
                <select name="unit_id" class="form-select form-select-sm"><option value="">-- All --</option>@foreach($units as $u)<option value="{{ $u->id }}" @selected($unitId == $u->id)>{{ $u->name }}</option>@endforeach</select>
            </div>
            @endif
            @if($company->industry_type !== \App\Models\Company::INDUSTRY_GARMENTS)
            <div class="col-md-2">
                <label class="form-label small">Branch</label>
                <select name="branch_id" class="form-select form-select-sm"><option value="">-- All --</option>@foreach($branches as $b)<option value="{{ $b->id }}" @selected($branchId == $b->id)>{{ $b->name }}</option>@endforeach</select>
            </div>
            @endif
            <div class="col-md-2">
                <label class="form-label small">Department</label>
                <select name="department_id" class="form-select form-select-sm"><option value="">-- All --</option>@foreach($departments as $d)<option value="{{ $d->id }}" @selected($deptId == $d->id)>{{ $d->name }}</option>@endforeach</select>
            </div>
            @if($company->hasFeature('floor_line_hierarchy'))
            <div class="col-md-2">
                <label class="form-label small">Section</label>
                <select name="section_id" class="form-select form-select-sm"><option value="">-- All --</option>@foreach($sections as $s)<option value="{{ $s->id }}" @selected($secId == $s->id)>{{ $s->name }}</option>@endforeach</select>
            </div>
            <div class="col-md-2">
                <label class="form-label small">Line</label>
                <select name="line_id" class="form-select form-select-sm"><option value="">-- All --</option>@foreach($lines as $l)<option value="{{ $l->id }}" @selected($lineId == $l->id)>{{ $l->name }}</option>@endforeach</select>
            </div>
            @endif
            <div class="col-md-2">
                <label class="form-label small">Month</label>
                <input type="month" name="month" value="{{ $month }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-2">
                <label class="form-label small">From Date (Optional)</label>
                <input type="date" name="from_date" value="{{ $fromDate }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-2">
                <label class="form-label small">To Date (Optional)</label>
                <input type="date" name="to_date" value="{{ $toDate }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-2">
                <label class="form-label small">Report Mode</label>
                <select name="mode" class="form-select form-select-sm">
                    @foreach($allowedModes as $m)
                        <option value="{{ $m }}" @selected($mode === $m)>{{ strtoupper($m) }} MODE</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <button class="btn btn-primary btn-sm w-100">Load Job Cards</button>
            </div>
        </form>
    </div>
</div>

@forelse($cards as $card)
@php $emp = $card['employee']; $sum = $card['summary']; @endphp
<div class="card mb-3 job-card-sheet">
    <div class="card-header bg-white py-2">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h6 class="mb-0 fw-bold">{{ $company->name }} — Job Card ({{ $useDateRange ? "{$fromDate} to {$toDate}" : $month }})</h6>
                <div class="small text-muted">
                    <strong>{{ $emp->full_name }}</strong> (<code>{{ $emp->employee_code }}</code>)
                    | Desig: {{ $emp->designation?->name ?? '-' }}
                    | Dept: {{ $emp->department?->name ?? '-' }}
                    @if($emp->line) | Line: {{ $emp->line->name }} @endif
                    | Shift: {{ $emp->shift?->name ?? '-' }} (Off: {{ $emp->weekly_off_day ?? 'Fri' }})
                </div>
            </div>
            <span class="badge bg-primary text-uppercase">{{ $mode }} Mode</span>
        </div>
    </div>
    <div class="card-body p-2">
        <table class="table table-bordered table-sm mb-2 no-datatable" style="font-size: 12px;">
            <thead class="table-light">
                <tr>
                    <th style="width:36px;">SL</th>
                    <th>Date</th>
                    <th>Day</th>
                    <th>Shift</th>
                    <th>In Time</th>
                    <th>Out Time</th>
                    <th>Status</th>
                    <th>Late (m)</th>
                    <th>OT (Hr)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($card['rows'] as $idx => $r)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td>{{ $r->attendance_date->format('Y-m-d') }}</td>
                        <td>{{ $r->attendance_date->format('D') }}</td>
                        <td>{{ $r->shift?->name ?? '-' }}</td>
                        <td>{{ $r->in_time?->format('H:i') ?? '-' }}</td>
                        <td>{{ $r->display_out_time?->format('H:i') ?? '-' }}</td>
                        <td class="text-uppercase fw-semibold">{{ $r->status }}</td>
                        <td>{{ $r->late_minutes }}</td>
                        <td>{{ round($r->display_ot_minutes / 60, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center text-muted">No attendance records for this month.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="d-flex flex-wrap gap-3 small fw-semibold bg-light border rounded px-3 py-2">
            <span class="text-success">Present: {{ $sum['present'] }}</span>
            <span class="text-warning-emphasis">Late: {{ $sum['late'] }}</span>
            <span class="text-danger">Absent: {{ $sum['absent'] }}</span>
            <span class="text-info-emphasis">Weekend: {{ $sum['weekend'] }}</span>
            <span>Holiday: {{ $sum['holiday'] }}</span>
            <span>Leave: {{ $sum['leave'] }}</span>
            <span class="ms-auto text-primary">Total OT: {{ $sum['ot_hours'] }} Hr</span>
        </div>
    </div>
</div>
@empty
<div class="alert alert-info">No employees matched your filter.</div>
@endforelse
@endsection
