@extends('layouts.app')

@section('title', 'Piece-Rate Production')
@section('page-title', "Piece-Rate Production Logs — {$company->name}")

@section('content')
<div class="row g-3">
    <div class="col-md-4">
        <div class="card"><div class="card-header bg-white fw-semibold">Record Production</div>
            <div class="card-body">
                <form action="{{ route('payroll.production.store') }}" method="POST">@csrf
                    <div class="mb-2"><label class="form-label small">Employee *</label>
                        <select name="employee_id" class="form-select form-select-sm select2-employee" required>
                            @foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->employee_code }} - {{ $e->full_name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="mb-2"><label class="form-label small">Operation *</label>
                        <select name="operation_id" class="form-select form-select-sm" required>
                            @foreach($operations as $op)<option value="{{ $op->id }}">{{ $op->name }} (Rate: {{ $op->rate }})</option>@endforeach
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6"><label class="form-label small">Date *</label><input type="date" name="production_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required></div>
                        <div class="col-6"><label class="form-label small">Qty *</label><input type="number" name="quantity" class="form-control form-control-sm" min="1" required></div>
                    </div>
                    <button class="btn btn-primary btn-sm w-100">Save Production</button>
                </form>
            </div>
        </div>
        <div class="card mt-3"><div class="card-header bg-white fw-semibold">Add Piece-Rate Operation</div>
            <div class="card-body">
                <form action="{{ route('payroll.operations.store') }}" method="POST" class="row g-2">@csrf
                    <div class="col-7"><input type="text" name="name" class="form-control form-control-sm" placeholder="Operation Name *" required></div>
                    <div class="col-5"><input type="number" step="0.01" name="rate" class="form-control form-control-sm" placeholder="Rate *" required></div>
                    <div class="col-12"><button class="btn btn-outline-primary btn-sm w-100">Add Operation</button></div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="card"><div class="card-body">
            <table class="table table-bordered table-sm">
                <thead><tr><th>Date</th><th>Employee</th><th>Operation</th><th>Qty</th><th>Rate</th><th>Total</th><th>Action</th></tr></thead>
                <tbody>@foreach($logs as $l)
                    <tr><td>{{ $l->production_date->format('Y-m-d') }}</td><td>{{ $l->employee?->full_name }}</td><td>{{ $l->operation?->name }}</td><td>{{ $l->quantity }}</td><td>{{ $l->rate }}</td><td class="fw-bold">{{ number_format($l->total_amount, 2) }}</td><td><form action="{{ route('payroll.production.destroy', $l) }}" method="POST" onsubmit="return confirm('Delete this production log?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger py-0 px-2"><i class="fa-solid fa-trash"></i></button></form></td></tr>
                @endforeach</tbody>
            </table>
        </div></div>
    </div>
</div>
@endsection
