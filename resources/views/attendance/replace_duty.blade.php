@extends('layouts.app')

@section('title', 'Replace Duty & General Duty')
@section('page-title', "Replace Duty &amp; Day Replace — {$company->name}")

@section('content')
@php $activeTab = request()->query('tab', 'tabDayReplace'); @endphp
<ul class="nav nav-tabs mb-3" role="tablist">
    <li class="nav-item"><button class="nav-link {{ $activeTab === 'tabDayReplace' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tabDayReplace" type="button">Day Replace (General Duty)</button></li>
    <li class="nav-item"><button class="nav-link {{ $activeTab === 'tabEmpReplace' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tabEmpReplace" type="button">Employee Duty Replace</button></li>
</ul>

<div class="tab-content">
    <!-- 1. Day Replace / General Duty (e.g. Friday worked for Eid Holiday) -->
    <div class="tab-pane fade {{ $activeTab === 'tabDayReplace' ? 'show active' : '' }}" id="tabDayReplace">
        <div class="row g-3">
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header bg-white fw-semibold">
                        <i class="fa-solid fa-calendar-day text-primary me-1"></i> Add Day Replace (General Duty)
                    </div>
                    <div class="card-body">
                        <p class="small text-muted mb-2">Exchange any off-day/holiday with a working day (Eid, Hartal/Crisis, or No-Work make-up — before or after).</p>
                        <form action="{{ route('attendance.day-replace.store') }}" method="POST">
                            @csrf
                            <div class="row g-2 mb-2">
                                <div class="col-6">
                                    <label class="form-label small">General Duty (Work Date) *</label>
                                    <input type="date" name="working_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small">Replaced Holiday (Off Date) *</label>
                                    <input type="date" name="off_date" value="{{ now()->addDays(5)->toDateString() }}" class="form-control form-control-sm" required>
                                </div>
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
                                <label class="form-label small">Department (Optional)</label>
                                <select name="department_id" class="form-select form-select-sm"><option value="">-- All Departments --</option>@foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</select>
                            </div>
                            @if($company->hasFeature('floor_line_hierarchy'))
                            <div class="row g-2 mb-2">
                                <div class="col-6"><label class="form-label small">Section</label><select name="section_id" class="form-select form-select-sm"><option value="">-- All --</option>@foreach($sections as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
                                <div class="col-6"><label class="form-label small">Line</label><select name="line_id" class="form-select form-select-sm"><option value="">-- All --</option>@foreach($lines as $l)<option value="{{ $l->id }}">{{ $l->name }}</option>@endforeach</select></div>
                            </div>
                            @endif
                            <div class="mb-3">
                                <label class="form-label small">Reason / Title</label>
                                <input type="text" name="reason" class="form-control form-control-sm" placeholder="e.g. Eid / Hartal / No-Work Make-up">
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm w-100">Save Day Replace</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header bg-white fw-semibold">Day Replace (General Duty) List</div>
                    <div class="card-body table-responsive">
                        <table class="table table-bordered table-sm align-middle">
                            <thead>
                                <tr>
                                    <th>SL</th>
                                    <th>General Duty (Work)</th>
                                    <th>Replaced Holiday (Off)</th>
                                    <th>Scope</th>
                                    <th>Reason</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($dayReplacements as $idx => $dr)
                                    <tr>
                                        <td>{{ $idx + 1 }}</td>
                                        <td class="small fw-semibold text-primary">{{ $dr->working_date->format('Y-m-d (D)') }}</td>
                                        <td class="small fw-semibold text-success">{{ $dr->off_date->format('Y-m-d (D)') }}</td>
                                        <td class="small">{{ $dr->line?->name ?? $dr->section?->name ?? $dr->department?->name ?? $dr->unit?->name ?? $dr->branch?->name ?? 'All Company' }}</td>
                                        <td class="small">{{ $dr->reason ?? '-' }}</td>
                                        <td>
                                            <form action="{{ route('attendance.day-replace.destroy', $dr) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this day replacement?')">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger py-0 px-2"><i class="fa-solid fa-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. Employee Duty Replace -->
    <div class="tab-pane fade {{ $activeTab === 'tabEmpReplace' ? 'show active' : '' }}" id="tabEmpReplace">
        <div class="row g-3">
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header bg-white fw-semibold">
                        <i class="fa-solid fa-repeat text-primary me-1"></i> Assign Employee Replace Duty
                    </div>
                    <div class="card-body">
                        <form action="{{ route('attendance.replace-duty.store') }}" method="POST">
                            @csrf
                            <div class="mb-2">
                                <label class="form-label small">Duty Date *</label>
                                <input type="date" name="duty_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small">Original Employee (Absent / Off / Swap) *</label>
                                <select name="original_employee_id" class="form-select form-select-sm select2-employee" required>
                                    <option value="">-- Search employee --</option>
                                </select>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small">Replacement Employee (Covering Duty) *</label>
                                <select name="replacement_employee_id" class="form-select form-select-sm select2-employee" required>
                                    <option value="">-- Search employee --</option>
                                </select>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small">Shift (Optional — defaults to Original's Shift)</label>
                                <select name="shift_id" class="form-select form-select-sm">
                                    <option value="">-- Same as Original Employee --</option>
                                    @foreach($shifts as $s)
                                        <option value="{{ $s->id }}">{{ $s->name }} ({{ substr($s->start_time,0,5) }} - {{ substr($s->end_time,0,5) }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small">Reason / Remarks</label>
                                <input type="text" name="reason" class="form-control form-control-sm" placeholder="e.g. Off-day duty cover / Leave replacement">
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm w-100">Save Replace Duty</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header bg-white fw-semibold">Employee Duty Replacement List</div>
                    <div class="card-body table-responsive">
                        <table class="table table-bordered table-sm align-middle">
                            <thead>
                                <tr>
                                    <th>SL</th>
                                    <th>Date</th>
                                    <th>Original Employee</th>
                                    <th>Replacement Employee</th>
                                    <th>Shift</th>
                                    <th>Reason</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($replacements as $idx => $rep)
                                    <tr>
                                        <td>{{ $idx + 1 }}</td>
                                        <td class="small">{{ $rep->duty_date->format('Y-m-d') }}</td>
                                        <td class="small">
                                            <code>{{ $rep->originalEmployee?->employee_code }}</code>
                                            {{ $rep->originalEmployee?->full_name }}
                                        </td>
                                        <td class="small fw-semibold">
                                            <code>{{ $rep->replacementEmployee?->employee_code }}</code>
                                            {{ $rep->replacementEmployee?->full_name }}
                                        </td>
                                        <td class="small">{{ $rep->shift?->name ?? '-' }}</td>
                                        <td class="small">{{ $rep->reason ?? '-' }}</td>
                                        <td>
                                            <form action="{{ route('attendance.replace-duty.destroy', $rep) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this duty replacement?')">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger py-0 px-2"><i class="fa-solid fa-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
