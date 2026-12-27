@extends('layouts.app')

@section('title', 'Shifts, Roster, Holidays & Devices')
@section('page-title', "Shift Schedule, Roster & Biometric — {$company->name}")

@section('content')
@php $activeTab = request()->query('tab', 'tabShifts'); @endphp
<ul class="nav nav-tabs mb-3" role="tablist">
    <li class="nav-item"><button class="nav-link {{ $activeTab === 'tabShifts' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tabShifts" type="button">Shift Schedule</button></li>
    <li class="nav-item"><button class="nav-link {{ $activeTab === 'tabRoster' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tabRoster" type="button">Group / Bulk Roster Assign</button></li>
    <li class="nav-item"><button class="nav-link {{ $activeTab === 'tabHolidays' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tabHolidays" type="button">Holidays</button></li>
    <li class="nav-item"><button class="nav-link {{ $activeTab === 'tabRamadan' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tabRamadan" type="button">Ramadan / Seasonal</button></li>
    <li class="nav-item"><button class="nav-link {{ $activeTab === 'tabDevices' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tabDevices" type="button">Biometric Devices</button></li>
    <li class="nav-item"><button class="nav-link {{ $activeTab === 'tabLeaveSetting' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tabLeaveSetting" type="button">Late Deduction Rule</button></li>
</ul>

<div class="tab-content">
    <!-- Shift Schedule (Smart HRM + Garments Punch Windows) -->
    <div class="tab-pane fade {{ $activeTab === 'tabShifts' ? 'show active' : '' }}" id="tabShifts">
        <div class="row g-3">
            <div class="col-lg-5">
                <div class="card"><div class="card-header bg-white fw-semibold">Add Shift Schedule</div><div class="card-body">
                    <form action="{{ route('shifts.store') }}" method="POST">@csrf
                        <div class="row g-2 mb-2">
                            <div class="col-7"><label class="form-label small">Shift Name / Type *</label><input type="text" name="name" class="form-control form-control-sm" placeholder="e.g. Day Shift (8AM-5PM)" required></div>
                            <div class="col-5"><label class="form-label small">Code</label><input type="text" name="code" class="form-control form-control-sm" placeholder="DAY-1"></div>
                        </div>
                        <div class="row g-2 mb-2">
                            @if($company->industry_type !== \App\Models\Company::INDUSTRY_BANK)
                            <div class="{{ $company->industry_type === \App\Models\Company::INDUSTRY_GARMENTS ? 'col-12' : 'col-6' }}">
                                <label class="form-label small">Unit (Optional)</label>
                                <select name="unit_id" class="form-select form-select-sm"><option value="">-- All Units --</option>@foreach($units as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select>
                            </div>
                            @endif
                            @if($company->industry_type !== \App\Models\Company::INDUSTRY_GARMENTS)
                            <div class="{{ $company->industry_type === \App\Models\Company::INDUSTRY_BANK ? 'col-12' : 'col-6' }}">
                                <label class="form-label small">Branch (Optional)</label>
                                <select name="branch_id" class="form-select form-select-sm"><option value="">-- All Branches --</option>@foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</select>
                            </div>
                            @endif
                        </div>

                        <div class="border rounded p-2 bg-light mb-2">
                            <div class="small fw-bold text-primary mb-1">In-Punch Window</div>
                            <div class="row g-2">
                                <div class="col-6"><label class="form-label small">In Start *</label><input type="time" name="in_start" class="form-control form-control-sm" value="06:00" required></div>
                                <div class="col-6"><label class="form-label small">In Time *</label><input type="time" name="start_time" class="form-control form-control-sm" value="08:00" required></div>
                                <div class="col-6"><label class="form-label small">Late Start *</label><input type="time" name="late_start" class="form-control form-control-sm" value="08:16" required></div>
                                <div class="col-6"><label class="form-label small">In End *</label><input type="time" name="in_end" class="form-control form-control-sm" value="12:00" required></div>
                            </div>
                        </div>

                        <div class="border rounded p-2 bg-light mb-2">
                            <div class="small fw-bold text-primary mb-1">Lunch &amp; Out-Punch Window</div>
                            <div class="row g-2 mb-2">
                                <div class="col-6"><label class="form-label small">Lunch Start</label><input type="time" name="lunch_time" class="form-control form-control-sm" value="13:00"></div>
                                <div class="col-6"><label class="form-label small">Lunch Minutes</label><input type="number" name="lunch_minute" class="form-control form-control-sm" value="60"></div>
                            </div>
                            <div class="row g-2">
                                <div class="col-4"><label class="form-label small">Out Start *</label><input type="time" name="out_start" class="form-control form-control-sm" value="16:00" required></div>
                                <div class="col-4"><label class="form-label small">Out Time *</label><input type="time" name="end_time" class="form-control form-control-sm" value="17:00" required></div>
                                <div class="col-4"><label class="form-label small">Out End *</label><input type="time" name="out_end" class="form-control form-control-sm" value="23:59" required></div>
                            </div>
                        </div>

                        <div class="d-flex gap-3 mb-2">
                            <div class="form-check"><input type="checkbox" name="is_night_shift" value="1" class="form-check-input" id="nightShift"><label class="form-check-label small" for="nightShift">Night Shift</label></div>
                            <div class="form-check"><input type="checkbox" name="is_default" value="1" class="form-check-input" id="defShift"><label class="form-check-label small" for="defShift">Default Shift</label></div>
                        </div>
                        <button class="btn btn-primary btn-sm w-100">Save Shift Schedule</button>
                    </form>
                </div></div>
            </div>
            <div class="col-lg-7">
                <div class="card"><div class="card-body table-responsive">
                    <table class="table table-bordered table-sm">
                        <thead><tr><th>Shift</th><th>In Window</th><th>Late</th><th>Lunch</th><th>Out Window</th><th>Default</th><th>Actions</th></tr></thead>
                        <tbody>
                            @foreach($shifts as $s)
                                <tr>
                                    <td class="fw-semibold">{{ $s->name }}</td>
                                    <td class="small">{{ $s->in_start }} &rarr; <strong>{{ $s->start_time }}</strong> &rarr; {{ $s->in_end }}</td>
                                    <td class="small text-danger">{{ $s->late_start ?? ($s->grace_minutes.'m') }}</td>
                                    <td class="small">{{ $s->lunch_time ?? '-' }} ({{ $s->lunch_minute }}m)</td>
                                    <td class="small">{{ $s->out_start }} &rarr; <strong>{{ $s->end_time }}</strong> &rarr; {{ $s->out_end }}</td>
                                    <td>{{ $s->is_default ? 'Yes' : 'No' }}</td>
                                    <td class="text-nowrap">
                                        <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 btn-edit-shift"
                                            data-action="{{ route('shifts.update', $s) }}"
                                            data-shift='@json($s)'>
                                            <i class="fa-solid fa-pen"></i>
                                        </button>
                                        <form action="{{ route('shifts.destroy', $s) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this shift?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger py-0 px-2"><i class="fa-solid fa-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div></div>
            </div>
        </div>
    </div>

    <!-- Group / Bulk Roster Assign -->
    <div class="tab-pane fade {{ $activeTab === 'tabRoster' ? 'show active' : '' }}" id="tabRoster">
        <form action="{{ route('rosters.store') }}" method="POST">@csrf
        <div class="row g-3">
            <div class="col-md-5">
                <div class="card"><div class="card-header bg-white fw-semibold">Group / Bulk Shift Assignment</div><div class="card-body">
                        <div class="mb-2"><label class="form-label small">Primary Shift Schedule *</label>
                            <select name="shift_id" class="form-select form-select-sm" required>
                                @foreach($shifts as $s)<option value="{{ $s->id }}">{{ $s->name }} ({{ $s->start_time }} - {{ $s->end_time }})</option>@endforeach
                            </select>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-8"><label class="form-label small">Rotating Shifts (Optional, Multi-Select)</label>
                                <select name="rotation_shift_ids[]" class="form-select form-select-sm select2" multiple>
                                    @foreach($shifts as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach
                                </select>
                            </div>
                            <div class="col-4"><label class="form-label small">Rotate Every (Days)</label>
                                <input type="number" name="rotate_every_days" class="form-control form-control-sm" value="7" min="1" max="31">
                            </div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6"><label class="form-label small">From Date *</label><input type="date" name="from_date" class="form-control form-control-sm" value="{{ now()->startOfMonth()->toDateString() }}" required></div>
                            <div class="col-6"><label class="form-label small">To Date *</label><input type="date" name="to_date" class="form-control form-control-sm" value="{{ now()->endOfMonth()->toDateString() }}" required></div>
                        </div>
                        <div class="row g-2 mb-2">
                            @if($company->industry_type !== \App\Models\Company::INDUSTRY_BANK)
                            <div class="{{ $company->industry_type === \App\Models\Company::INDUSTRY_GARMENTS ? 'col-12' : 'col-6' }}"><label class="form-label small">Unit</label>
                                <select name="unit_id" id="rosterUnit" class="form-select form-select-sm roster-filter"><option value="">-- All Units --</option>@foreach($units as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select>
                            </div>
                            @endif
                            @if($company->industry_type !== \App\Models\Company::INDUSTRY_GARMENTS)
                            <div class="{{ $company->industry_type === \App\Models\Company::INDUSTRY_BANK ? 'col-12' : 'col-6' }}"><label class="form-label small">Branch</label>
                                <select name="branch_id" id="rosterBranch" class="form-select form-select-sm roster-filter"><option value="">-- All Branches --</option>@foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</select>
                            </div>
                            @endif
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6"><label class="form-label small">Department</label>
                                <select name="department_id" id="rosterDept" class="form-select form-select-sm roster-filter"><option value="">-- All --</option>@foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</select>
                            </div>
                            <div class="col-6"><label class="form-label small">Weekly Off Day</label>
                                <select name="off_weekday" class="form-select form-select-sm">
                                    <option value="">-- None --</option>
                                    <option value="5" selected>Friday</option>
                                    <option value="6">Saturday</option>
                                    <option value="0">Sunday</option>
                                </select>
                            </div>
                        </div>
                        @if($company->hasFeature('floor_line_hierarchy'))
                        <div class="row g-2 mb-2">
                            <div class="col-6"><label class="form-label small">Section</label>
                                <select name="section_id" id="rosterSec" class="form-select form-select-sm roster-filter"><option value="">-- All --</option>@foreach($sections as $sec)<option value="{{ $sec->id }}">{{ $sec->name }}</option>@endforeach</select>
                            </div>
                            <div class="col-6"><label class="form-label small">Line</label>
                                <select name="line_id" id="rosterLine" class="form-select form-select-sm roster-filter"><option value="">-- All --</option>@foreach($lines as $ln)<option value="{{ $ln->id }}">{{ $ln->name }}</option>@endforeach</select>
                            </div>
                        </div>
                        @endif
                        <div class="form-check mb-2"><input type="checkbox" name="set_as_default_shift" value="1" class="form-check-input" id="defEmpShift" checked><label class="form-check-label small" for="defEmpShift">Also update Employees' Default Shift</label></div>
                        <button type="submit" class="btn btn-primary btn-sm w-100">Assign Shift to Selected Group</button>
                </div></div>
            </div>
            <div class="col-md-7">
                <div class="card mb-3">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <span class="fw-semibold small">Select Group Employees (<span id="rosterMatchCount">0</span> found)</span>
                        <div class="d-flex gap-2 align-items-center">
                            <input type="text" id="rosterEmpSearch" class="form-control form-control-sm" placeholder="Filter list..." style="width: 150px;">
                            <button type="button" id="btnLoadRosterGroup" class="btn btn-sm btn-outline-primary py-0 px-2">Load Group</button>
                        </div>
                    </div>
                    <div class="card-body p-0" style="max-height: 240px; overflow-y: auto;">
                        <table class="table table-sm table-hover mb-0 no-datatable">
                            <thead class="table-light sticky-top">
                                <tr>
                                    <th style="width: 35px;"><input type="checkbox" id="rosterCheckAll" class="form-check-input"></th>
                                    <th>Code</th>
                                    <th>Name</th>
                                    <th>Dept / Line</th>
                                    <th>Current Shift</th>
                                </tr>
                            </thead>
                            <tbody id="rosterEmpBody">
                                <tr><td colspan="5" class="text-center text-muted small py-3">Select Unit/Dept/Line or click <strong>Load Group</strong> to pick specific employees (or leave empty to apply to all matching).</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card"><div class="card-header bg-white fw-semibold small">Recent Assigned Rosters</div><div class="card-body">
                    <table class="table table-bordered table-sm"><thead><tr><th>Date</th><th>Employee</th><th>Shift</th><th>Off Day</th></tr></thead>
                        <tbody>@foreach($rosters as $r)<tr><td>{{ $r->roster_date->format('Y-m-d') }}</td><td>{{ $r->employee?->full_name }}</td><td>{{ $r->shift?->name }}</td><td>{{ $r->is_off_day ? 'Weekend/Off' : '-' }}</td></tr>@endforeach</tbody>
                    </table>
                </div></div>
            </div>
        </div>
        </form>
    </div>

    <div class="tab-pane fade" id="tabHolidays">
        <div class="row g-3">
            <div class="col-md-4">
                <div class="card"><div class="card-header bg-white fw-semibold">Add Holiday</div><div class="card-body">
                    <form action="{{ route('holidays.store') }}" method="POST">@csrf
                        <div class="mb-2"><label class="form-label small">Title *</label><input type="text" name="title" class="form-control form-control-sm" required></div>
                        <div class="mb-2"><label class="form-label small">Date *</label><input type="date" name="holiday_date" class="form-control form-control-sm" required></div>
                        <div class="mb-3"><label class="form-label small">Type *</label>
                            <select name="type" class="form-select form-select-sm"><option value="general">General</option><option value="government">Government</option><option value="work_off">Work Off</option></select>
                        </div>
                        <button class="btn btn-primary btn-sm w-100">Save Holiday</button>
                    </form>
                </div></div>
            </div>
            <div class="col-md-8">
                <div class="card"><div class="card-body">
                    <table class="table table-bordered table-sm"><thead><tr><th>Date</th><th>Title</th><th>Type</th><th>Action</th></tr></thead>
                        <tbody>@foreach($holidays as $h)<tr><td>{{ $h->holiday_date->format('Y-m-d') }}</td><td>{{ $h->title }}</td><td>{{ ucfirst($h->type) }}</td>
                            <td><form action="{{ route('holidays.destroy', $h) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete holiday?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger py-0 px-2"><i class="fa-solid fa-trash"></i></button></form></td>
                        </tr>@endforeach</tbody>
                    </table>
                </div></div>
            </div>
        </div>
    </div>

    <div class="tab-pane fade" id="tabDevices">
        <div class="row g-3">
            <div class="col-md-4">
                <div class="card"><div class="card-header bg-white fw-semibold">Register Biometric Device</div><div class="card-body">
                    <form action="{{ route('devices.store') }}" method="POST">@csrf
                        <div class="mb-2"><label class="form-label small">Device Name *</label><input type="text" name="name" class="form-control form-control-sm" required></div>
                        <div class="mb-2"><label class="form-label small">Serial Number *</label><input type="text" name="serial_number" class="form-control form-control-sm" required></div>
                        <div class="mb-2"><label class="form-label small">IP Address</label><input type="text" name="ip_address" class="form-control form-control-sm"></div>
                        <div class="mb-3"><label class="form-label small">Protocol</label>
                            <select name="protocol" class="form-select form-select-sm"><option value="zkteco_adms">ZKTeco ADMS (/iclock)</option><option value="zkteco_tcp">ZKTeco TCP</option><option value="file_import">File Import</option></select>
                        </div>
                        <button class="btn btn-primary btn-sm w-100">Register Device</button>
                    </form>
                </div></div>
            </div>
            <div class="col-md-8">
                <div class="card"><div class="card-body">
                    <table class="table table-bordered table-sm"><thead><tr><th>Name</th><th>Serial</th><th>Protocol</th><th>Last Sync</th><th>Action</th></tr></thead>
                        <tbody>@foreach($devices as $d)<tr><td>{{ $d->name }}</td><td><code>{{ $d->serial_number }}</code></td><td>{{ $d->protocol }}</td><td>{{ $d->last_sync_at?->diffForHumans() ?? 'Never' }}</td>
                            <td><form action="{{ route('devices.destroy', $d) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete device?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger py-0 px-2"><i class="fa-solid fa-trash"></i></button></form></td>
                        </tr>@endforeach</tbody>
                    </table>
                </div></div>
            </div>
        </div>
    </div>

    <!-- Ramadan / Seasonal Schedule -->
    <div class="tab-pane fade" id="tabRamadan">
        <div class="row g-3">
            <div class="col-md-5">
                <div class="card"><div class="card-header bg-white fw-semibold">Add Ramadan / Seasonal Schedule</div><div class="card-body">
                    <p class="small text-muted">Automatically overrides normal shifts between From &amp; To dates, then reverts automatically when ended.</p>
                    <form action="{{ route('ramadan.store') }}" method="POST">@csrf
                        <div class="mb-2"><label class="form-label small">Title *</label><input type="text" name="title" class="form-control form-control-sm" placeholder="e.g. Ramadan 2027" required></div>
                        <div class="mb-2"><label class="form-label small">Ramadan Shift Schedule *</label>
                            <select name="shift_id" class="form-select form-select-sm" required>
                                @foreach($shifts as $s)<option value="{{ $s->id }}">{{ $s->name }} ({{ $s->start_time }} - {{ $s->end_time }})</option>@endforeach
                            </select>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6"><label class="form-label small">From Date *</label><input type="date" name="from_date" class="form-control form-control-sm" required></div>
                            <div class="col-6"><label class="form-label small">To Date *</label><input type="date" name="to_date" class="form-control form-control-sm" required></div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6"><label class="form-label small">Unit (Optional)</label>
                                <select name="unit_id" class="form-select form-select-sm"><option value="">-- All Units --</option>@foreach($units as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select>
                            </div>
                            <div class="col-6"><label class="form-label small">Iftar Break (Min)</label>
                                <input type="number" name="iftar_break_minutes" class="form-control form-control-sm" value="30">
                            </div>
                        </div>
                        <div class="form-check mb-2"><input type="checkbox" name="override_roster" value="1" class="form-check-input" id="ovRoster" checked><label class="form-check-label small" for="ovRoster">Override existing rosters during this period</label></div>
                        <button class="btn btn-primary btn-sm w-100">Save Seasonal Schedule</button>
                    </form>
                </div></div>
            </div>
            <div class="col-md-7">
                <div class="card"><div class="card-body">
                    <table class="table table-bordered table-sm">
                        <thead><tr><th>Title</th><th>Period</th><th>Shift</th><th>Iftar</th><th>Action</th></tr></thead>
                        <tbody>@foreach($ramadanSchedules as $rs)
                            <tr>
                                <td class="fw-semibold">{{ $rs->title }}</td>
                                <td class="small">{{ $rs->from_date->format('Y-m-d') }} &rarr; {{ $rs->to_date->format('Y-m-d') }}</td>
                                <td>{{ $rs->shift?->name }}</td>
                                <td>{{ $rs->iftar_break_minutes }}m</td>
                                <td><form action="{{ route('ramadan.destroy', $rs) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger py-0 px-2"><i class="fa-solid fa-trash"></i></button></form></td>
                            </tr>
                        @endforeach</tbody>
                    </table>
                </div></div>
            </div>
        </div>
    </div>

    <!-- Late-to-Leave Deduction Rule -->
    <div class="tab-pane fade" id="tabLeaveSetting">
        <div class="card" style="max-width: 520px;"><div class="card-header bg-white fw-semibold">Late Attendance Deduction Rule</div>
            <div class="card-body">
                <form action="{{ route('leave-settings.store') }}" method="POST">@csrf
                    <div class="mb-2"><label class="form-label small">Late Days Threshold (e.g. 3 Lates = 1 Day) *</label>
                        <input type="number" name="late_days_threshold" class="form-control form-control-sm" value="{{ $leaveSetting?->late_days_threshold ?? 3 }}" required>
                    </div>
                    <div class="mb-2"><label class="form-label small">Deduct Days *</label>
                        <input type="number" step="0.25" name="deduct_days" class="form-control form-control-sm" value="{{ $leaveSetting?->deduct_days ?? 1 }}" required>
                    </div>
                    <div class="mb-3"><label class="form-label small">Deduct From *</label>
                        <select name="deduct_from" class="form-select form-select-sm">
                            <option value="leave" @selected($leaveSetting?->deduct_from === 'leave')>Leave Balance</option>
                            <option value="salary" @selected($leaveSetting?->deduct_from === 'salary')>Salary (Absent Equivalent)</option>
                        </select>
                    </div>
                    <button class="btn btn-primary btn-sm">Save Rule</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Edit Shift Modal -->
<div class="modal fade" id="editShiftModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form id="editShiftForm" method="POST">
                @csrf @method('PUT')
                <div class="modal-header">
                    <h6 class="modal-title fw-semibold">Edit Shift Schedule</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-2 mb-2">
                        <div class="col-6"><label class="form-label small">Shift Name *</label><input type="text" name="name" id="es_name" class="form-control form-control-sm" required></div>
                        <div class="col-6"><label class="form-label small">Code</label><input type="text" name="code" id="es_code" class="form-control form-control-sm"></div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-3"><label class="form-label small">In Start *</label><input type="time" name="in_start" id="es_in_start" class="form-control form-control-sm" required></div>
                        <div class="col-3"><label class="form-label small">In Time *</label><input type="time" name="start_time" id="es_start_time" class="form-control form-control-sm" required></div>
                        <div class="col-3"><label class="form-label small">Late Start *</label><input type="time" name="late_start" id="es_late_start" class="form-control form-control-sm" required></div>
                        <div class="col-3"><label class="form-label small">In End *</label><input type="time" name="in_end" id="es_in_end" class="form-control form-control-sm" required></div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-4"><label class="form-label small">Lunch Time</label><input type="time" name="lunch_time" id="es_lunch_time" class="form-control form-control-sm"></div>
                        <div class="col-4"><label class="form-label small">Lunch Min</label><input type="number" name="lunch_minute" id="es_lunch_minute" class="form-control form-control-sm"></div>
                        <div class="col-4 d-flex align-items-end gap-3">
                            <div class="form-check"><input type="checkbox" name="is_default" value="1" class="form-check-input" id="es_is_default"><label class="form-check-label small" for="es_is_default">Default</label></div>
                            <div class="form-check"><input type="checkbox" name="is_night_shift" value="1" class="form-check-input" id="es_is_night"><label class="form-check-label small" for="es_is_night">Night</label></div>
                        </div>
                    </div>
                    <div class="row g-2">
                        <div class="col-4"><label class="form-label small">Out Start *</label><input type="time" name="out_start" id="es_out_start" class="form-control form-control-sm" required></div>
                        <div class="col-4"><label class="form-label small">Out Time *</label><input type="time" name="end_time" id="es_end_time" class="form-control form-control-sm" required></div>
                        <div class="col-4"><label class="form-label small">Out End *</label><input type="time" name="out_end" id="es_out_end" class="form-control form-control-sm" required></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-sm btn-primary">Update Shift</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.btn-edit-shift').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const s = JSON.parse(this.dataset.shift);
                const trimTime = (t) => t ? t.substring(0, 5) : '';
                document.getElementById('editShiftForm').action = this.dataset.action;
                document.getElementById('es_name').value = s.name || '';
                document.getElementById('es_code').value = s.code || '';
                document.getElementById('es_in_start').value = trimTime(s.in_start);
                document.getElementById('es_start_time').value = trimTime(s.start_time);
                document.getElementById('es_late_start').value = trimTime(s.late_start);
                document.getElementById('es_in_end').value = trimTime(s.in_end);
                document.getElementById('es_lunch_time').value = trimTime(s.lunch_time);
                document.getElementById('es_lunch_minute').value = s.lunch_minute ?? 60;
                document.getElementById('es_out_start').value = trimTime(s.out_start);
                document.getElementById('es_end_time').value = trimTime(s.end_time);
                document.getElementById('es_out_end').value = trimTime(s.out_end);
                document.getElementById('es_is_default').checked = !!s.is_default;
                document.getElementById('es_is_night').checked = !!s.is_night_shift;
                new bootstrap.Modal(document.getElementById('editShiftModal')).show();
            });
        });

        const loadBtn = document.getElementById('btnLoadRosterGroup');
        const rosterBody = document.getElementById('rosterEmpBody');
        const matchCount = document.getElementById('rosterMatchCount');
        const checkAll = document.getElementById('rosterCheckAll');
        const searchInput = document.getElementById('rosterEmpSearch');

        async function loadRosterGroup() {
            if (!rosterBody) return;
            const params = new URLSearchParams({
                unit_id: document.getElementById('rosterUnit')?.value || '',
                branch_id: document.getElementById('rosterBranch')?.value || '',
                department_id: document.getElementById('rosterDept')?.value || '',
                section_id: document.getElementById('rosterSec')?.value || '',
                line_id: document.getElementById('rosterLine')?.value || '',
            });
            rosterBody.innerHTML = '<tr><td colspan="5" class="text-center text-muted small py-2">Loading employees...</td></tr>';
            const res = await fetch("{{ route('shifts.filter-employees') }}?" + params.toString());
            const list = await res.json();
            matchCount.textContent = list.length;
            if (!list.length) {
                rosterBody.innerHTML = '<tr><td colspan="5" class="text-center text-muted small py-2">No matching active employees found.</td></tr>';
                return;
            }
            rosterBody.innerHTML = list.map(e => `
                <tr class="roster-emp-row">
                    <td><input type="checkbox" name="employee_ids[]" value="${e.id}" class="form-check-input roster-emp-chk" checked></td>
                    <td><code>${e.code}</code></td>
                    <td class="small fw-semibold">${e.name}</td>
                    <td class="small">${e.dept} / ${e.line}</td>
                    <td class="small"><span class="badge bg-light text-dark border">${e.shift}</span></td>
                </tr>
            `).join('');
            if (checkAll) checkAll.checked = true;
        }

        if (loadBtn) loadBtn.addEventListener('click', loadRosterGroup);
        document.querySelectorAll('.roster-filter').forEach(el => el.addEventListener('change', loadRosterGroup));

        if (checkAll) {
            checkAll.addEventListener('change', function () {
                document.querySelectorAll('.roster-emp-chk').forEach(chk => {
                    if (chk.closest('tr').style.display !== 'none') chk.checked = this.checked;
                });
            });
        }

        if (searchInput) {
            searchInput.addEventListener('input', function () {
                const q = this.value.toLowerCase().trim();
                document.querySelectorAll('.roster-emp-row').forEach(tr => {
                    tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
                });
            });
        }
    });
</script>
@endpush
