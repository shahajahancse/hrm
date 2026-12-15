@extends('layouts.app')

@section('title', 'Welfare & Discipline')
@section('page-title', "Employee Welfare & Discipline — {$company->name}")

@section('content')
<div class="row g-3">
    <div class="col-md-6">
        <div class="card mb-3"><div class="card-header bg-white fw-semibold">Welfare Support (Education / Funeral / Medical)</div>
            <div class="card-body">
                <form action="{{ route('welfare.store') }}" method="POST" class="row g-2">@csrf
                    <div class="col-6"><select name="employee_id" class="form-select form-select-sm select2-employee" required>@foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->employee_code }} - {{ $e->full_name }}</option>@endforeach</select></div>
                    <div class="col-6"><select name="support_type" class="form-select form-select-sm"><option value="children_education">Children Education</option><option value="funeral">Funeral Support</option><option value="medical">Medical Support</option></select></div>
                    <div class="col-4"><input type="number" step="0.01" name="amount" class="form-control form-control-sm" placeholder="Amount *" required></div>
                    <div class="col-4"><input type="date" name="request_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required></div>
                    <div class="col-4"><button class="btn btn-primary btn-sm w-100">Submit Request</button></div>
                </form>
            </div>
        </div>
        <div class="card"><div class="card-body">
            <table class="table table-bordered table-sm"><thead><tr><th>Employee</th><th>Type</th><th>Amount</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>@foreach($welfares as $w)
                    <tr><td>{{ $w->employee?->full_name }}</td><td>{{ str_replace('_', ' ', ucfirst($w->support_type)) }}</td><td>{{ number_format($w->amount, 2) }}</td><td><span class="badge bg-{{ $w->status === 'approved' ? 'success' : 'warning text-dark' }}">{{ $w->status }}</span></td>
                    <td>@if($w->status === 'pending')<form action="{{ route('welfare.approve', $w) }}" method="POST">@csrf<button class="btn btn-sm btn-success py-0 px-2">Approve</button></form>@endif</td></tr>
                @endforeach</tbody>
            </table>
        </div></div>
    </div>

    <div class="col-md-6">
        <div class="card mb-3"><div class="card-header bg-white fw-semibold">Recognition, Penalty &amp; Departmental Cases</div>
            <div class="card-body">
                <form action="{{ route('discipline.store') }}" method="POST" class="row g-2">@csrf
                    <div class="col-6"><select name="employee_id" class="form-select form-select-sm select2-employee" required>@foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->employee_code }} - {{ $e->full_name }}</option>@endforeach</select></div>
                    <div class="col-6"><select name="record_type" class="form-select form-select-sm"><option value="rewarding">Rewarding</option><option value="innovation">Innovation</option><option value="departmental_case">Departmental Case</option><option value="penalty">Penalty</option><option value="warning">Warning</option><option value="complaint">Complaint</option></select></div>
                    <div class="col-5"><input type="text" name="title" class="form-control form-control-sm" placeholder="Title *" required></div>
                    <div class="col-4"><input type="date" name="incident_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required></div>
                    <div class="col-3"><button class="btn btn-dark btn-sm w-100">Save</button></div>
                </form>
            </div>
        </div>
        <div class="card"><div class="card-body">
            <table class="table table-bordered table-sm"><thead><tr><th>Date</th><th>Employee</th><th>Type</th><th>Title</th></tr></thead>
                <tbody>@foreach($records as $r)
                    <tr><td>{{ $r->incident_date->format('Y-m-d') }}</td><td>{{ $r->employee?->full_name }}</td><td><span class="badge bg-secondary">{{ $r->record_type }}</span></td><td>{{ $r->title }}</td></tr>
                @endforeach</tbody>
            </table>
        </div></div>
    </div>
</div>
@endsection
