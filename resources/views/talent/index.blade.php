@extends('layouts.app')

@section('title', 'KPI, Appraisal & Recruitment')
@section('page-title', "KPI, Appraisal & Recruitment — {$company->name}")

@section('content')
<div class="row g-3">
    <div class="col-md-6">
        <div class="card mb-3"><div class="card-header bg-white fw-semibold">KPI &amp; Performance Appraisal</div>
            <div class="card-body">
                <form action="{{ route('talent.kpi.store') }}" method="POST" class="row g-2">@csrf
                    <div class="col-6"><select name="employee_id" class="form-select form-select-sm select2-employee" required>@foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->full_name }}</option>@endforeach</select></div>
                    <div class="col-3"><input type="text" name="review_period" value="2026-Q4" class="form-control form-control-sm" required></div>
                    <div class="col-3"><select name="goal_type" class="form-select form-select-sm"><option value="main">Main Goal</option><option value="incidental">Incidental</option><option value="variable">Variable</option></select></div>
                    <div class="col-6"><input type="text" name="kpi_title" class="form-control form-control-sm" placeholder="KPI Title *" required></div>
                    <div class="col-2"><input type="number" name="target_score" value="100" class="form-control form-control-sm" required></div>
                    <div class="col-2"><input type="number" name="achieved_score" value="85" class="form-control form-control-sm" required></div>
                    <div class="col-2"><button class="btn btn-primary btn-sm w-100">Save</button></div>
                </form>
            </div>
        </div>
        <div class="card"><div class="card-body">
            <table class="table table-bordered table-sm"><thead><tr><th>Period</th><th>Employee</th><th>Type</th><th>KPI</th><th>Score</th></tr></thead>
                <tbody>@foreach($kpis as $k)<tr><td>{{ $k->review_period }}</td><td>{{ $k->employee?->full_name }}</td><td>{{ $k->goal_type }}</td><td>{{ $k->kpi_title }}</td><td><strong>{{ $k->achieved_score }}</strong> / {{ $k->target_score }}</td></tr>@endforeach</tbody>
            </table>
        </div></div>
    </div>

    <div class="col-md-6">
        <div class="card mb-3"><div class="card-header bg-white fw-semibold">Recruitment / Job Posts &amp; Candidates</div>
            <div class="card-body">
                <form action="{{ route('talent.jobs.store') }}" method="POST" class="row g-2 mb-3">@csrf
                    <div class="col-5"><input type="text" name="title" class="form-control form-control-sm" placeholder="Job Title *" required></div>
                    <div class="col-3"><select name="department_id" class="form-select form-select-sm"><option value="">-- Dept --</option>@foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</select></div>
                    <div class="col-2"><input type="number" name="vacancies" value="1" class="form-control form-control-sm" required></div>
                    <div class="col-2"><button class="btn btn-outline-primary btn-sm w-100">Post</button></div>
                </form>
                <form action="{{ route('talent.apps.store') }}" method="POST" class="row g-2">@csrf
                    <div class="col-4"><select name="job_post_id" class="form-select form-select-sm" required>@foreach($jobs as $j)<option value="{{ $j->id }}">{{ $j->title }}</option>@endforeach</select></div>
                    <div class="col-3"><input type="text" name="applicant_name" class="form-control form-control-sm" placeholder="Candidate *" required></div>
                    <div class="col-3"><input type="email" name="email" class="form-control form-control-sm" placeholder="Email *" required></div>
                    <div class="col-2"><button class="btn btn-primary btn-sm w-100">Add</button></div>
                    <input type="hidden" name="stage" value="applied">
                </form>
            </div>
        </div>
        <div class="card"><div class="card-body">
            <table class="table table-bordered table-sm"><thead><tr><th>Job</th><th>Candidate</th><th>Email</th><th>Stage</th></tr></thead>
                <tbody>@foreach($applications as $app)<tr><td>{{ $app->jobPost?->title }}</td><td>{{ $app->applicant_name }}</td><td>{{ $app->email }}</td><td><span class="badge bg-info text-dark text-uppercase">{{ $app->stage }}</span></td></tr>@endforeach</tbody>
            </table>
        </div></div>
    </div>
</div>
@endsection
