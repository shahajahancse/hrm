@extends('layouts.app')

@section('title', 'Lunch & Snacks')
@section('page-title', "Lunch, Snacks & Iftar — {$company->name}")

@section('content')
<div class="row g-3">
    <div class="col-md-4">
        <div class="card"><div class="card-header bg-white fw-semibold">Record Meal / Snack</div>
            <div class="card-body">
                <form action="{{ route('ops.lunch.store') }}" method="POST">@csrf
                    <div class="mb-2"><label class="form-label small">Employee *</label><select name="employee_id" class="form-select form-select-sm select2-employee" required>@foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->employee_code }} - {{ $e->full_name }}</option>@endforeach</select></div>
                    <div class="mb-2"><label class="form-label small">Meal Type *</label><select name="meal_type" class="form-select form-select-sm"><option value="lunch">Lunch</option><option value="snack_curd">Snacks / Curd</option><option value="iftar">Iftar</option></select></div>
                    <div class="row g-2 mb-3">
                        <div class="col-5"><label class="form-label small">Date *</label><input type="date" name="meal_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required></div>
                        <div class="col-3"><label class="form-label small">Qty *</label><input type="number" name="quantity" value="1" class="form-control form-control-sm" min="1" required></div>
                        <div class="col-4"><label class="form-label small">Unit Cost *</label><input type="number" step="0.01" name="unit_cost" value="80" class="form-control form-control-sm" required></div>
                    </div>
                    <button class="btn btn-primary btn-sm w-100">Save Entry</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="card"><div class="card-header bg-white fw-semibold">Meal &amp; Snack Logs</div>
            <div class="card-body">
                <table id="lunchTable" class="table table-bordered table-sm w-100">
                    <thead><tr><th>Date</th><th>Employee</th><th>Type</th><th>Qty</th><th>Unit Cost</th><th>Total</th></tr></thead>
                    <tbody>@foreach($meals as $m)<tr><td>{{ $m->meal_date->format('Y-m-d') }}</td><td>{{ $m->employee?->full_name }}</td><td>{{ $m->meal_type }}</td><td>{{ $m->quantity }}</td><td>{{ $m->unit_cost }}</td><td class="fw-bold">{{ number_format($m->total_cost, 2) }}</td></tr>@endforeach</tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script>document.addEventListener('DOMContentLoaded', () => $('#lunchTable').DataTable({ pageLength: 15 }));</script>
@endpush
