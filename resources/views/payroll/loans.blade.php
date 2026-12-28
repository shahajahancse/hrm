@extends('layouts.app')

@section('title', 'Loans & Advance')
@section('page-title', "Loans & Advance / Due — {$company->name}")

@section('content')
<div class="row g-3">
    <div class="col-md-4">
        <div class="card"><div class="card-header bg-white fw-semibold">Disburse Loan / Advance / Due</div>
            <div class="card-body">
                <form action="{{ route('loans.store') }}" method="POST">@csrf
                    <div class="mb-2"><label class="form-label small">Employee *</label>
                        <select name="employee_id" class="form-select form-select-sm select2-employee" required>
                            @foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->employee_code }} - {{ $e->full_name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="mb-2"><label class="form-label small">Type *</label>
                        <select name="loan_type" class="form-select form-select-sm">
                            <option value="advance">Advance Salary</option>
                            <option value="personal">Personal Loan</option>
                            <option value="due">Due Amount</option>
                            <option value="pf_loan">PF Loan</option>
                        </select>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6"><label class="form-label small">Amount *</label><input type="number" step="0.01" name="amount" class="form-control form-control-sm" required></div>
                        <div class="col-6"><label class="form-label small">Monthly Inst. *</label><input type="number" step="0.01" name="monthly_installment" class="form-control form-control-sm" required></div>
                    </div>
                    <div class="mb-3"><label class="form-label small">Disbursement Date *</label><input type="date" name="disbursement_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required></div>
                    <button class="btn btn-primary btn-sm w-100">Save Loan</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="card"><div class="card-body">
            <table class="table table-bordered table-sm">
                <thead><tr><th>Employee</th><th>Type</th><th>Amount</th><th>Paid</th><th>Remaining</th><th>Inst./Mo</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>@foreach($loans as $l)
                    <tr>
                        <td>{{ $l->employee?->full_name }}</td>
                        <td><span class="badge bg-info text-dark text-uppercase">{{ $l->loan_type }}</span></td>
                        <td>{{ number_format($l->amount, 2) }}</td>
                        <td>{{ number_format($l->paid_amount, 2) }}</td>
                        <td class="fw-bold">{{ number_format($l->remaining_balance, 2) }}</td>
                        <td>{{ number_format($l->monthly_installment, 2) }}</td>
                        <td><span class="badge bg-{{ $l->status === 'settled' ? 'success' : 'warning text-dark' }} text-uppercase">{{ $l->status }}</span></td>
                        <td class="text-nowrap">
                            @if($l->status !== 'settled')
                                <form action="{{ route('loans.settle', $l) }}" method="POST" class="d-inline" onsubmit="return confirm('Mark this loan as settled?')">@csrf<button class="btn btn-sm btn-outline-success py-0 px-2" title="Settle">Settle</button></form>
                            @endif
                            <form action="{{ route('loans.destroy', $l) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this loan record?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger py-0 px-2" title="Delete"><i class="fa-solid fa-trash"></i></button></form>
                        </td>
                    </tr>
                @endforeach</tbody>
            </table>
        </div></div>
    </div>
</div>
@endsection
