@extends('layouts.app')

@section('title', 'Requisitions')
@section('page-title', "Bill, Mobile & Travel Requisitions — {$company->name}")

@section('content')
<div class="row g-3">
    <div class="col-md-4">
        <div class="card"><div class="card-header bg-white fw-semibold">New Requisition</div>
            <div class="card-body">
                <form action="{{ route('ops.req.store') }}" method="POST">@csrf
                    <div class="mb-2"><label class="form-label small">Employee *</label><select name="employee_id" class="form-select form-select-sm select2-employee" required>@foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->full_name }}</option>@endforeach</select></div>
                    <div class="mb-2"><label class="form-label small">Type *</label><select name="req_type" class="form-select form-select-sm"><option value="bill">Bill Requisition</option><option value="mobile_bill">Mobile Bill</option><option value="travel">Travel Expense</option><option value="store_purchase">Store Purchase</option></select></div>
                    <div class="mb-2"><label class="form-label small">Title *</label><input type="text" name="title" class="form-control form-control-sm" required></div>
                    <div class="row g-2 mb-3">
                        <div class="col-6"><label class="form-label small">Amount *</label><input type="number" step="0.01" name="amount" class="form-control form-control-sm" required></div>
                        <div class="col-6"><label class="form-label small">Date *</label><input type="date" name="req_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required></div>
                    </div>
                    <button class="btn btn-primary btn-sm w-100">Submit Requisition</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="card"><div class="card-header bg-white fw-semibold">Requisition Queue</div>
            <div class="card-body">
                <table id="reqTable" class="table table-bordered table-sm w-100">
                    <thead><tr><th>Date</th><th>Employee</th><th>Type</th><th>Title</th><th>Amount</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>@foreach($requisitions as $rq)<tr><td>{{ $rq->req_date->format('Y-m-d') }}</td><td>{{ $rq->employee?->full_name }}</td><td>{{ $rq->req_type }}</td><td>{{ $rq->title }}</td><td>{{ number_format($rq->amount, 2) }}</td><td><span class="badge bg-{{ $rq->status === 'approved' ? 'success' : 'warning text-dark' }}">{{ $rq->status }}</span></td>
                        <td>@if($rq->status === 'pending')<form action="{{ route('ops.req.approve', $rq) }}" method="POST">@csrf<button class="btn btn-sm btn-success py-0 px-2">Approve</button></form>@endif</td></tr>@endforeach</tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script>document.addEventListener('DOMContentLoaded', () => $('#reqTable').DataTable({ pageLength: 15 }));</script>
@endpush
