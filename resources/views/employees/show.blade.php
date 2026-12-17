@extends('layouts.app')

@section('title', "Employee 360 — {$employee->full_name}")
@section('page-title', "Employee 360: {$employee->full_name} ({$employee->employee_code})")

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <span class="badge bg-primary text-uppercase">{{ $employee->employment_type }}</span>
        <span class="badge {{ $employee->status === 'active' ? 'bg-success' : 'bg-danger' }} text-uppercase">{{ $employee->status }}</span>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('employees.id-card', $employee) }}" target="_blank" class="btn btn-sm btn-outline-info">
            <i class="fa-solid fa-id-card me-1"></i> ID Card
        </a>
        @companyCan('employees.edit')
            <a href="{{ route('employees.edit', $employee) }}" class="btn btn-sm btn-outline-dark">
                <i class="fa-solid fa-pen me-1"></i> Edit Profile
            </a>
        @endcompanyCan
        <a href="{{ route('employees.index') }}" class="btn btn-sm btn-outline-secondary">Back</a>
    </div>
</div>

@php $activeTab = request()->query('tab', 'tabOverview'); @endphp
<ul class="nav nav-tabs mb-3" role="tablist">
    <li class="nav-item"><button class="nav-link {{ $activeTab === 'tabOverview' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tabOverview" type="button">Overview</button></li>
    <li class="nav-item"><button class="nav-link {{ $activeTab === 'tabQualifications' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tabQualifications" type="button">Education &amp; Experience</button></li>
    <li class="nav-item"><button class="nav-link {{ $activeTab === 'tabDocsNominee' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tabDocsNominee" type="button">Nominees, Docs &amp; Bank</button></li>
    <li class="nav-item"><button class="nav-link {{ $activeTab === 'tabLifecycle' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tabLifecycle" type="button">Lifecycle &amp; Transfers</button></li>
</ul>

<div class="tab-content">
    <!-- Overview -->
    <div class="tab-pane fade {{ $activeTab === 'tabOverview' ? 'show active' : '' }}" id="tabOverview">
        <div class="row g-3">
            <div class="col-md-6">
                <div class="card"><div class="card-header bg-white fw-semibold">Identity &amp; Organization</div>
                    <div class="card-body">
                        <table class="table table-sm table-borderless mb-0">
                            <tr><th style="width:40%">Employee Code</th><td><code>{{ $employee->employee_code }}</code></td></tr>
                            <tr><th>Department</th><td>{{ $employee->department?->name ?? '-' }}</td></tr>
                            <tr><th>Designation</th><td>{{ $employee->designation?->name ?? '-' }}</td></tr>
                            <tr><th>Unit / Branch</th><td>{{ $employee->unit?->name ?? $employee->branch?->name ?? '-' }}</td></tr>
                            <tr><th>Section / Line</th><td>{{ $employee->section?->name ?? '-' }} / {{ $employee->line?->name ?? '-' }}</td></tr>
                            <tr><th>Join Date</th><td>{{ $employee->join_date?->format('d M Y') }}</td></tr>
                            <tr><th>Present Address</th><td>{{ $employee->present_address ?? '-' }}</td></tr>
                            <tr><th>Permanent Address</th><td>{{ $employee->permanent_address ?? '-' }}</td></tr>
                            <tr><th>Phone / Email</th><td>{{ $employee->phone ?? '-' }} / {{ $employee->email ?? '-' }}</td></tr>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card"><div class="card-header bg-white fw-semibold">Payroll &amp; Eligibility</div>
                    <div class="card-body">
                        <table class="table table-sm table-borderless mb-0">
                            <tr><th style="width:45%">Basic Salary</th><td>{{ number_format($employee->basic_salary, 2) }}</td></tr>
                            <tr><th>Gross Salary</th><td class="fw-bold text-primary">{{ number_format($employee->gross_salary, 2) }}</td></tr>
                            <tr><th>OT / Com. OT Eligible</th><td>{{ $employee->ot_eligible ? 'Yes' : 'No' }} / {{ $employee->com_ot_eligible ? 'Yes' : 'No' }}</td></tr>
                            <tr><th>PF Member</th><td>{{ $employee->is_pf_member ? 'Yes' : 'No' }}</td></tr>
                            <tr><th>Biometric / Card ID</th><td>{{ $employee->biometric_id ?? '-' }}</td></tr>
                            <tr><th>Payment Method</th><td><span class="badge bg-info text-dark text-uppercase">{{ $employee->payment_type ?? 'cash' }}</span> {{ $employee->bank_name ? "({$employee->bank_name}: {$employee->bank_account_no})" : ($employee->bank_account_no ?? '') }}</td></tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Qualifications -->
    <div class="tab-pane fade {{ $activeTab === 'tabQualifications' ? 'show active' : '' }}" id="tabQualifications">
        <div class="row g-3">
            <div class="col-md-4">
                <div class="card"><div class="card-header bg-white fw-semibold">Education</div>
                    <div class="card-body">
                        <form action="{{ route('employees.submodules.store', [$employee, 'education']) }}" method="POST" class="row g-2 mb-3">@csrf
                            <div class="col-5"><input type="text" name="degree" class="form-control form-control-sm" placeholder="Degree *" required></div>
                            <div class="col-5"><input type="text" name="institution" class="form-control form-control-sm" placeholder="Institution *" required></div>
                            <div class="col-2"><button class="btn btn-primary btn-sm w-100">+</button></div>
                        </form>
                        <ul class="list-group list-group-flush small">
                            @forelse($employee->educations as $ed)
                                <li class="list-group-item px-0">{{ $ed->degree }} — {{ $ed->institution }}</li>
                            @empty
                                <li class="list-group-item px-0 text-muted">No education records.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card"><div class="card-header bg-white fw-semibold">Job Experience</div>
                    <div class="card-body">
                        <form action="{{ route('employees.submodules.store', [$employee, 'experience']) }}" method="POST" class="row g-2 mb-3">@csrf
                            <div class="col-5"><input type="text" name="company_name" class="form-control form-control-sm" placeholder="Company *" required></div>
                            <div class="col-5"><input type="text" name="designation" class="form-control form-control-sm" placeholder="Designation *" required></div>
                            <div class="col-2"><button class="btn btn-primary btn-sm w-100">+</button></div>
                        </form>
                        <ul class="list-group list-group-flush small">
                            @forelse($employee->experiences as $ex)
                                <li class="list-group-item px-0">{{ $ex->designation }} at {{ $ex->company_name }}</li>
                            @empty
                                <li class="list-group-item px-0 text-muted">No experience records.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card"><div class="card-header bg-white fw-semibold">Training</div>
                    <div class="card-body">
                        <form action="{{ route('employees.submodules.store', [$employee, 'training']) }}" method="POST" class="row g-2 mb-3">@csrf
                            <div class="col-6"><input type="text" name="title" class="form-control form-control-sm" placeholder="Training Title *" required></div>
                            <div class="col-4"><input type="text" name="provider" class="form-control form-control-sm" placeholder="Provider"></div>
                            <div class="col-2"><button class="btn btn-primary btn-sm w-100">+</button></div>
                        </form>
                        <ul class="list-group list-group-flush small">
                            @forelse($employee->trainings as $tr)
                                <li class="list-group-item px-0">{{ $tr->title }} {{ $tr->provider ? "({$tr->provider})" : '' }}</li>
                            @empty
                                <li class="list-group-item px-0 text-muted">No training records.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Nominees, Docs & Bank -->
    <div class="tab-pane fade {{ $activeTab === 'tabDocsNominee' ? 'show active' : '' }}" id="tabDocsNominee">
        <div class="row g-3">
            <div class="col-md-4">
                <div class="card"><div class="card-header bg-white fw-semibold">Nominees</div>
                    <div class="card-body">
                        <form action="{{ route('employees.submodules.store', [$employee, 'nominee']) }}" method="POST" class="mb-3">@csrf
                            <input type="text" name="name" class="form-control form-control-sm mb-1" placeholder="Nominee Name *" required>
                            <div class="row g-1 mb-1">
                                <div class="col-7">
                                    <select name="relation" class="form-select form-select-sm" required>
                                        <option value="">-- Relation * --</option>
                                        @foreach(['Father', 'Mother', 'Spouse (Wife / Husband)', 'Son', 'Daughter', 'Brother', 'Sister', 'Uncle', 'Aunt', 'Other'] as $rel)
                                            <option value="{{ $rel }}">{{ $rel }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-5">
                                    <div class="input-group input-group-sm">
                                        <input type="number" name="share_percentage" class="form-control form-control-sm" value="100" min="1" max="100" title="Share %" required>
                                        <span class="input-group-text">%</span>
                                    </div>
                                </div>
                            </div>
                            <div class="row g-1 mb-2">
                                <div class="col-6"><input type="text" name="phone" class="form-control form-control-sm" placeholder="Phone"></div>
                                <div class="col-6"><input type="text" name="nid_no" class="form-control form-control-sm" placeholder="NID / Birth Cert."></div>
                            </div>
                            <button class="btn btn-primary btn-sm w-100">Add Nominee</button>
                        </form>
                        @forelse($employee->nominees as $nom)
                            <div class="small border-bottom py-1">
                                <strong>{{ $nom->name }}</strong> ({{ $nom->relation }} — {{ $nom->share_percentage }}%)
                                @if($nom->phone || $nom->nid_no)
                                    <div class="text-muted" style="font-size: 0.78rem;">
                                        {{ $nom->phone ? "Ph: {$nom->phone}" : '' }}
                                        {{ $nom->nid_no ? " | NID: {$nom->nid_no}" : '' }}
                                    </div>
                                @endif
                            </div>
                        @empty
                            <div class="small text-muted">No nominee records.</div>
                        @endforelse
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card"><div class="card-header bg-white fw-semibold">Documents</div>
                    <div class="card-body">
                        <form action="{{ route('employees.submodules.store', [$employee, 'document']) }}" method="POST" enctype="multipart/form-data" class="mb-3">@csrf
                            <input type="text" name="title" class="form-control form-control-sm mb-1" placeholder="Document Title *" required>
                            <input type="file" name="file" class="form-control form-control-sm mb-2" required>
                            <button class="btn btn-primary btn-sm w-100">Upload Document</button>
                        </form>
                        @foreach($employee->documents as $doc)<div class="small border-bottom py-1"><a href="{{ asset('storage/'.$doc->file_path) }}" target="_blank">{{ $doc->title }}</a></div>@endforeach
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card"><div class="card-header bg-white fw-semibold">Bank Accounts</div>
                    <div class="card-body">
                        <form action="{{ route('employees.submodules.store', [$employee, 'bank']) }}" method="POST" class="mb-3">@csrf
                            <input type="text" name="bank_name" class="form-control form-control-sm mb-1" placeholder="Bank Name *" required>
                            <input type="text" name="account_name" class="form-control form-control-sm mb-1" placeholder="Account Title *" required>
                            <input type="text" name="account_number" class="form-control form-control-sm mb-2" placeholder="Account No *" required>
                            <button class="btn btn-primary btn-sm w-100">Add Bank</button>
                        </form>
                        @foreach($employee->bankAccounts as $bk)<div class="small border-bottom py-1">{{ $bk->bank_name }} — <code>{{ $bk->account_number }}</code></div>@endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Lifecycle & Transfers -->
    <div class="tab-pane fade {{ $activeTab === 'tabLifecycle' ? 'show active' : '' }}" id="tabLifecycle">
        <div class="row g-3">
            <div class="col-md-6">
                <div class="card mb-3"><div class="card-header bg-white fw-semibold">Increment</div>
                    <div class="card-body">
                        <form action="{{ route('employees.lifecycle.store', [$employee, 'increment']) }}" method="POST" class="row g-2 mb-2">@csrf
                            <div class="col-4"><input type="number" step="0.01" name="increment_amount" class="form-control form-control-sm" placeholder="Amount *" required></div>
                            <div class="col-4"><input type="date" name="effective_date" class="form-control form-control-sm" value="{{ now()->format('Y-m-d') }}" required></div>
                            <div class="col-4"><button class="btn btn-primary btn-sm w-100">Apply Increment</button></div>
                        </form>
                        @foreach($employee->increments as $inc)
                            <div class="small border-bottom py-1">{{ $inc->effective_date->format('Y-m-d') }}: +{{ $inc->increment_amount }} &rarr; <strong>{{ $inc->new_gross }}</strong></div>
                        @endforeach
                    </div>
                </div>
                <div class="card"><div class="card-header bg-white fw-semibold">Promotion</div>
                    <div class="card-body">
                        <form action="{{ route('employees.lifecycle.store', [$employee, 'promotion']) }}" method="POST" class="row g-2 mb-2">@csrf
                            <div class="col-5">
                                <select name="to_designation_id" class="form-select form-select-sm" required>
                                    @foreach($designations as $des)<option value="{{ $des->id }}">{{ $des->name }}</option>@endforeach
                                </select>
                            </div>
                            <div class="col-4"><input type="date" name="effective_date" class="form-control form-control-sm" value="{{ now()->format('Y-m-d') }}" required></div>
                            <div class="col-3"><button class="btn btn-primary btn-sm w-100">Promote</button></div>
                        </form>
                        @foreach($employee->promotions as $pro)
                            <div class="small border-bottom py-1">{{ $pro->effective_date->format('Y-m-d') }}: {{ $pro->fromDesignation?->name ?? '-' }} &rarr; <strong>{{ $pro->toDesignation?->name }}</strong></div>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card mb-3"><div class="card-header bg-white fw-semibold">Transfer (Unit / Branch / Dept)</div>
                    <div class="card-body">
                        <form action="{{ route('employees.lifecycle.store', [$employee, 'transfer']) }}" method="POST" class="row g-2 mb-2">@csrf
                            <div class="col-4">
                                <select name="transfer_type" class="form-select form-select-sm" required>
                                    <option value="department">Department</option>
                                    <option value="unit">Unit</option>
                                    <option value="branch">Branch</option>
                                </select>
                            </div>
                            <div class="col-4">
                                <select name="to_department_id" class="form-select form-select-sm">
                                    <option value="">-- Dept --</option>
                                    @foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach
                                </select>
                            </div>
                            <div class="col-4"><input type="date" name="effective_date" class="form-control form-control-sm" value="{{ now()->format('Y-m-d') }}" required></div>
                            <div class="col-12"><button class="btn btn-primary btn-sm w-100">Record Transfer</button></div>
                        </form>
                        @foreach($employee->transfers as $tr)
                            <div class="small border-bottom py-1">{{ $tr->effective_date->format('Y-m-d') }} ({{ $tr->transfer_type }}): {{ $tr->fromDepartment?->name ?? '-' }} &rarr; {{ $tr->toDepartment?->name ?? '-' }}</div>
                        @endforeach
                    </div>
                </div>
                <div class="card"><div class="card-header bg-white fw-semibold text-danger">Exit / Resignation / Termination</div>
                    <div class="card-body">
                        <form action="{{ route('employees.lifecycle.store', [$employee, 'exit']) }}" method="POST" class="row g-2 mb-2">@csrf
                            <div class="col-4">
                                <select name="exit_type" class="form-select form-select-sm" required>
                                    <option value="resigned">Resigned</option>
                                    <option value="terminated">Terminated</option>
                                    <option value="left">Left</option>
                                    <option value="retired">Retired</option>
                                </select>
                            </div>
                            <div class="col-4"><input type="date" name="exit_date" class="form-control form-control-sm" value="{{ now()->format('Y-m-d') }}" required></div>
                            <div class="col-4"><button class="btn btn-danger btn-sm w-100">Record Exit</button></div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
