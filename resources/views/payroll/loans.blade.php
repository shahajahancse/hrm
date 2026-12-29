@extends('layouts.app')

@section('title', 'Loans & Advance')
@section('page-title', "Loans & Advance / Due — {$company->name}")

@section('content')
<div class="row g-3">
    <div class="col-md-4">
        <div class="card"><div class="card-header bg-white fw-semibold py-2">Disburse Loan / Advance / Due</div>
            <div class="card-body pt-2">
                <form action="{{ route('loans.store') }}" method="POST">@csrf
                    <div class="mb-2"><label class="form-label small mb-1">Employee *</label>
                        <select name="employee_id" class="form-select form-select-sm select2-employee" required>
                            @foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->employee_code }} - {{ $e->full_name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="mb-2"><label class="form-label small mb-1">Type *</label>
                        <select name="loan_type" class="form-select form-select-sm">
                            <option value="advance">Advance Salary</option>
                            <option value="personal">Personal Loan</option>
                            <option value="due">Due Amount</option>
                            <option value="pf_loan">PF Loan</option>
                        </select>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-4"><label class="form-label small mb-1">Amount *</label><input type="number" step="0.01" name="amount" id="loanAmt" class="form-control form-control-sm" required></div>
                        <div class="col-4"><label class="form-label small mb-1">Months</label><input type="number" min="1" max="120" name="total_installments" id="loanMonths" class="form-control form-control-sm" placeholder="e.g. 3"></div>
                        <div class="col-4"><label class="form-label small mb-1">Inst./Mo (৳) *</label><input type="number" step="0.01" name="monthly_installment" id="loanInst" class="form-control form-control-sm" required></div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6"><label class="form-label small mb-1">Paid / Disb. Date *</label><input type="date" name="disbursement_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required></div>
                        <div class="col-6"><label class="form-label small mb-1">Deduct From Month *</label><input type="month" name="deduct_from_month" value="{{ now()->format('Y-m') }}" class="form-control form-control-sm" required></div>
                    </div>
                    <button class="btn btn-primary btn-sm w-100">Save Loan</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="card"><div class="card-body">
            <table class="table table-bordered table-sm" style="font-size:12px;">
                <thead><tr><th>Employee</th><th>Type</th><th>Amount</th><th>Paid</th><th>Remaining</th><th>Inst./Mo</th><th>Paid Date</th><th>Deduct From</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>@foreach($loans as $l)
                    <tr>
                        <td>{{ $l->employee?->full_name }}</td>
                        <td><span class="badge bg-info text-dark text-uppercase">{{ $l->loan_type }}</span></td>
                        <td>{{ number_format($l->amount, 2) }}</td>
                        <td>{{ number_format($l->paid_amount, 2) }}</td>
                        <td class="fw-bold">{{ number_format($l->remaining_balance, 2) }}</td>
                        <td>{{ number_format($l->monthly_installment, 2) }}@if($l->total_installments) <span class="text-muted">({{ $l->total_installments }}m)</span>@endif</td>
                        <td class="text-nowrap">{{ $l->disbursement_date?->format('Y-m-d') }}</td>
                        <td class="text-nowrap">{{ $l->deduct_from_month ?: $l->disbursement_date?->format('Y-m') }}</td>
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

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const amtEl = document.getElementById('loanAmt');
    const monEl = document.getElementById('loanMonths');
    const instEl = document.getElementById('loanInst');

    function recalcInst() {
        const amt = parseFloat(amtEl?.value || 0);
        const mos = parseInt(monEl?.value || 0, 10);
        if (amt > 0 && mos > 0 && instEl) {
            instEl.value = (amt / mos).toFixed(2);
        }
    }

    amtEl?.addEventListener('input', recalcInst);
    monEl?.addEventListener('input', recalcInst);
});
</script>
@endpush
