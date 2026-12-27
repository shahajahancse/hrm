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
                <form action="{{ route('attendance.process') }}" method="POST" onsubmit="const b=this.querySelector('button'); b.disabled=true; b.innerHTML='<i class=\'fa-solid fa-spinner fa-spin me-1\'></i> Processing... Please wait';">@csrf
                    <div class="row g-1 mb-2">
                        <div class="col-6">
                            <label class="form-label small mb-0 text-muted">From Date</label>
                            <input type="date" name="from_date" value="{{ $date }}" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small mb-0 text-muted">To Date</label>
                            <input type="date" name="to_date" value="{{ $date }}" class="form-control form-control-sm" required>
                        </div>
                    </div>
                    <div class="mb-2">
                        <a class="small text-decoration-none" data-bs-toggle="collapse" href="#processTargetFilter">+ Target: Single / Multiple / Dept / Sec / Line</a>
                        <div class="collapse mt-1 border rounded p-2 bg-light" id="processTargetFilter">
                            <div class="mb-1">
                                <label class="form-label small mb-0">Single / Multiple Employees</label>
                                <select name="employee_ids[]" class="form-select form-select-sm select2-employee" multiple></select>
                            </div>
                            <div class="row g-1 mb-1">
                                @if($company->industry_type !== \App\Models\Company::INDUSTRY_BANK)
                                <div class="{{ $company->industry_type === \App\Models\Company::INDUSTRY_GARMENTS ? 'col-6' : 'col-6' }}">
                                    <select name="unit_id" class="form-select form-select-sm"><option value="">-- All Units --</option>@foreach($units as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select>
                                </div>
                                @endif
                                @if($company->industry_type !== \App\Models\Company::INDUSTRY_GARMENTS)
                                <div class="col-6">
                                    <select name="branch_id" class="form-select form-select-sm"><option value="">-- All Branches --</option>@foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</select>
                                </div>
                                @endif
                                <div class="col-6">
                                    <select name="department_id" id="procDept" class="form-select form-select-sm"><option value="">-- All Depts --</option>@foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</select>
                                </div>
                            </div>
                            @if($company->hasFeature('floor_line_hierarchy'))
                            <div class="row g-1">
                                <div class="col-6"><select name="section_id" id="procSec" class="form-select form-select-sm"><option value="">-- All Sections --</option>@foreach($sections as $s)<option value="{{ $s->id }}" data-department="{{ $s->department_id }}">{{ $s->name }}</option>@endforeach</select></div>
                                <div class="col-6"><select name="line_id" id="procLine" class="form-select form-select-sm"><option value="">-- All Lines --</option>@foreach($lines as $l)<option value="{{ $l->id }}" data-section="{{ $l->section_id }}">{{ $l->name }}</option>@endforeach</select></div>
                            </div>
                            @endif
                        </div>
                    </div>
                    <button class="btn btn-sm btn-primary w-100"><i class="fa-solid fa-gears me-1"></i> Process Attendance</button>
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
        <div class="card h-100" id="manualAttnCard"><div class="card-header bg-white fw-semibold">Manual Present / Absent / OT</div>
            <div class="card-body">
                <form action="{{ route('attendance.manual') }}" method="POST">@csrf
                    <select name="employee_id" id="ma_emp" class="form-select form-select-sm select2-employee mb-1" required>
                        @foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->employee_code }} - {{ $e->full_name }}</option>@endforeach
                    </select>
                    <div class="row g-1 mb-1">
                        <div class="col-6"><input type="date" name="attendance_date" id="ma_date" value="{{ $date }}" class="form-control form-control-sm" required></div>
                        <div class="col-6">
                            <select name="status" id="ma_status" class="form-select form-select-sm" required>
                                <option value="present">Present</option>
                                <option value="absent">Absent</option>
                                <option value="late">Late</option>
                                <option value="half_day">Half Day</option>
                                <option value="leave">Leave</option>
                                <option value="weekend">Weekend</option>
                                <option value="holiday">Holiday</option>
                            </select>
                        </div>
                    </div>
                    <div class="row g-1 mb-2">
                        <div class="col-3"><label class="form-label small mb-0 text-muted">In</label><input type="time" name="in_time" id="ma_in" class="form-control form-control-sm"></div>
                        <div class="col-3"><label class="form-label small mb-0 text-muted">Out</label><input type="time" name="out_time" id="ma_out" class="form-control form-control-sm"></div>
                        <div class="col-3"><label class="form-label small mb-0 text-muted">OT (Hr)</label><input type="number" step="0.5" min="0" name="ot_hours" id="ma_ot" class="form-control form-control-sm" value="0"></div>
                        <div class="col-3"><label class="form-label small mb-0 text-muted">EOT (Hr)</label><input type="number" step="0.5" min="0" name="eot_hours" id="ma_eot" class="form-control form-control-sm" value="0"></div>
                    </div>
                    <button class="btn btn-sm btn-success w-100"><i class="fa-solid fa-check me-1"></i> Save Manual Entry</button>
                </form>
            </div>
        </div>
    </div>
    @endcompanyCan
</div>

<div class="card">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="fw-semibold">Daily Attendance Sheet ({{ $date }})</span>
            <span class="badge bg-success">Present: {{ $summary['present'] ?? 0 }}</span>
            <span class="badge bg-warning text-dark">Late: {{ $summary['late'] ?? 0 }}</span>
            <span class="badge bg-info text-dark">Weekend: {{ $summary['weekend'] ?? 0 }}</span>
            <span class="badge bg-secondary">Leave: {{ $summary['leave'] ?? 0 }}</span>
            <span class="badge bg-danger">Absent: {{ $summary['absent'] ?? 0 }}</span>
        </div>
        <div class="d-flex flex-wrap gap-1">
            <a href="{{ route('reports.view', ['report' => 'daily_present_absent', 'from_date' => $date]) }}" target="_blank" class="btn btn-sm btn-outline-dark" title="Daily Printable Report">
                <i class="fa-solid fa-print me-1"></i> Daily Report
            </a>
            <a href="{{ route('reports.view', ['report' => 'daily_attendance_summary', 'from_date' => $date]) }}" target="_blank" class="btn btn-sm btn-outline-secondary" title="Dept/Line Summary">
                <i class="fa-solid fa-table-list me-1"></i> Daily Summary
            </a>
            <a href="{{ route('reports.view', ['report' => 'continuous_present_ot', 'from_date' => \Carbon\Carbon::parse($date)->startOfMonth()->toDateString(), 'to_date' => $date]) }}" target="_blank" class="btn btn-sm btn-outline-info" title="Date-Between Continuous Report">
                <i class="fa-solid fa-calendar-week me-1"></i> Date Between
            </a>
            <a href="{{ route('attendance.job-card', ['month' => substr($date, 0, 7)]) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                <i class="fa-solid fa-address-card me-1"></i> Job Card
            </a>
        </div>
    </div>
    <div class="card-body">
        <table id="attnTable" class="table table-bordered table-striped table-sm w-100">
            <thead>
                <tr>
                    <th style="width: 45px;">SL</th>
                    <th>Code</th>
                    <th>Employee</th>
                    <th>Department</th>
                    <th>Shift</th>
                    <th>In Time</th>
                    <th>Out Time</th>
                    <th>Status</th>
                    <th>Late (m)</th>
                    <th>OT / EOT (Hr)</th>
                    <th>Source</th>
                    <th style="width: 45px;">Edit</th>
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
        $('#attnTable').DataTable({
            processing: true,
            serverSide: true,
            searchDelay: 350,
            pageLength: 25,
            lengthMenu: [15, 25, 50, 100, 250],
            ajax: "{{ route('attendance.index', ['date' => $date]) }}",
            columns: [
                { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
                { data: 'employee_code', name: 'employee_code', orderable: false },
                { data: 'employee_name', name: 'employee_name', orderable: false },
                { data: 'department_name', name: 'department_name', orderable: false, searchable: false },
                { data: 'shift_name', name: 'shift_name', orderable: false, searchable: false },
                { data: 'in_time', name: 'in_time' },
                { data: 'out_time', name: 'out_time' },
                { data: 'status', name: 'status' },
                { data: 'late_minutes', name: 'late_minutes' },
                { data: 'ot_eot', name: 'ot_eot', orderable: false, searchable: false },
                { data: 'source_badge', name: 'is_manual', searchable: false },
                { data: 'action', name: 'action', orderable: false, searchable: false }
            ]
        });

        const pDept = document.getElementById('procDept');
        const pSec = document.getElementById('procSec');
        const pLine = document.getElementById('procLine');
        pDept?.addEventListener('change', function () {
            const dId = this.value;
            Array.from(pSec?.options || []).forEach(o => { if (o.value) o.hidden = dId !== '' && o.dataset.department !== dId; });
            if (pSec?.selectedOptions[0]?.hidden) pSec.value = '';
        });
        pSec?.addEventListener('change', function () {
            const sId = this.value;
            Array.from(pLine?.options || []).forEach(o => { if (o.value) o.hidden = sId !== '' && o.dataset.section !== sId; });
            if (pLine?.selectedOptions[0]?.hidden) pLine.value = '';
        });

        document.getElementById('attnTable')?.addEventListener('click', function (e) {
            const btn = e.target.closest('.btn-edit-attn');
            if (!btn) return;
            const d = JSON.parse(btn.dataset.attn);
            const empSel = document.getElementById('ma_emp');
            if (empSel) {
                if (!empSel.querySelector(`option[value="${d.employee_id}"]`)) {
                    empSel.add(new Option(d.employee_text, d.employee_id, true, true));
                } else {
                    empSel.value = d.employee_id;
                }
                if (window.jQuery) jQuery(empSel).trigger('change');
            }
            document.getElementById('ma_date').value = d.date || '';
            document.getElementById('ma_status').value = d.status || 'present';
            document.getElementById('ma_in').value = d.in_time || '';
            document.getElementById('ma_out').value = d.out_time || '';
            document.getElementById('ma_ot').value = d.ot_hours ?? 0;
            document.getElementById('ma_eot').value = d.eot_hours ?? 0;
            document.getElementById('manualAttnCard')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        });
    });
</script>
@endpush
