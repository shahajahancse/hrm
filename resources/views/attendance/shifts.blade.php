@extends('layouts.app')

@section('title', 'Shifts, Roster, Holidays & Devices')
@section('page-title', "Shift Schedule, Roster & Biometric — {$company->name}")

@section('content')
@php $activeTab = request()->query('tab', 'tabShifts'); @endphp
<ul class="nav nav-tabs mb-3" role="tablist">
    <li class="nav-item"><button class="nav-link {{ $activeTab === 'tabShifts' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tabShifts" type="button">Shift Management</button></li>
    <li class="nav-item"><button class="nav-link {{ $activeTab === 'tabSchedules' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tabSchedules" type="button">Shift Schedule</button></li>
    <li class="nav-item"><button class="nav-link {{ $activeTab === 'tabRoster' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tabRoster" type="button">Shift Change</button></li>
    <li class="nav-item"><button class="nav-link {{ $activeTab === 'tabRosterShift' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tabRosterShift" type="button">Roster Shift</button></li>
    <li class="nav-item"><button class="nav-link {{ $activeTab === 'tabHolidays' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tabHolidays" type="button">Holidays</button></li>
    <li class="nav-item"><button class="nav-link {{ $activeTab === 'tabDevices' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tabDevices" type="button">Biometric Devices</button></li>
    <li class="nav-item"><button class="nav-link {{ $activeTab === 'tabLeaveSetting' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tabLeaveSetting" type="button">Late Deduction Rule</button></li>
</ul>

<div class="tab-content">
    <!-- 1. Shift Management (Shift / Group -> Assigned Schedule) -->
    <div class="tab-pane fade {{ $activeTab === 'tabShifts' ? 'show active' : '' }}" id="tabShifts">
        <div class="row g-3">
            <div class="col-lg-4">
                <div class="card"><div class="card-header bg-white fw-semibold">Add Shift / Group</div><div class="card-body">
                    <form action="{{ route('shifts.store') }}" method="POST">@csrf
                        <div class="row g-2 mb-2">
                            <div class="col-8"><label class="form-label small">Shift Name / Group *</label><input type="text" name="name" class="form-control form-control-sm" placeholder="e.g. General Shift" required></div>
                            <div class="col-4"><label class="form-label small">Code</label><input type="text" name="code" class="form-control form-control-sm" placeholder="GEN-1"></div>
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

                        <div class="mb-2">
                            <label class="form-label small">Schedule (Shift Type) *</label>
                            <select name="shift_schedule_id" class="form-select form-select-sm" required>
                                <option value="">-- Select Schedule --</option>
                                @foreach($schedules as $sch)
                                    <option value="{{ $sch->id }}">{{ $sch->name }} ({{ substr($sch->in_time, 0, 5) }} - {{ substr($sch->out_time, 0, 5) }})</option>
                                @endforeach
                            </select>
                            <div class="form-text small">Create or edit time rules in the <strong>Shift Schedule</strong> tab.</div>
                        </div>

                        <div class="form-check mb-3">
                            <input type="checkbox" name="is_default" value="1" class="form-check-input" id="defShift">
                            <label class="form-check-label small" for="defShift">Default Shift</label>
                        </div>
                        <button class="btn btn-primary btn-sm w-100">Save Shift</button>
                    </form>
                </div></div>
            </div>
            <div class="col-lg-8">
                <div class="card"><div class="card-header bg-white fw-semibold">Shift Management List</div><div class="card-body table-responsive">
                    <table class="table table-bordered table-sm">
                        <thead><tr><th>Shift Name</th><th>Unit / Branch</th><th>Schedule (Shift Type)</th><th>In &rarr; Out</th><th>Late</th><th>Default</th><th>Actions</th></tr></thead>
                        <tbody>
                            @foreach($shifts as $s)
                                <tr>
                                    <td class="fw-semibold">{{ $s->name }}</td>
                                    <td class="small">{{ $s->unit?->name ?? $s->branch?->name ?? 'All' }}</td>
                                    <td class="small"><span class="badge bg-info text-dark">{{ $s->schedule?->name ?? 'Custom' }}</span></td>
                                    <td class="small">{{ substr($s->start_time, 0, 5) }} &rarr; {{ substr($s->end_time, 0, 5) }}</td>
                                    <td class="small text-danger">{{ $s->late_start ? substr($s->late_start, 0, 5) : ($s->grace_minutes.'m') }}</td>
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

    <!-- 2. Shift Schedule (Full Garments & Smart HRM Time Rules) -->
    <div class="tab-pane fade {{ $activeTab === 'tabSchedules' ? 'show active' : '' }}" id="tabSchedules">
        <div class="card mb-3">
            <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
                <span>Add Shift Schedule (Time Rules)</span>
                <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#addScheduleCollapse">+ Add Schedule</button>
            </div>
            <div class="collapse {{ $schedules->isEmpty() ? 'show' : '' }}" id="addScheduleCollapse">
                <div class="card-body">
                    <form action="{{ route('shift-schedules.store') }}" method="POST">@csrf
                        <div class="row g-2 mb-2">
                            <div class="col-md-4"><label class="form-label small">Schedule Name (Shift Type) *</label><input type="text" name="name" class="form-control form-control-sm" placeholder="e.g. General Day Schedule" required></div>
                            @if($company->industry_type !== \App\Models\Company::INDUSTRY_BANK)
                            <div class="col-md-4"><label class="form-label small">Unit (Optional)</label><select name="unit_id" class="form-select form-select-sm"><option value="">-- All Units --</option>@foreach($units as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select></div>
                            @endif
                            @if($company->industry_type !== \App\Models\Company::INDUSTRY_GARMENTS)
                            <div class="col-md-4"><label class="form-label small">Branch (Optional)</label><select name="branch_id" class="form-select form-select-sm"><option value="">-- All Branches --</option>@foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</select></div>
                            @endif
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-md-3"><label class="form-label small">IN Start *</label><input type="time" name="in_start" class="form-control form-control-sm" value="06:00" required></div>
                            <div class="col-md-3"><label class="form-label small">IN Time *</label><input type="time" name="in_time" class="form-control form-control-sm" value="08:00" required></div>
                            <div class="col-md-3"><label class="form-label small">Late Start *</label><input type="time" name="late_start" class="form-control form-control-sm" value="08:16" required></div>
                            <div class="col-md-3"><label class="form-label small">IN End *</label><input type="time" name="in_end" class="form-control form-control-sm" value="12:00" required></div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-md-3"><label class="form-label small">OUT Start *</label><input type="time" name="out_start" class="form-control form-control-sm" value="16:00" required></div>
                            <div class="col-md-3"><label class="form-label small">OUT Time *</label><input type="time" name="out_time" class="form-control form-control-sm" value="17:00" required></div>
                            <div class="col-md-3"><label class="form-label small">OUT End *</label><input type="time" name="out_end" class="form-control form-control-sm" value="23:59" required></div>
                            <div class="col-md-3"><label class="form-label small">OT Start</label><input type="time" name="ot_start" class="form-control form-control-sm" value="17:00"></div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-md-3"><label class="form-label small">OT Min</label><input type="number" name="ot_minute" class="form-control form-control-sm" value="0"></div>
                            <div class="col-md-3"><label class="form-label small">1 Hr OT Time</label><input type="time" name="one_hour_ot_time" class="form-control form-control-sm"></div>
                            <div class="col-md-3"><label class="form-label small">2 Hr OT Time</label><input type="time" name="two_hour_ot_time" class="form-control form-control-sm"></div>
                            <div class="col-md-3"><label class="form-label small">Random Min (Compliance)</label><input type="number" name="random_minute" class="form-control form-control-sm" value="0"></div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-md-2"><label class="form-label small">Lunch Start</label><input type="time" name="lunch_start" class="form-control form-control-sm" value="13:00"></div>
                            <div class="col-md-2"><label class="form-label small">Lunch Min</label><input type="number" name="lunch_minute" class="form-control form-control-sm" value="60"></div>
                            <div class="col-md-2"><label class="form-label small">Tiffin / Iftar Break</label><input type="time" name="tiffin_break" class="form-control form-control-sm"></div>
                            <div class="col-md-2"><label class="form-label small">Tiffin / Iftar Min</label><input type="number" name="tiffin_minute" class="form-control form-control-sm" value="0"></div>
                            <div class="col-md-2"><label class="form-label small">Tiffin 2 / Sehri</label><input type="time" name="tiffin_break_2" class="form-control form-control-sm"></div>
                            <div class="col-md-2"><label class="form-label small">Tiffin 2 / Sehri Min</label><input type="number" name="tiffin_minute_2" class="form-control form-control-sm" value="0"></div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-2">
                            <div class="form-check"><input type="checkbox" name="is_night_shift" value="1" class="form-check-input" id="schNight"><label class="form-check-label small" for="schNight">Night Shift</label></div>
                            <button class="btn btn-primary btn-sm px-4">Create Schedule</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="card"><div class="card-header bg-white fw-semibold">Shift Schedule List</div><div class="card-body table-responsive">
            <table class="table table-bordered table-sm align-middle">
                <thead><tr><th>SL</th><th>Schedule Name</th><th>Unit / Branch</th><th>IN Window</th><th>Late</th><th>OUT Window</th><th>OT Start / Min</th><th>Lunch</th><th>Tiffin</th><th>Actions</th></tr></thead>
                <tbody>
                    @foreach($schedules as $idx => $sch)
                        <tr>
                            <td>{{ $idx + 1 }}</td>
                            <td class="fw-semibold">{{ $sch->name }} @if($sch->is_night_shift)<span class="badge bg-dark">Night</span>@endif</td>
                            <td class="small">{{ $sch->unit?->name ?? $sch->branch?->name ?? 'All' }}</td>
                            <td class="small">{{ substr($sch->in_start,0,5) }} &rarr; <strong>{{ substr($sch->in_time,0,5) }}</strong> &rarr; {{ substr($sch->in_end,0,5) }}</td>
                            <td class="small text-danger">{{ substr($sch->late_start ?? '',0,5) }}</td>
                            <td class="small">{{ substr($sch->out_start,0,5) }} &rarr; <strong>{{ substr($sch->out_time,0,5) }}</strong> &rarr; {{ substr($sch->out_end,0,5) }}</td>
                            <td class="small">{{ $sch->ot_start ? substr($sch->ot_start,0,5) : '-' }} ({{ $sch->ot_minute }}m)</td>
                            <td class="small">{{ $sch->lunch_start ? substr($sch->lunch_start,0,5) : '-' }} ({{ $sch->lunch_minute }}m)</td>
                            <td class="small">{{ $sch->tiffin_break ? substr($sch->tiffin_break,0,5).' ('.$sch->tiffin_minute.'m)' : '-' }}</td>
                            <td class="text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 btn-edit-schedule"
                                    data-action="{{ route('shift-schedules.update', $sch) }}"
                                    data-schedule='@json($sch)'>
                                    <i class="fa-solid fa-pen"></i>
                                </button>
                                <form action="{{ route('shift-schedules.destroy', $sch) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this schedule?')">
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

    <!-- 3. Shift Change (Simple 1-click Group Shift Assignment) -->
    <div class="tab-pane fade {{ $activeTab === 'tabRoster' ? 'show active' : '' }}" id="tabRoster">
        <form action="{{ route('rosters.store') }}" method="POST">@csrf
        <input type="hidden" name="set_as_default_shift" value="1">
        <div class="row g-3">
            <div class="col-md-4">
                <div class="card"><div class="card-header bg-white fw-semibold">Shift &amp; Off-Day Change</div><div class="card-body">
                        <div class="border rounded p-2 bg-light mb-2">
                            <div class="small fw-bold text-primary mb-1">1. New Shift / Off Day</div>
                            <div class="mb-2"><label class="form-label small mb-0">New Shift / Group</label>
                                <select name="shift_id" class="form-select form-select-sm">
                                    <option value="">-- Keep Current Shift --</option>
                                    @foreach($shifts as $s)<option value="{{ $s->id }}">{{ $s->name }} ({{ substr($s->start_time,0,5) }} - {{ substr($s->end_time,0,5) }})</option>@endforeach
                                </select>
                            </div>
                            <div><label class="form-label small mb-0">New Weekly Off Day</label>
                                <select name="weekly_off_day" class="form-select form-select-sm">
                                    <option value="">-- Keep Current Off Day --</option>
                                    @foreach(['Fri' => 'Friday', 'Sat' => 'Saturday', 'Sun' => 'Sunday', 'Mon' => 'Monday', 'Tue' => 'Tuesday', 'Wed' => 'Wednesday', 'Thu' => 'Thursday'] as $k => $lbl)
                                        <option value="{{ $k }}">{{ $lbl }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="small fw-bold text-secondary mb-1">2. Select Target Employee / Group</div>
                        <div class="mb-2"><label class="form-label small mb-0">Single Employee</label>
                            <select name="employee_id" id="rosterSingleEmp" class="form-select form-select-sm select2-employee">
                                <option value="">-- Search employee by code or name --</option>
                            </select>
                        </div>
                        <div class="mb-2"><label class="form-label small mb-0">Filter by Current Shift</label>
                            <select name="from_shift_id" id="rosterFromShift" class="form-select form-select-sm roster-filter">
                                <option value="">-- All Current Shifts --</option>
                                @foreach($shifts as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach
                            </select>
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
                        <div class="mb-2"><label class="form-label small">Department</label>
                            <select name="department_id" id="rosterDept" class="form-select form-select-sm roster-filter"><option value="">-- All Departments --</option>@foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</select>
                        </div>
                        @if($company->hasFeature('floor_line_hierarchy'))
                        <div class="row g-2 mb-3">
                            <div class="col-6"><label class="form-label small">Section</label>
                                <select name="section_id" id="rosterSec" class="form-select form-select-sm roster-filter"><option value="">-- All --</option>@foreach($sections as $sec)<option value="{{ $sec->id }}" data-department="{{ $sec->department_id }}">{{ $sec->name }}</option>@endforeach</select>
                            </div>
                            <div class="col-6"><label class="form-label small">Line</label>
                                <select name="line_id" id="rosterLine" class="form-select form-select-sm roster-filter"><option value="">-- All --</option>@foreach($lines as $ln)<option value="{{ $ln->id }}" data-section="{{ $ln->section_id }}">{{ $ln->name }}</option>@endforeach</select>
                            </div>
                        </div>
                        @endif

                        <button type="submit" id="btnAssignShift" class="btn btn-primary btn-sm w-100">Update Shift / Off Day</button>
                </div></div>
            </div>
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <span class="fw-semibold small">Select Employees (<span id="rosterMatchCount">0</span> found)</span>
                        <div class="d-flex gap-2 align-items-center">
                            <input type="text" id="rosterEmpSearch" class="form-control form-control-sm" placeholder="Filter list..." style="width: 160px;">
                            <button type="button" id="btnLoadRosterGroup" class="btn btn-sm btn-outline-primary py-0 px-2">Load Group</button>
                        </div>
                    </div>
                    <div class="card-body p-0" style="max-height: 360px; overflow-y: auto;">
                        <table class="table table-sm table-hover mb-0 no-datatable">
                            <thead class="table-light sticky-top">
                                <tr>
                                    <th style="width: 35px;"><input type="checkbox" id="rosterCheckAll" class="form-check-input"></th>
                                    <th>Code</th>
                                    <th>Name</th>
                                    <th>Dept / Line</th>
                                    <th>Current Shift / Off</th>
                                </tr>
                            </thead>
                            <tbody id="rosterEmpBody">
                                <tr><td colspan="5" class="text-center text-muted small py-3">Select Unit/Dept/Line or click <strong>Load Group</strong> to pick specific employees (or leave empty to apply to all matching).</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        </form>
    </div>

    <!-- 4. Roster Shift (Garments Style: Roster Name + Dates + Duration + Shift Types + Assign) -->
    <div class="tab-pane fade {{ $activeTab === 'tabRosterShift' ? 'show active' : '' }}" id="tabRosterShift">
        <div class="row g-3">
            <div class="col-md-5">
                <div class="card"><div class="card-header bg-white fw-semibold">Add &amp; Assign Roster Shift</div><div class="card-body">
                    <form action="{{ route('rosters.store') }}" method="POST">@csrf
                        <div class="mb-2"><label class="form-label small">Roster Shift Name *</label><input type="text" name="roster_name" class="form-control form-control-sm" placeholder="e.g. Sewing Weekly Roster" required></div>
                        <div class="row g-2 mb-2">
                            <div class="col-4"><label class="form-label small">Start Date *</label><input type="date" name="from_date" class="form-control form-control-sm" value="{{ now()->toDateString() }}" required></div>
                            <div class="col-4"><label class="form-label small">End Date *</label><input type="date" name="to_date" class="form-control form-control-sm" value="{{ now()->addDays(13)->toDateString() }}" required></div>
                            <div class="col-4"><label class="form-label small">Duration (Days) *</label><input type="number" name="rotate_every_days" class="form-control form-control-sm" value="7" min="1" max="31" required></div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small">Shift Types (Rotation Order) *</label>
                            <select name="rotation_shift_ids[]" class="form-select form-select-sm select2" multiple required>
                                @foreach($shifts as $s)<option value="{{ $s->id }}">{{ $s->name }} ({{ substr($s->start_time,0,5) }} - {{ substr($s->end_time,0,5) }})</option>@endforeach
                            </select>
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
                        <div class="mb-2">
                            <label class="form-label small">Specific Employees (Optional)</label>
                            <select name="employee_ids[]" class="form-select form-select-sm select2-employee" multiple></select>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm w-100 mt-1">Assign Roster Shift</button>
                    </form>
                </div></div>
            </div>
            <div class="col-md-7">
                <div class="card"><div class="card-header bg-white fw-semibold small">Roster Shift List</div><div class="card-body table-responsive">
                    <table class="table table-bordered table-sm align-middle">
                        <thead><tr><th>Roster Name</th><th>Start Date</th><th>End Date</th><th>Duration</th><th>Employees</th><th>Action</th></tr></thead>
                        <tbody>
                            @foreach($rosterGroups as $rg)
                                <tr>
                                    <td class="small fw-semibold">{{ $rg->group_name }}</td>
                                    <td class="small">{{ $rg->start_date }}</td>
                                    <td class="small">{{ $rg->end_date }}</td>
                                    <td class="small">{{ $rg->duration_days }}d</td>
                                    <td class="small"><span class="badge bg-info text-dark">{{ $rg->emp_count }}</span></td>
                                    <td>
                                        <form action="{{ route('rosters.destroy-group') }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this roster group?')">
                                            @csrf @method('DELETE')
                                            <input type="hidden" name="group_name" value="{{ $rg->group_name }}">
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
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="editShiftForm" method="POST">
                @csrf @method('PUT')
                <div class="modal-header">
                    <h6 class="modal-title fw-semibold">Edit Shift / Group</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-2 mb-2">
                        <div class="col-8"><label class="form-label small">Shift Name / Group *</label><input type="text" name="name" id="es_name" class="form-control form-control-sm" required></div>
                        <div class="col-4"><label class="form-label small">Code</label><input type="text" name="code" id="es_code" class="form-control form-control-sm"></div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Assigned Schedule (Shift Type) *</label>
                        <select name="shift_schedule_id" id="es_schedule_id" class="form-select form-select-sm" required>
                            <option value="">-- Select Schedule --</option>
                            @foreach($schedules as $sch)
                                <option value="{{ $sch->id }}">{{ $sch->name }} ({{ substr($sch->in_time, 0, 5) }} - {{ substr($sch->out_time, 0, 5) }})</option>
                            @endforeach
                        </select>
                        <div class="form-text small">Changing the schedule updates timing for all employees in this shift group.</div>
                    </div>
                    <div class="row g-2 mb-2">
                        @if($company->industry_type !== \App\Models\Company::INDUSTRY_BANK)
                        <div class="{{ $company->industry_type === \App\Models\Company::INDUSTRY_GARMENTS ? 'col-12' : 'col-6' }}">
                            <label class="form-label small">Unit (Optional)</label>
                            <select name="unit_id" id="es_unit_id" class="form-select form-select-sm"><option value="">-- All Units --</option>@foreach($units as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select>
                        </div>
                        @endif
                        @if($company->industry_type !== \App\Models\Company::INDUSTRY_GARMENTS)
                        <div class="{{ $company->industry_type === \App\Models\Company::INDUSTRY_BANK ? 'col-12' : 'col-6' }}">
                            <label class="form-label small">Branch (Optional)</label>
                            <select name="branch_id" id="es_branch_id" class="form-select form-select-sm"><option value="">-- All Branches --</option>@foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</select>
                        </div>
                        @endif
                    </div>
                    <div class="form-check">
                        <input type="checkbox" name="is_default" value="1" class="form-check-input" id="es_is_default">
                        <label class="form-check-label small" for="es_is_default">Default Shift</label>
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

<!-- Edit Shift Schedule Modal -->
<div class="modal fade" id="editScheduleModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form id="editScheduleForm" method="POST">
                @csrf @method('PUT')
                <div class="modal-header">
                    <h6 class="modal-title fw-semibold">Edit Shift Schedule (Syncs to Linked Shifts)</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2"><label class="form-label small">Schedule Name (Shift Type) *</label><input type="text" name="name" id="esch_name" class="form-control form-control-sm" required></div>
                    <div class="row g-2 mb-2">
                        <div class="col-3"><label class="form-label small">IN Start *</label><input type="time" name="in_start" id="esch_in_start" class="form-control form-control-sm" required></div>
                        <div class="col-3"><label class="form-label small">IN Time *</label><input type="time" name="in_time" id="esch_in_time" class="form-control form-control-sm" required></div>
                        <div class="col-3"><label class="form-label small">Late Start *</label><input type="time" name="late_start" id="esch_late_start" class="form-control form-control-sm" required></div>
                        <div class="col-3"><label class="form-label small">IN End *</label><input type="time" name="in_end" id="esch_in_end" class="form-control form-control-sm" required></div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-3"><label class="form-label small">OUT Start *</label><input type="time" name="out_start" id="esch_out_start" class="form-control form-control-sm" required></div>
                        <div class="col-3"><label class="form-label small">OUT Time *</label><input type="time" name="out_time" id="esch_out_time" class="form-control form-control-sm" required></div>
                        <div class="col-3"><label class="form-label small">OUT End *</label><input type="time" name="out_end" id="esch_out_end" class="form-control form-control-sm" required></div>
                        <div class="col-3"><label class="form-label small">OT Start</label><input type="time" name="ot_start" id="esch_ot_start" class="form-control form-control-sm"></div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-2"><label class="form-label small">OT Min</label><input type="number" name="ot_minute" id="esch_ot_minute" class="form-control form-control-sm"></div>
                        <div class="col-2"><label class="form-label small">Lunch Start</label><input type="time" name="lunch_start" id="esch_lunch_start" class="form-control form-control-sm"></div>
                        <div class="col-2"><label class="form-label small">Lunch Min</label><input type="number" name="lunch_minute" id="esch_lunch_minute" class="form-control form-control-sm"></div>
                        <div class="col-3"><label class="form-label small">Tiffin / Iftar Break</label><input type="time" name="tiffin_break" id="esch_tiffin_break" class="form-control form-control-sm"></div>
                        <div class="col-3"><label class="form-label small">Tiffin / Iftar Min</label><input type="number" name="tiffin_minute" id="esch_tiffin_minute" class="form-control form-control-sm"></div>
                    </div>
                    <div class="row g-2 align-items-center">
                        <div class="col-12">
                            <div class="form-check mt-2"><input type="checkbox" name="is_night_shift" value="1" class="form-check-input" id="esch_is_night"><label class="form-check-label small" for="esch_is_night">Night Shift</label></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-sm btn-primary">Update &amp; Sync Shifts</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const trimTime = (t) => t ? t.substring(0, 5) : '';

        document.querySelectorAll('.btn-edit-shift').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const s = JSON.parse(this.dataset.shift);
                document.getElementById('editShiftForm').action = this.dataset.action;
                document.getElementById('es_name').value = s.name || '';
                document.getElementById('es_code').value = s.code || '';
                document.getElementById('es_schedule_id').value = s.shift_schedule_id || '';
                if (document.getElementById('es_unit_id')) document.getElementById('es_unit_id').value = s.unit_id || '';
                if (document.getElementById('es_branch_id')) document.getElementById('es_branch_id').value = s.branch_id || '';
                document.getElementById('es_is_default').checked = !!s.is_default;
                new bootstrap.Modal(document.getElementById('editShiftModal')).show();
            });
        });

        document.querySelectorAll('.btn-edit-schedule').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const sch = JSON.parse(this.dataset.schedule);
                document.getElementById('editScheduleForm').action = this.dataset.action;
                document.getElementById('esch_name').value = sch.name || '';
                document.getElementById('esch_in_start').value = trimTime(sch.in_start);
                document.getElementById('esch_in_time').value = trimTime(sch.in_time);
                document.getElementById('esch_late_start').value = trimTime(sch.late_start);
                document.getElementById('esch_in_end').value = trimTime(sch.in_end);
                document.getElementById('esch_out_start').value = trimTime(sch.out_start);
                document.getElementById('esch_out_time').value = trimTime(sch.out_time);
                document.getElementById('esch_out_end').value = trimTime(sch.out_end);
                document.getElementById('esch_ot_start').value = trimTime(sch.ot_start);
                document.getElementById('esch_ot_minute').value = sch.ot_minute ?? 0;
                document.getElementById('esch_lunch_start').value = trimTime(sch.lunch_start);
                document.getElementById('esch_lunch_minute').value = sch.lunch_minute ?? 60;
                document.getElementById('esch_tiffin_break').value = trimTime(sch.tiffin_break);
                document.getElementById('esch_tiffin_minute').value = sch.tiffin_minute ?? 0;
                document.getElementById('esch_is_night').checked = !!sch.is_night_shift;
                const offs = Array.isArray(sch.off_days) ? sch.off_days : [];
                document.querySelectorAll('.esch-offday').forEach(cb => { cb.checked = offs.includes(cb.value); });
                new bootstrap.Modal(document.getElementById('editScheduleModal')).show();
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
                from_shift_id: document.getElementById('rosterFromShift')?.value || '',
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
                    <td class="small"><span class="badge bg-light text-dark border">${e.shift}</span> <span class="badge bg-secondary-subtle text-dark">${e.off_day}</span></td>
                </tr>
            `).join('');
            if (checkAll) checkAll.checked = true;
        }

        if (loadBtn) loadBtn.addEventListener('click', loadRosterGroup);
        document.querySelectorAll('.roster-filter').forEach(el => el.addEventListener('change', loadRosterGroup));

        const rDept = document.getElementById('rosterDept');
        const rSec = document.getElementById('rosterSec');
        const rLine = document.getElementById('rosterLine');
        if (rDept && rSec) {
            rDept.addEventListener('change', function () {
                const dId = this.value;
                Array.from(rSec.options).forEach(opt => {
                    if (!opt.value) return;
                    opt.hidden = dId !== '' && opt.dataset.department !== dId;
                });
                if (rSec.selectedOptions[0]?.hidden) rSec.value = '';
            });
        }
        if (rSec && rLine) {
            rSec.addEventListener('change', function () {
                const sId = this.value;
                Array.from(rLine.options).forEach(opt => {
                    if (!opt.value) return;
                    opt.hidden = sId !== '' && opt.dataset.section !== sId;
                });
                if (rLine.selectedOptions[0]?.hidden) rLine.value = '';
            });
        }

        document.getElementById('btnAssignShift')?.closest('form')?.addEventListener('submit', function (e) {
            const singleEmp = document.getElementById('rosterSingleEmp')?.value;
            const anyFilter = ['rosterFromShift', 'rosterUnit', 'rosterBranch', 'rosterDept', 'rosterSec', 'rosterLine']
                .some(id => document.getElementById(id)?.value);
            const checkedCount = document.querySelectorAll('.roster-emp-chk:checked').length;
            if (!singleEmp && !anyFilter && checkedCount === 0) {
                if (!confirm('No employee or group filter selected. Update ALL active employees in the company?')) {
                    e.preventDefault();
                }
            }
        });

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

        window.addEventListener('load', function () {
            if (window.jQuery) {
                jQuery('#rosterSingleEmp').on('change', function () {
                    if (this.value) {
                        if (checkAll) checkAll.checked = false;
                        document.querySelectorAll('.roster-emp-chk').forEach(chk => { chk.checked = false; });
                    }
                });
            }
        });
    });
</script>
@endpush
