@extends('layouts.app')

@section('title', 'Organization Structure')
@section('page-title', "Organization Setup — {$company->name}")

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <ul class="nav nav-pills gap-1">
        @php
            $tabs = [
                'departments' => 'Departments',
                'designations' => 'Designations',
                'salary_grades' => 'Salary Grades',
                'units' => 'Units',
                'branches' => 'Branches',
            ];
            if ($company->hasFeature('floor_line_hierarchy')) {
                $tabs['sections'] = 'Sections';
                $tabs['lines'] = 'Lines';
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
                <table class="table table-bordered table-sm org-dt"><thead><tr><th>Code</th><th>Department Name</th></tr></thead>
                    <tbody>@foreach($departments as $d)<tr><td><code>{{ $d->code ?? '-' }}</code></td><td>{{ $d->name }}</td></tr>@endforeach</tbody>
                </table>
            </div></div>
        </div>
    @elseif($activeTab === 'designations')
        <div class="col-md-4">
            <div class="card"><div class="card-header bg-white fw-semibold">Add Designation</div>
                <div class="card-body">
                    <form action="{{ route('org.store', 'designations') }}" method="POST">@csrf
                        <div class="mb-2"><label class="form-label small">Name *</label><input type="text" name="name" class="form-control form-control-sm" required></div>
                        <div class="mb-2"><label class="form-label small">Code</label><input type="text" name="code" class="form-control form-control-sm"></div>
                        <div class="mb-3"><label class="form-label small">Salary Grade</label>
                            <select name="salary_grade_id" class="form-select form-select-sm select2">
                                <option value="">-- Optional --</option>
                                @foreach($salaryGrades as $g)<option value="{{ $g->id }}">{{ $g->name }}</option>@endforeach
                            </select>
                        </div>
                        <button class="btn btn-primary btn-sm w-100">Save Designation</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-md-8">
            <div class="card"><div class="card-body">
                <table class="table table-bordered table-sm org-dt"><thead><tr><th>Code</th><th>Designation</th><th>Grade</th></tr></thead>
                    <tbody>@foreach($designations as $d)<tr><td><code>{{ $d->code ?? '-' }}</code></td><td>{{ $d->name }}</td><td>{{ $d->salaryGrade?->name ?? '-' }}</td></tr>@endforeach</tbody>
                </table>
            </div></div>
        </div>
    @elseif($activeTab === 'salary_grades')
        <div class="col-md-4">
            <div class="card"><div class="card-header bg-white fw-semibold">Add Salary Grade</div>
                <div class="card-body">
                    <form action="{{ route('org.store', 'salary_grades') }}" method="POST">@csrf
                        <div class="mb-2"><label class="form-label small">Grade Name *</label><input type="text" name="name" class="form-control form-control-sm" required></div>
                        <div class="mb-2"><label class="form-label small">Min Salary</label><input type="number" step="0.01" name="min_salary" class="form-control form-control-sm" value="0"></div>
                        <div class="mb-3"><label class="form-label small">Max Salary</label><input type="number" step="0.01" name="max_salary" class="form-control form-control-sm" value="0"></div>
                        <button class="btn btn-primary btn-sm w-100">Save Grade</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-md-8">
            <div class="card"><div class="card-body">
                <table class="table table-bordered table-sm org-dt"><thead><tr><th>Grade</th><th>Min</th><th>Max</th></tr></thead>
                    <tbody>@foreach($salaryGrades as $g)<tr><td>{{ $g->name }}</td><td>{{ number_format($g->min_salary, 2) }}</td><td>{{ number_format($g->max_salary, 2) }}</td></tr>@endforeach</tbody>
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
                <table class="table table-bordered table-sm org-dt"><thead><tr><th>Code</th><th>Unit Name</th><th>Address</th></tr></thead>
                    <tbody>@foreach($units as $u)<tr><td><code>{{ $u->code ?? '-' }}</code></td><td>{{ $u->name }}</td><td>{{ $u->address ?? '-' }}</td></tr>@endforeach</tbody>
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
                <table class="table table-bordered table-sm org-dt"><thead><tr><th>Code</th><th>Branch</th><th>TA Rate/km</th><th>Address</th></tr></thead>
                    <tbody>@foreach($branches as $b)<tr><td><code>{{ $b->code ?? '-' }}</code></td><td>{{ $b->name }}</td><td>{{ $b->ta_rate_per_km }}</td><td>{{ $b->address ?? '-' }}</td></tr>@endforeach</tbody>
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
                <table class="table table-bordered table-sm org-dt"><thead><tr><th>Code</th><th>Section</th><th>Department</th></tr></thead>
                    <tbody>@foreach($sections as $s)<tr><td><code>{{ $s->code ?? '-' }}</code></td><td>{{ $s->name }}</td><td>{{ $s->department?->name ?? '-' }}</td></tr>@endforeach</tbody>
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
                <table class="table table-bordered table-sm org-dt"><thead><tr><th>Code</th><th>Line</th><th>Section</th></tr></thead>
                    <tbody>@foreach($lines as $l)<tr><td><code>{{ $l->code ?? '-' }}</code></td><td>{{ $l->name }}</td><td>{{ $l->section?->name ?? '-' }}</td></tr>@endforeach</tbody>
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
                <table class="table table-bordered table-sm org-dt"><thead><tr><th>Operation</th><th>Rate</th></tr></thead>
                    <tbody>@foreach($operations as $op)<tr><td>{{ $op->name }}</td><td>{{ $op->rate }}</td></tr>@endforeach</tbody>
                </table>
            </div></div>
            <div class="card mb-3"><div class="card-header bg-white fw-semibold">Skills</div><div class="card-body">
                @foreach($skills as $sk)<span class="badge bg-primary me-1 mb-1">{{ $sk->name }}</span>@endforeach
            </div></div>
            <div class="card"><div class="card-header bg-white fw-semibold">Work Processes</div><div class="card-body">
                @foreach($workProcesses as $wp)<span class="badge bg-info text-dark me-1 mb-1">{{ $wp->name }}</span>@endforeach
            </div></div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () { $('.org-dt').DataTable({ pageLength: 10 }); });
</script>
@endpush
