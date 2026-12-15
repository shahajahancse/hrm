@extends('layouts.app')

@section('title', 'Recruitment / ATS')
@section('page-title', "Recruitment & Applicant Tracking — {$company->name}")

@section('content')
<div class="row g-3">
    <div class="col-md-4">
        <div class="card mb-3"><div class="card-header bg-white fw-semibold">Publish Job Post</div>
            <div class="card-body">
                <form action="{{ route('talent.jobs.store') }}" method="POST" class="row g-2">@csrf
                    <div class="col-12"><input type="text" name="title" class="form-control form-control-sm" placeholder="Job Title *" required></div>
                    <div class="col-7"><select name="department_id" class="form-select form-select-sm"><option value="">-- Dept --</option>@foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</select></div>
                    <div class="col-5"><input type="number" name="vacancies" value="1" class="form-control form-control-sm" required></div>
                    <div class="col-12"><button class="btn btn-outline-primary btn-sm w-100">Publish Job</button></div>
                </form>
            </div>
        </div>
        <div class="card"><div class="card-header bg-white fw-semibold">Add Candidate</div>
            <div class="card-body">
                <form action="{{ route('talent.apps.store') }}" method="POST">@csrf
                    <select name="job_post_id" class="form-select form-select-sm mb-2" required>@foreach($jobs as $j)<option value="{{ $j->id }}">{{ $j->title }}</option>@endforeach</select>
                    <input type="text" name="applicant_name" class="form-control form-control-sm mb-2" placeholder="Candidate Name *" required>
                    <input type="email" name="email" class="form-control form-control-sm mb-2" placeholder="Email *" required>
                    <input type="hidden" name="stage" value="applied">
                    <button class="btn btn-primary btn-sm w-100">Add Candidate</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="card"><div class="card-header bg-white fw-semibold">Job Applications</div>
            <div class="card-body">
                <table id="atsTable" class="table table-bordered table-sm w-100">
                    <thead><tr><th>Job Post</th><th>Candidate</th><th>Email</th><th>Stage</th></tr></thead>
                    <tbody>@foreach($applications as $app)<tr><td>{{ $app->jobPost?->title }}</td><td>{{ $app->applicant_name }}</td><td>{{ $app->email }}</td>
                        <td>
                            <form action="{{ route('talent.apps.stage', $app) }}" method="POST">@csrf @method('PATCH')
                                <select name="stage" class="form-select form-select-sm" onchange="this.form.submit()">
                                    @foreach(['applied', 'shortlisted', 'interview', 'offered', 'hired', 'rejected'] as $st)
                                        <option value="{{ $st }}" @selected($app->stage === $st)>{{ ucfirst($st) }}</option>
                                    @endforeach
                                </select>
                            </form>
                        </td>
                    </tr>@endforeach</tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script>document.addEventListener('DOMContentLoaded', () => $('#atsTable').DataTable({ pageLength: 15 }));</script>
@endpush
