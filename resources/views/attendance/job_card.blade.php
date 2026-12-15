@extends('layouts.app')

@section('title', 'Employee Job Card')
@section('page-title', "Job Card — {$company->name}")

@section('content')
<div class="card mb-3">
    <div class="card-body">
        <form action="{{ route('attendance.job-card') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small">Employee</label>
                <select name="employee_id" class="form-select form-select-sm select2-employee">
                    @foreach($employees as $emp)
                        <option value="{{ $emp->id }}" @selected($selectedEmployee?->id === $emp->id)>
                            {{ $emp->employee_code }} - {{ $emp->full_name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small">Month</label>
                <input type="month" name="month" value="{{ $month }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-3">
                <label class="form-label small">Report Mode</label>
                <select name="mode" class="form-select form-select-sm">
                    @foreach($allowedModes as $m)
                        <option value="{{ $m }}" @selected($mode === $m)>{{ strtoupper($m) }} MODE</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <button class="btn btn-primary btn-sm w-100">Load Job Card</button>
            </div>
        </form>
    </div>
</div>

@if($selectedEmployee)
<div class="card">
    <div class="card-header bg-white d-flex justify-content-between">
        <span class="fw-semibold">{{ $selectedEmployee->full_name }} ({{ $selectedEmployee->employee_code }}) — {{ $month }}</span>
        <span class="badge bg-primary text-uppercase">{{ $mode }} Mode</span>
    </div>
    <div class="card-body">
        <table class="table table-bordered table-sm">
            <thead>
                <tr><th>Date</th><th>Shift</th><th>In Time</th><th>Out Time</th><th>Status</th><th>Late (m)</th><th>OT (m)</th></tr>
            </thead>
            <tbody>
                @forelse($rows as $r)
                    <tr>
                        <td>{{ $r->attendance_date->format('Y-m-d') }}</td>
                        <td>{{ $r->shift?->name ?? '-' }}</td>
                        <td>{{ $r->in_time?->format('H:i') ?? '-' }}</td>
                        <td>{{ $r->display_out_time?->format('H:i') ?? '-' }}</td>
                        <td class="text-uppercase">{{ $r->status }}</td>
                        <td>{{ $r->late_minutes }}</td>
                        <td>{{ $r->display_ot_minutes }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted">No attendance records for this month.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endif
@endsection
