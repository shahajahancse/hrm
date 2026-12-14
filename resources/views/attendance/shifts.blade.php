@extends('layouts.app')

@section('title', 'Shifts, Holidays & Devices')
@section('page-title', "Shifts, Holidays & Biometric — {$company->name}")

@section('content')
<ul class="nav nav-tabs mb-3" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabShifts" type="button">Shifts</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabRoster" type="button">Roster</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabHolidays" type="button">Holidays</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabDevices" type="button">Biometric Devices</button></li>
</ul>

<div class="tab-content">
    <div class="tab-pane fade show active" id="tabShifts">
        <div class="row g-3">
            <div class="col-md-4">
                <div class="card"><div class="card-header bg-white fw-semibold">Add Shift</div><div class="card-body">
                    <form action="{{ route('shifts.store') }}" method="POST">@csrf
                        <div class="mb-2"><label class="form-label small">Name *</label><input type="text" name="name" class="form-control form-control-sm" required></div>
                        <div class="row g-2 mb-2">
                            <div class="col-6"><label class="form-label small">Start *</label><input type="time" name="start_time" class="form-control form-control-sm" value="08:00" required></div>
                            <div class="col-6"><label class="form-label small">End *</label><input type="time" name="end_time" class="form-control form-control-sm" value="17:00" required></div>
                        </div>
                        <div class="mb-2"><label class="form-label small">Grace (min)</label><input type="number" name="grace_minutes" class="form-control form-control-sm" value="15"></div>
                        <div class="form-check mb-2"><input type="checkbox" name="is_default" value="1" class="form-check-input" id="defShift"><label class="form-check-label small" for="defShift">Default Shift</label></div>
                        <button class="btn btn-primary btn-sm w-100">Save Shift</button>
                    </form>
                </div></div>
            </div>
            <div class="col-md-8">
                <div class="card"><div class="card-body">
                    <table class="table table-bordered table-sm"><thead><tr><th>Name</th><th>Time</th><th>Grace</th><th>Default</th></tr></thead>
                        <tbody>@foreach($shifts as $s)<tr><td>{{ $s->name }}</td><td>{{ $s->start_time }} - {{ $s->end_time }}</td><td>{{ $s->grace_minutes }}m</td><td>{{ $s->is_default ? 'Yes' : 'No' }}</td></tr>@endforeach</tbody>
                    </table>
                </div></div>
            </div>
        </div>
    </div>

    <div class="tab-pane fade" id="tabRoster">
        <div class="row g-3">
            <div class="col-md-4">
                <div class="card"><div class="card-header bg-white fw-semibold">Assign Roster</div><div class="card-body">
                    <form action="{{ route('rosters.store') }}" method="POST">@csrf
                        <div class="mb-2"><label class="form-label small">Employee *</label>
                            <select name="employee_id" class="form-select form-select-sm select2" required>
                                @foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->employee_code }} - {{ $e->full_name }}</option>@endforeach
                            </select>
                        </div>
                        <div class="mb-2"><label class="form-label small">Shift *</label>
                            <select name="shift_id" class="form-select form-select-sm" required>
                                @foreach($shifts as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach
                            </select>
                        </div>
                        <div class="mb-2"><label class="form-label small">Date *</label><input type="date" name="roster_date" class="form-control form-control-sm" value="{{ now()->toDateString() }}" required></div>
                        <div class="form-check mb-2"><input type="checkbox" name="is_off_day" value="1" class="form-check-input" id="offDay"><label class="form-check-label small" for="offDay">Weekend / Off Day</label></div>
                        <button class="btn btn-primary btn-sm w-100">Save Roster</button>
                    </form>
                </div></div>
            </div>
            <div class="col-md-8">
                <div class="card"><div class="card-body">
                    <table class="table table-bordered table-sm"><thead><tr><th>Date</th><th>Employee</th><th>Shift</th><th>Off Day</th></tr></thead>
                        <tbody>@foreach($rosters as $r)<tr><td>{{ $r->roster_date->format('Y-m-d') }}</td><td>{{ $r->employee?->full_name }}</td><td>{{ $r->shift?->name }}</td><td>{{ $r->is_off_day ? 'Yes' : 'No' }}</td></tr>@endforeach</tbody>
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
                    <table class="table table-bordered table-sm"><thead><tr><th>Date</th><th>Title</th><th>Type</th></tr></thead>
                        <tbody>@foreach($holidays as $h)<tr><td>{{ $h->holiday_date->format('Y-m-d') }}</td><td>{{ $h->title }}</td><td>{{ ucfirst($h->type) }}</td></tr>@endforeach</tbody>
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
                    <table class="table table-bordered table-sm"><thead><tr><th>Name</th><th>Serial</th><th>Protocol</th><th>Last Sync</th></tr></thead>
                        <tbody>@foreach($devices as $d)<tr><td>{{ $d->name }}</td><td><code>{{ $d->serial_number }}</code></td><td>{{ $d->protocol }}</td><td>{{ $d->last_sync_at?->diffForHumans() ?? 'Never' }}</td></tr>@endforeach</tbody>
                    </table>
                </div></div>
            </div>
        </div>
    </div>
</div>
@endsection
