@extends('layouts.app')

@section('title', 'KPI & Appraisal')
@section('page-title', "KPI & Performance Appraisal — {$company->name}")

@section('content')
<div class="row g-3">
    <div class="col-md-4">
        <div class="card"><div class="card-header bg-white fw-semibold">Record KPI / Appraisal</div>
            <div class="card-body">
                <form action="{{ route('talent.kpi.store') }}" method="POST">@csrf
                    <div class="mb-2"><label class="form-label small">Employee *</label><select name="employee_id" class="form-select form-select-sm select2-employee" required>@foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->full_name }}</option>@endforeach</select></div>
                    <div class="row g-2 mb-2">
                        <div class="col-6"><label class="form-label small">Period *</label><input type="text" name="review_period" value="2026-Q4" class="form-control form-control-sm" required></div>
                        <div class="col-6"><label class="form-label small">Goal Type *</label><select name="goal_type" class="form-select form-select-sm"><option value="main">Main Goal</option><option value="incidental">Incidental</option><option value="variable">Variable</option></select></div>
                    </div>
                    <div class="mb-2"><label class="form-label small">KPI Title *</label><input type="text" name="kpi_title" class="form-control form-control-sm" required></div>
                    <div class="row g-2 mb-3">
                        <div class="col-6"><label class="form-label small">Target *</label><input type="number" name="target_score" value="100" class="form-control form-control-sm" required></div>
                        <div class="col-6"><label class="form-label small">Achieved *</label><input type="number" name="achieved_score" value="85" class="form-control form-control-sm" required></div>
                    </div>
                    <button class="btn btn-primary btn-sm w-100">Save Appraisal</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="card"><div class="card-header bg-white fw-semibold">Appraisal Records</div>
            <div class="card-body">
                <table id="kpiTable" class="table table-bordered table-sm w-100">
                    <thead><tr><th>Period</th><th>Employee</th><th>Type</th><th>KPI</th><th>Score</th></tr></thead>
                    <tbody>@foreach($kpis as $k)<tr><td>{{ $k->review_period }}</td><td>{{ $k->employee?->full_name }}</td><td>{{ ucfirst($k->goal_type) }}</td><td>{{ $k->kpi_title }}</td><td><strong>{{ $k->achieved_score }}</strong> / {{ $k->target_score }}</td></tr>@endforeach</tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script>document.addEventListener('DOMContentLoaded', () => $('#kpiTable').DataTable({ pageLength: 15 }));</script>
@endpush
