@extends('layouts.app')

@section('title', 'Daily Attendance & Manual Entry')
@section('page-title', "Attendance — {$company->name}")

@section('content')
<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="card h-100"><div class="card-header bg-white fw-semibold">Filter &amp; Process Date</div>
            <div class="card-body">
                <form action="{{ route('attendance.index') }}" method="GET" class="d-flex gap-2 mb-2">
                    <input type="date" name="date" value="{{ $date }}" class="form-control form-control-sm">
                    <button class="btn btn-sm btn-outline-dark">View</button>
                </form>
                @companyCan('attendance.process')
                <form action="{{ route('attendance.process') }}" method="POST">@csrf
                    <input type="hidden" name="date" value="{{ $date }}">
                    <button class="btn btn-sm btn-primary w-100"><i class="fa-solid fa-gears me-1"></i> Process Attendance ({{ $date }})</button>
                </form>
                @endcompanyCan
            </div>
        </div>
    </div>

    @companyCan('attendance.import')
    <div class="col-md-4">
        <div class="card h-100"><div class="card-header bg-white fw-semibold">Upload Machine File (.txt / .csv)</div>
            <div class="card-body">
                <form action="{{ route('attendance.upload') }}" method="POST" enctype="multipart/form-data">@csrf
                    <input type="file" name="file" class="form-control form-control-sm mb-2" required>
                    <button class="btn btn-sm btn-outline-primary w-100"><i class="fa-solid fa-upload me-1"></i> Import Punches</button>
                </form>
            </div>
        </div>
    </div>
    @endcompanyCan

    @companyCan('attendance.manual')
    <div class="col-md-4">
        <div class="card h-100"><div class="card-header bg-white fw-semibold">Manual Present / Absent / OT</div>
            <div class="card-body">
                <form action="{{ route('attendance.manual') }}" method="POST">@csrf
                    <select name="employee_id" class="form-select form-select-sm select2 mb-1" required>
                        @foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->employee_code }} - {{ $e->full_name }}</option>@endforeach
                    </select>
                    <div class="row g-1 mb-1">
                        <div class="col-6"><input type="date" name="attendance_date" value="{{ $date }}" class="form-control form-control-sm" required></div>
                        <div class="col-6">
                            <select name="status" class="form-select form-select-sm" required>
                                <option value="present">Present</option>
                                <option value="absent">Absent</option>
                                <option value="late">Late</option>
                                <option value="half_day">Half Day</option>
                                <option value="leave">Leave</option>
                            </select>
                        </div>
                    </div>
                    <div class="row g-1 mb-2">
                        <div class="col-3"><input type="time" name="in_time" class="form-control form-control-sm" title="In Time"></div>
                        <div class="col-3"><input type="time" name="out_time" class="form-control form-control-sm" title="Out Time"></div>
                        <div class="col-3"><input type="number" name="ot_minutes" class="form-control form-control-sm" placeholder="OT(m)" value="0"></div>
                        <div class="col-3"><input type="number" name="eot_minutes" class="form-control form-control-sm" placeholder="EOT(m)" value="0"></div>
                    </div>
                    <button class="btn btn-sm btn-success w-100"><i class="fa-solid fa-check me-1"></i> Save Manual Entry</button>
                </form>
            </div>
        </div>
    </div>
    @endcompanyCan
</div>

<div class="card">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-semibold">Daily Attendance Sheet ({{ $date }})</span>
        <a href="{{ route('attendance.job-card') }}" class="btn btn-sm btn-outline-primary">
            <i class="fa-solid fa-address-card me-1"></i> Job Card
        </a>
    </div>
    <div class="card-body">
        <table id="attnTable" class="table table-bordered table-sm w-100">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Employee</th>
                    <th>Department</th>
                    <th>In Time</th>
                    <th>Out Time</th>
                    <th>Status</th>
                    <th>Late (m)</th>
                    <th>OT / EOT (m)</th>
                    <th>Source</th>
                </tr>
            </thead>
            <tbody>
                @foreach($attendances as $row)
                    <tr>
                        <td><code>{{ $row->employee?->employee_code }}</code></td>
                        <td>{{ $row->employee?->full_name }}</td>
                        <td>{{ $row->employee?->department?->name ?? '-' }}</td>
                        <td>{{ $row->in_time?->format('H:i:s') ?? '-' }}</td>
                        <td>{{ $row->out_time?->format('H:i:s') ?? '-' }}</td>
                        <td><span class="badge bg-{{ $row->status === 'present' ? 'success' : ($row->status === 'absent' ? 'danger' : 'warning text-dark') }} text-uppercase">{{ $row->status }}</span></td>
                        <td>{{ $row->late_minutes }}</td>
                        <td>{{ $row->ot_minutes }} / {{ $row->eot_minutes }}</td>
                        <td><span class="badge bg-light text-dark border">{{ $row->is_manual ? 'Manual' : 'Auto' }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () { $('#attnTable').DataTable({ pageLength: 25 }); });
</script>
@endpush
