@extends('layouts.app')

@section('title', 'Organization Structure')
@section('page-title', "Organization Setup — {$company->name}")

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <ul class="nav nav-pills gap-1">
        @php
            $tabs = [];
            if ($company->industry_type === \App\Models\Company::INDUSTRY_GARMENTS) {
                $tabs['units'] = 'Units';
            } elseif ($company->industry_type === \App\Models\Company::INDUSTRY_BANK) {
                $tabs['branches'] = 'Branches';
            } else {
                $tabs['units'] = 'Units';
                $tabs['branches'] = 'Branches';
            }
            $tabs['departments'] = 'Departments';
            if ($company->hasFeature('floor_line_hierarchy')) {
                $tabs['sections'] = 'Sections';
                $tabs['lines'] = 'Lines';
            }
            $tabs['designations'] = 'Designations';
            $tabs['salary_grades'] = 'Salary Grades';
            if ($company->hasFeature('floor_line_hierarchy')) {
                $tabs['operations'] = 'Operations / Skills';
            }
        @endphp
        @foreach($tabs as $key => $label)
            <li class="nav-item">
                <a class="nav-link py-1 px-3 {{ $activeTab === $key ? 'active' : 'bg-white border text-dark' }}"
                   href="{{ route('org.index', ['tab' => $key]) }}">{{ $label }}</a>
            </li>
        @endforeach
    </ul>
    <a href="{{ route('org.chart') }}" class="btn btn-sm btn-outline-primary">
        <i class="fa-solid fa-diagram-project me-1"></i> Visual Org Chart
    </a>
</div>

<div class="row g-3">
    @if($activeTab === 'departments')
        <div class="col-md-4">
            <div class="card"><div class="card-header bg-white fw-semibold">Add Department</div>
                <div class="card-body">
                    <form action="{{ route('org.store', 'departments') }}" method="POST">@csrf
                        <div class="mb-2"><label class="form-label small">Name *</label><input type="text" name="name" class="form-control form-control-sm" required></div>
                        <div class="mb-3"><label class="form-label small">Code</label><input type="text" name="code" class="form-control form-control-sm"></div>
                        <button class="btn btn-primary btn-sm w-100">Save Department</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-md-8">
            <div class="card"><div class="card-body">
                <table class="table table-bordered table-sm org-dt"><thead><tr><th>Code</th><th>Department Name</th><th style="width: 100px;">Actions</th></tr></thead>
                    <tbody>@foreach($departments as $d)
                        <tr>
                            <td><code>{{ $d->code ?? '-' }}</code></td>
                            <td>{{ $d->name }}</td>
                            <td class="text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-dark py-0 px-2 btn-org-edit" data-url="{{ route('org.update', ['departments', $d->id]) }}" data-type="departments" data-name="{{ $d->name }}" data-code="{{ $d->code }}"><i class="fa-solid fa-pen"></i></button>
                                <form action="{{ route('org.destroy', ['departments', $d->id]) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this department?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger py-0 px-2"><i class="fa-solid fa-trash"></i></button></form>
                            </td>
                        </tr>
                    @endforeach</tbody>
                </table>
            </div></div>
        </div>
    @elseif($activeTab === 'designations')
        <div class="col-md-4">
            <div class="card"><div class="card-header bg-white fw-semibold">Add Designation</div>
                <div class="card-body">
                    <form action="{{ route('org.store', 'designations') }}" method="POST">@csrf
                        <div class="mb-2"><label class="form-label small">Department</label>
                            <select name="department_id" id="addDesigDept" class="form-select form-select-sm select2">
                                <option value="">-- Optional --</option>
                                @foreach($departments as $dept)<option value="{{ $dept->id }}">{{ $dept->name }}</option>@endforeach
                            </select>
                        </div>
                        @if($company->hasFeature('floor_line_hierarchy'))
                        <div class="mb-2"><label class="form-label small">Section</label>
                            <select name="section_id" id="addDesigSec" class="form-select form-select-sm select2">
                                <option value="">-- Optional --</option>
                                @foreach($sections as $sec)<option value="{{ $sec->id }}" data-department="{{ $sec->department_id }}">{{ $sec->name }}</option>@endforeach
                            </select>
                        </div>
                        @endif
                        <div class="mb-2"><label class="form-label small">Name *</label><input type="text" name="name" class="form-control form-control-sm" required></div>
                        <div class="mb-2"><label class="form-label small">Code</label><input type="text" name="code" class="form-control form-control-sm"></div>
                        <div class="row g-2 mb-3">
                            <div class="col-7"><label class="form-label small">Salary Grade</label>
                                <select name="salary_grade_id" class="form-select form-select-sm select2">
                                    <option value="">-- Optional --</option>
                                    @foreach($salaryGrades as $g)<option value="{{ $g->id }}">{{ $g->name }}</option>@endforeach
                                </select>
                            </div>
                            <div class="col-5"><label class="form-label small">Attn. Bonus (৳)</label><input type="number" step="0.01" name="attendance_bonus" value="0" class="form-control form-control-sm"></div>
                        </div>
                        <button class="btn btn-primary btn-sm w-100">Save Designation</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-md-8">
            <div class="card"><div class="card-body">
                <table class="table table-bordered table-sm org-dt"><thead><tr><th>Code</th><th>Designation</th><th>Department</th>@if($company->hasFeature('floor_line_hierarchy'))<th>Section</th>@endif<th>Grade</th><th>Attn. Bonus</th><th style="width: 100px;">Actions</th></tr></thead>
                    <tbody>@foreach($designations as $d)
                        <tr>
                            <td><code>{{ $d->code ?? '-' }}</code></td>
                            <td>{{ $d->name }}</td>
                            <td>{{ $d->department?->name ?? '-' }}</td>
                            @if($company->hasFeature('floor_line_hierarchy'))<td>{{ $d->section?->name ?? '-' }}</td>@endif
                            <td>{{ $d->salaryGrade?->name ?? '-' }}</td>
                            <td>{{ number_format((float) $d->attendance_bonus, 0) }}</td>
                            <td class="text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-dark py-0 px-2 btn-org-edit" data-url="{{ route('org.update', ['designations', $d->id]) }}" data-type="designations" data-name="{{ $d->name }}" data-code="{{ $d->code }}" data-dept="{{ $d->department_id }}" data-sec="{{ $d->section_id }}" data-grade="{{ $d->salary_grade_id }}" data-attnbonus="{{ $d->attendance_bonus ?? 0 }}"><i class="fa-solid fa-pen"></i></button>
                                <form action="{{ route('org.destroy', ['designations', $d->id]) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this designation?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger py-0 px-2"><i class="fa-solid fa-trash"></i></button></form>
                            </td>
                        </tr>
                    @endforeach</tbody>
                </table>
            </div></div>
        </div>
    @elseif($activeTab === 'salary_grades')
        <div class="col-md-4">
            <div class="card"><div class="card-header bg-white fw-semibold">Add Salary Grade (Dynamic Setup)</div>
                <div class="card-body">
                    <form action="{{ route('org.store', 'salary_grades') }}" method="POST">@csrf
                        <div class="mb-2"><label class="form-label small">Grade Name *</label><input type="text" name="name" class="form-control form-control-sm" required></div>
                        <div class="row g-2 mb-2">
                            <div class="col-6"><label class="form-label small">Min Salary</label><input type="number" step="0.01" name="min_salary" class="form-control form-control-sm" value="12500"></div>
                            <div class="col-6"><label class="form-label small">Max Salary</label><input type="number" step="0.01" name="max_salary" class="form-control form-control-sm" value="18000"></div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6"><label class="form-label small">House Rent % <small class="text-muted">(of Basic)</small></label><input type="number" step="0.01" name="house_rent_percent" class="form-control form-control-sm" value="50"></div>
                            <div class="col-6"><label class="form-label small">Basic</label><input type="text" class="form-control form-control-sm bg-light text-muted" value="Auto (100% Gross)" readonly></div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-4"><label class="form-label small">Medical</label><input type="number" step="0.01" name="medical_allowance" class="form-control form-control-sm" value="750"></div>
                            <div class="col-4"><label class="form-label small">Food</label><input type="number" step="0.01" name="food_allowance" class="form-control form-control-sm" value="1250"></div>
                            <div class="col-4"><label class="form-label small">Transport</label><input type="number" step="0.01" name="transport_allowance" class="form-control form-control-sm" value="450"></div>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6"><label class="form-label small">OT Multiplier</label><input type="number" step="0.01" name="ot_multiplier" class="form-control form-control-sm" value="2"></div>
                            <div class="col-6"><label class="form-label small">OT Divisor (hrs)</label><input type="number" step="0.01" name="ot_divisor" class="form-control form-control-sm" value="208"></div>
                        </div>
                        <button class="btn btn-primary btn-sm w-100">Save Grade</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-md-8">
            <div class="card"><div class="card-body table-responsive">
                <table class="table table-bordered table-sm org-dt"><thead><tr><th>Grade</th><th>Min - Max</th><th>Basic (Auto)</th><th>Rent %</th><th>Med / Food / Trans</th><th>OT Formula</th><th style="width: 100px;">Actions</th></tr></thead>
                    <tbody>@foreach($salaryGrades as $g)
                        @php
                            $fixed = (float)$g->medical_allowance + (float)$g->food_allowance + (float)$g->transport_allowance;
                            $div = 1 + ((float)$g->house_rent_percent / 100);
                            $minBasic = round(max(0, ((float)$g->min_salary - $fixed) / max(0.01, $div)));
                            $maxBasic = round(max(0, ((float)$g->max_salary - $fixed) / max(0.01, $div)));
                        @endphp
                        <tr>
                            <td class="fw-semibold">{{ $g->name }}</td>
                            <td>{{ number_format($g->min_salary, 0) }} - {{ number_format($g->max_salary, 0) }}</td>
                            <td>{{ number_format($minBasic, 0) }} - {{ number_format($maxBasic, 0) }}</td>
                            <td>{{ $g->house_rent_percent }}%</td>
                            <td>{{ number_format($g->medical_allowance, 0) }} / {{ number_format($g->food_allowance, 0) }} / {{ number_format($g->transport_allowance, 0) }}</td>
                            <td><code>Basic*{{ $g->ot_multiplier }}/{{ $g->ot_divisor }}</code></td>
                            <td class="text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-dark py-0 px-2 btn-org-edit"
                                    data-url="{{ route('org.update', ['salary_grades', $g->id]) }}"
                                    data-type="salary_grades"
                                    data-name="{{ $g->name }}"
                                    data-min="{{ $g->min_salary }}"
                                    data-max="{{ $g->max_salary }}"
                                    data-basic="{{ $g->basic_percent }}"
                                    data-rent="{{ $g->house_rent_percent }}"
                                    data-medical="{{ $g->medical_allowance }}"
                                    data-food="{{ $g->food_allowance }}"
                                    data-transport="{{ $g->transport_allowance }}"
                                    data-otmult="{{ $g->ot_multiplier }}"
                                    data-otdiv="{{ $g->ot_divisor }}"><i class="fa-solid fa-pen"></i></button>
                                <form action="{{ route('org.destroy', ['salary_grades', $g->id]) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this salary grade?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger py-0 px-2"><i class="fa-solid fa-trash"></i></button></form>
                            </td>
                        </tr>
                    @endforeach</tbody>
                </table>
            </div></div>
        </div>
    @elseif($activeTab === 'units')
        <div class="col-md-4">
            <div class="card"><div class="card-header bg-white fw-semibold">Add Unit</div>
                <div class="card-body">
                    <form action="{{ route('org.store', 'units') }}" method="POST">@csrf
                        <div class="mb-2"><label class="form-label small">Unit Name *</label><input type="text" name="name" class="form-control form-control-sm" required></div>
                        <div class="mb-2"><label class="form-label small">Code</label><input type="text" name="code" class="form-control form-control-sm"></div>
                        <div class="mb-3"><label class="form-label small">Address</label><textarea name="address" class="form-control form-control-sm" rows="2"></textarea></div>
                        <button class="btn btn-primary btn-sm w-100">Save Unit</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-md-8">
            <div class="card"><div class="card-body">
                <table class="table table-bordered table-sm org-dt"><thead><tr><th>Code</th><th>Unit Name</th><th>Address</th><th style="width: 100px;">Actions</th></tr></thead>
                    <tbody>@foreach($units as $u)
                        <tr>
                            <td><code>{{ $u->code ?? '-' }}</code></td>
                            <td>{{ $u->name }}</td>
                            <td>{{ $u->address ?? '-' }}</td>
                            <td class="text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-dark py-0 px-2 btn-org-edit" data-url="{{ route('org.update', ['units', $u->id]) }}" data-type="units" data-name="{{ $u->name }}" data-code="{{ $u->code }}" data-address="{{ $u->address }}"><i class="fa-solid fa-pen"></i></button>
                                <form action="{{ route('org.destroy', ['units', $u->id]) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this unit?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger py-0 px-2"><i class="fa-solid fa-trash"></i></button></form>
                            </td>
                        </tr>
                    @endforeach</tbody>
                </table>
            </div></div>
        </div>
    @elseif($activeTab === 'branches')
        <div class="col-md-4">
            <div class="card"><div class="card-header bg-white fw-semibold">Add Branch</div>
                <div class="card-body">
                    <form action="{{ route('org.store', 'branches') }}" method="POST">@csrf
                        <div class="mb-2"><label class="form-label small">Branch Name *</label><input type="text" name="name" class="form-control form-control-sm" required></div>
                        <div class="mb-2"><label class="form-label small">Code</label><input type="text" name="code" class="form-control form-control-sm"></div>
                        <div class="mb-2"><label class="form-label small">TA Rate / km</label><input type="number" step="0.01" name="ta_rate_per_km" class="form-control form-control-sm" value="0"></div>
                        <div class="mb-3"><label class="form-label small">Address</label><textarea name="address" class="form-control form-control-sm" rows="2"></textarea></div>
                        <button class="btn btn-primary btn-sm w-100">Save Branch</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-md-8">
            <div class="card"><div class="card-body">
                <table class="table table-bordered table-sm org-dt"><thead><tr><th>Code</th><th>Branch</th><th>TA Rate/km</th><th>Address</th><th style="width: 100px;">Actions</th></tr></thead>
                    <tbody>@foreach($branches as $b)
                        <tr>
                            <td><code>{{ $b->code ?? '-' }}</code></td>
                            <td>{{ $b->name }}</td>
                            <td>{{ $b->ta_rate_per_km }}</td>
                            <td>{{ $b->address ?? '-' }}</td>
                            <td class="text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-dark py-0 px-2 btn-org-edit" data-url="{{ route('org.update', ['branches', $b->id]) }}" data-type="branches" data-name="{{ $b->name }}" data-code="{{ $b->code }}" data-ta="{{ $b->ta_rate_per_km }}" data-address="{{ $b->address }}"><i class="fa-solid fa-pen"></i></button>
                                <form action="{{ route('org.destroy', ['branches', $b->id]) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this branch?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger py-0 px-2"><i class="fa-solid fa-trash"></i></button></form>
                            </td>
                        </tr>
                    @endforeach</tbody>
                </table>
            </div></div>
        </div>
    @elseif($activeTab === 'sections')
        <div class="col-md-4">
            <div class="card"><div class="card-header bg-white fw-semibold">Add Section</div>
                <div class="card-body">
                    <form action="{{ route('org.store', 'sections') }}" method="POST">@csrf
                        <div class="mb-2"><label class="form-label small">Department</label>
                            <select name="department_id" class="form-select form-select-sm select2">
                                <option value="">-- Optional --</option>
                                @foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach
                            </select>
                        </div>
                        <div class="mb-2"><label class="form-label small">Section Name *</label><input type="text" name="name" class="form-control form-control-sm" required></div>
                        <div class="mb-3"><label class="form-label small">Code</label><input type="text" name="code" class="form-control form-control-sm"></div>
                        <button class="btn btn-primary btn-sm w-100">Save Section</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-md-8">
            <div class="card"><div class="card-body">
                <table class="table table-bordered table-sm org-dt"><thead><tr><th>Code</th><th>Section</th><th>Department</th><th style="width: 100px;">Actions</th></tr></thead>
                    <tbody>@foreach($sections as $s)
                        <tr>
                            <td><code>{{ $s->code ?? '-' }}</code></td>
                            <td>{{ $s->name }}</td>
                            <td>{{ $s->department?->name ?? '-' }}</td>
                            <td class="text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-dark py-0 px-2 btn-org-edit" data-url="{{ route('org.update', ['sections', $s->id]) }}" data-type="sections" data-name="{{ $s->name }}" data-code="{{ $s->code }}" data-dept="{{ $s->department_id }}"><i class="fa-solid fa-pen"></i></button>
                                <form action="{{ route('org.destroy', ['sections', $s->id]) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this section?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger py-0 px-2"><i class="fa-solid fa-trash"></i></button></form>
                            </td>
                        </tr>
                    @endforeach</tbody>
                </table>
            </div></div>
        </div>
    @elseif($activeTab === 'lines')
        <div class="col-md-4">
            <div class="card"><div class="card-header bg-white fw-semibold">Add Line</div>
                <div class="card-body">
                    <form action="{{ route('org.store', 'lines') }}" method="POST">@csrf
                        <div class="mb-2"><label class="form-label small">Section</label>
                            <select name="section_id" class="form-select form-select-sm select2">
                                <option value="">-- Optional --</option>
                                @foreach($sections as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach
                            </select>
                        </div>
                        <div class="mb-2"><label class="form-label small">Line Name *</label><input type="text" name="name" class="form-control form-control-sm" required></div>
                        <div class="mb-3"><label class="form-label small">Code</label><input type="text" name="code" class="form-control form-control-sm"></div>
                        <button class="btn btn-primary btn-sm w-100">Save Line</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-md-8">
            <div class="card"><div class="card-body">
                <table class="table table-bordered table-sm org-dt"><thead><tr><th>Code</th><th>Line</th><th>Section</th><th style="width: 100px;">Actions</th></tr></thead>
                    <tbody>@foreach($lines as $l)
                        <tr>
                            <td><code>{{ $l->code ?? '-' }}</code></td>
                            <td>{{ $l->name }}</td>
                            <td>{{ $l->section?->name ?? '-' }}</td>
                            <td class="text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-dark py-0 px-2 btn-org-edit" data-url="{{ route('org.update', ['lines', $l->id]) }}" data-type="lines" data-name="{{ $l->name }}" data-code="{{ $l->code }}" data-sec="{{ $l->section_id }}"><i class="fa-solid fa-pen"></i></button>
                                <form action="{{ route('org.destroy', ['lines', $l->id]) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this line?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger py-0 px-2"><i class="fa-solid fa-trash"></i></button></form>
                            </td>
                        </tr>
                    @endforeach</tbody>
                </table>
            </div></div>
        </div>
    @elseif($activeTab === 'operations')
        <div class="col-md-4">
            <div class="card mb-3"><div class="card-header bg-white fw-semibold">Add Operation (Piece-Rate)</div>
                <div class="card-body">
                    <form action="{{ route('org.store', 'operations') }}" method="POST">@csrf
                        <div class="mb-2"><label class="form-label small">Operation *</label><input type="text" name="name" class="form-control form-control-sm" required></div>
                        <div class="mb-2"><label class="form-label small">Rate</label><input type="number" step="0.01" name="rate" class="form-control form-control-sm" value="0"></div>
                        <button class="btn btn-primary btn-sm w-100">Save Operation</button>
                    </form>
                </div>
            </div>
            <div class="card mb-3"><div class="card-header bg-white fw-semibold">Add Skill</div>
                <div class="card-body">
                    <form action="{{ route('org.store', 'skills') }}" method="POST">@csrf
                        <div class="mb-2"><label class="form-label small">Skill Name *</label><input type="text" name="name" class="form-control form-control-sm" required></div>
                        <button class="btn btn-primary btn-sm w-100">Save Skill</button>
                    </form>
                </div>
            </div>
            <div class="card"><div class="card-header bg-white fw-semibold">Add Work Process</div>
                <div class="card-body">
                    <form action="{{ route('org.store', 'work_processes') }}" method="POST">@csrf
                        <div class="mb-2"><label class="form-label small">Work Process *</label><input type="text" name="name" class="form-control form-control-sm" required></div>
                        <button class="btn btn-primary btn-sm w-100">Save Work Process</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-md-8">
            <div class="card mb-3"><div class="card-header bg-white fw-semibold">Operations</div><div class="card-body">
                <table class="table table-bordered table-sm org-dt"><thead><tr><th>Operation</th><th>Rate</th><th style="width: 100px;">Actions</th></tr></thead>
                    <tbody>@foreach($operations as $op)
                        <tr>
                            <td>{{ $op->name }}</td>
                            <td>{{ $op->rate }}</td>
                            <td class="text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-dark py-0 px-2 btn-org-edit" data-url="{{ route('org.update', ['operations', $op->id]) }}" data-type="operations" data-name="{{ $op->name }}" data-rate="{{ $op->rate }}"><i class="fa-solid fa-pen"></i></button>
                                <form action="{{ route('org.destroy', ['operations', $op->id]) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this operation?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger py-0 px-2"><i class="fa-solid fa-trash"></i></button></form>
                            </td>
                        </tr>
                    @endforeach</tbody>
                </table>
            </div></div>
            <div class="card mb-3"><div class="card-header bg-white fw-semibold">Skills</div><div class="card-body">
                <table class="table table-bordered table-sm org-dt"><thead><tr><th>Skill Name</th><th style="width: 100px;">Actions</th></tr></thead>
                    <tbody>@foreach($skills as $sk)
                        <tr>
                            <td>{{ $sk->name }}</td>
                            <td class="text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-dark py-0 px-2 btn-org-edit" data-url="{{ route('org.update', ['skills', $sk->id]) }}" data-type="skills" data-name="{{ $sk->name }}"><i class="fa-solid fa-pen"></i></button>
                                <form action="{{ route('org.destroy', ['skills', $sk->id]) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this skill?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger py-0 px-2"><i class="fa-solid fa-trash"></i></button></form>
                            </td>
                        </tr>
                    @endforeach</tbody>
                </table>
            </div></div>
            <div class="card"><div class="card-header bg-white fw-semibold">Work Processes</div><div class="card-body">
                <table class="table table-bordered table-sm org-dt"><thead><tr><th>Work Process</th><th style="width: 100px;">Actions</th></tr></thead>
                    <tbody>@foreach($workProcesses as $wp)
                        <tr>
                            <td>{{ $wp->name }}</td>
                            <td class="text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-dark py-0 px-2 btn-org-edit" data-url="{{ route('org.update', ['work_processes', $wp->id]) }}" data-type="work_processes" data-name="{{ $wp->name }}"><i class="fa-solid fa-pen"></i></button>
                                <form action="{{ route('org.destroy', ['work_processes', $wp->id]) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this work process?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger py-0 px-2"><i class="fa-solid fa-trash"></i></button></form>
                            </td>
                        </tr>
                    @endforeach</tbody>
                </table>
            </div></div>
        </div>
    @endif
</div>

{{-- Reusable Edit Modal for Organization Items --}}
<div class="modal fade" id="orgEditModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <form id="orgEditForm" method="POST" class="modal-content">
            @csrf @method('PUT')
            <div class="modal-header py-2">
                <h6 class="modal-title fw-semibold">Edit Organization Item</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small">Name *</label>
                    <input type="text" name="name" id="editOrgName" class="form-control form-control-sm" required>
                </div>
                <div class="mb-2 org-field org-f-dept">
                    <label class="form-label small">Department</label>
                    <select name="department_id" id="editOrgDept" class="form-select form-select-sm">
                        <option value="">-- Optional --</option>
                        @foreach($departments as $dept)<option value="{{ $dept->id }}">{{ $dept->name }}</option>@endforeach
                    </select>
                </div>
                @if($company->hasFeature('floor_line_hierarchy'))
                <div class="mb-2 org-field org-f-sec">
                    <label class="form-label small">Section</label>
                    <select name="section_id" id="editOrgSec" class="form-select form-select-sm">
                        <option value="">-- Optional --</option>
                        @foreach($sections as $sec)<option value="{{ $sec->id }}" data-department="{{ $sec->department_id }}">{{ $sec->name }}</option>@endforeach
                    </select>
                </div>
                @endif
                <div class="mb-2 org-field org-f-code">
                    <label class="form-label small">Code</label>
                    <input type="text" name="code" id="editOrgCode" class="form-control form-control-sm">
                </div>
                <div class="mb-2 org-field org-f-min">
                    <label class="form-label small">Min Salary</label>
                    <input type="number" step="0.01" name="min_salary" id="editOrgMin" class="form-control form-control-sm">
                </div>
                <div class="mb-2 org-field org-f-max">
                    <label class="form-label small">Max Salary</label>
                    <input type="number" step="0.01" name="max_salary" id="editOrgMax" class="form-control form-control-sm">
                </div>
                <div class="row g-2 mb-2 org-field org-f-grade-breakup">
                    <div class="col-6"><label class="form-label small">House Rent %</label><input type="number" step="0.01" name="house_rent_percent" id="editOrgRent" class="form-control form-control-sm"></div>
                    <div class="col-6"><label class="form-label small">Basic</label><input type="text" class="form-control form-control-sm bg-light text-muted" value="Auto (100% Gross)" readonly></div>
                    <div class="col-4"><label class="form-label small">Medical</label><input type="number" step="0.01" name="medical_allowance" id="editOrgMedical" class="form-control form-control-sm"></div>
                    <div class="col-4"><label class="form-label small">Food</label><input type="number" step="0.01" name="food_allowance" id="editOrgFood" class="form-control form-control-sm"></div>
                    <div class="col-4"><label class="form-label small">Transport</label><input type="number" step="0.01" name="transport_allowance" id="editOrgTransport" class="form-control form-control-sm"></div>
                    <div class="col-6"><label class="form-label small">OT Mult</label><input type="number" step="0.01" name="ot_multiplier" id="editOrgOtMult" class="form-control form-control-sm"></div>
                    <div class="col-6"><label class="form-label small">OT Divisor</label><input type="number" step="0.01" name="ot_divisor" id="editOrgOtDiv" class="form-control form-control-sm"></div>
                </div>
                <div class="mb-2 org-field org-f-attnbonus">
                    <label class="form-label small">Attendance Bonus (৳)</label>
                    <input type="number" step="0.01" name="attendance_bonus" id="editOrgAttnBonus" class="form-control form-control-sm">
                </div>
                <div class="mb-2 org-field org-f-rate">
                    <label class="form-label small">Rate</label>
                    <input type="number" step="0.01" name="rate" id="editOrgRate" class="form-control form-control-sm">
                </div>
                <div class="mb-2 org-field org-f-ta">
                    <label class="form-label small">TA Rate / km</label>
                    <input type="number" step="0.01" name="ta_rate_per_km" id="editOrgTa" class="form-control form-control-sm">
                </div>
                <div class="mb-2 org-field org-f-address">
                    <label class="form-label small">Address</label>
                    <textarea name="address" id="editOrgAddress" class="form-control form-control-sm" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-primary">Update</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('click', function (e) {
    const btn = e.target.closest('.btn-org-edit');
    if (!btn) return;
    const type = btn.dataset.type;
    document.getElementById('orgEditForm').action = btn.dataset.url;
    document.getElementById('editOrgName').value = btn.dataset.name || '';
    document.getElementById('editOrgCode').value = btn.dataset.code || '';
    document.getElementById('editOrgDept').value = btn.dataset.dept || '';
    const editSec = document.getElementById('editOrgSec');
    if (editSec) {
        filterCascade(document.getElementById('editOrgDept'), editSec, 'department');
        editSec.value = btn.dataset.sec || '';
    }
    document.getElementById('editOrgMin').value = btn.dataset.min || 0;
    document.getElementById('editOrgMax').value = btn.dataset.max || 0;
    document.getElementById('editOrgRent').value = btn.dataset.rent || 50;
    document.getElementById('editOrgMedical').value = btn.dataset.medical || 750;
    document.getElementById('editOrgFood').value = btn.dataset.food || 1250;
    document.getElementById('editOrgTransport').value = btn.dataset.transport || 450;
    document.getElementById('editOrgOtMult').value = btn.dataset.otmult || 2;
    document.getElementById('editOrgOtDiv').value = btn.dataset.otdiv || 208;
    document.getElementById('editOrgAttnBonus').value = btn.dataset.attnbonus || 0;
    document.getElementById('editOrgRate').value = btn.dataset.rate || 0;
    document.getElementById('editOrgTa').value = btn.dataset.ta || 0;
    document.getElementById('editOrgAddress').value = btn.dataset.address || '';

    document.querySelectorAll('.org-field').forEach(el => el.classList.add('d-none'));
    if (['departments', 'designations', 'units', 'branches', 'sections', 'lines'].includes(type)) {
        document.querySelector('.org-f-code').classList.remove('d-none');
    }
    if (['designations', 'sections'].includes(type)) {
        document.querySelector('.org-f-dept').classList.remove('d-none');
    }
    if (type === 'designations' && document.querySelector('.org-f-sec')) {
        document.querySelector('.org-f-sec').classList.remove('d-none');
    }
    if (type === 'designations') {
        document.querySelector('.org-f-attnbonus').classList.remove('d-none');
    }
    if (type === 'salary_grades') {
        document.querySelector('.org-f-min').classList.remove('d-none');
        document.querySelector('.org-f-max').classList.remove('d-none');
        document.querySelector('.org-f-grade-breakup').classList.remove('d-none');
    }
    if (type === 'operations') {
        document.querySelector('.org-f-rate').classList.remove('d-none');
    }
    if (type === 'branches') {
        document.querySelector('.org-f-ta').classList.remove('d-none');
        document.querySelector('.org-f-address').classList.remove('d-none');
    }
    if (type === 'units') {
        document.querySelector('.org-f-address').classList.remove('d-none');
    }

    new window.bootstrap.Modal(document.getElementById('orgEditModal')).show();
});

function filterCascade(parentEl, childEl, attr) {
    if (!parentEl || !childEl) return;
    const val = parentEl.value;
    const current = childEl.value;
    if (!childEl._allOptions) {
        childEl._allOptions = Array.from(childEl.options).map(o => o.cloneNode(true));
    }
    childEl.innerHTML = '';
    childEl._allOptions.forEach(opt => {
        const optVal = opt.getAttribute('data-' + attr);
        if (!opt.value || !val || !optVal || optVal === val) {
            childEl.appendChild(opt.cloneNode(true));
        }
    });
    if (Array.from(childEl.options).some(o => o.value === current)) {
        childEl.value = current;
    } else {
        childEl.value = '';
    }
    if (window.$ && $(childEl).hasClass('select2-hidden-accessible')) {
        $(childEl).trigger('change.select2');
    }
}

document.addEventListener('DOMContentLoaded', function () {
    const addDept = document.getElementById('addDesigDept');
    const addSec = document.getElementById('addDesigSec');
    if (addDept && addSec && window.$) {
        $(addDept).on('change', () => filterCascade(addDept, addSec, 'department'));
    }
    const editDept = document.getElementById('editOrgDept');
    const editSec = document.getElementById('editOrgSec');
    if (editDept && editSec) {
        editDept.addEventListener('change', () => filterCascade(editDept, editSec, 'department'));
    }
});
</script>
@endpush
