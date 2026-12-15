@extends('layouts.app')

@section('title', 'Assets & Accessories')
@section('page-title', "Assets & Accessories — {$company->name}")

@section('content')
<div class="row g-3">
    <div class="col-md-4">
        <div class="card"><div class="card-header bg-white fw-semibold">Register / Assign Asset</div>
            <div class="card-body">
                <form action="{{ route('ops.assets.store') }}" method="POST">@csrf
                    <div class="mb-2"><label class="form-label small">Asset Name *</label><input type="text" name="name" class="form-control form-control-sm" required></div>
                    <div class="mb-2"><label class="form-label small">Asset Code *</label><input type="text" name="asset_code" class="form-control form-control-sm" required></div>
                    <div class="mb-2"><label class="form-label small">Category *</label><input type="text" name="category" value="IT" class="form-control form-control-sm" required></div>
                    <div class="mb-3"><label class="form-label small">Assign To</label><select name="assigned_employee_id" class="form-select form-select-sm select2-employee"><option value="">-- Unassigned --</option>@foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->full_name }}</option>@endforeach</select></div>
                    <button class="btn btn-primary btn-sm w-100">Save Asset</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="card"><div class="card-header bg-white fw-semibold">Asset Registry</div>
            <div class="card-body">
                <table id="assetsTable" class="table table-bordered table-sm w-100">
                    <thead><tr><th>Code</th><th>Asset</th><th>Category</th><th>Assigned To</th><th>Status</th></tr></thead>
                    <tbody>@foreach($assets as $a)<tr><td><code>{{ $a->asset_code }}</code></td><td>{{ $a->name }}</td><td>{{ $a->category }}</td><td>{{ $a->employee?->full_name ?? '-' }}</td><td><span class="badge bg-info text-dark text-uppercase">{{ $a->status }}</span></td></tr>@endforeach</tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script>document.addEventListener('DOMContentLoaded', () => $('#assetsTable').DataTable({ pageLength: 15 }));</script>
@endpush
