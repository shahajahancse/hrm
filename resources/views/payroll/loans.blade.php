@extends('layouts.app')

@section('title', 'Loans & Advance')
@section('page-title', "Loans & Advance / Due — {$company->name}")

@section('content')
<div class="row g-3">
    <div class="col-lg-4">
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
                    <div class="row g-2 mb-1">
                        <div class="col-4"><label class="form-label small mb-1">Amount *</label><input type="number" step="0.01" name="amount" id="loanAmt" class="form-control form-control-sm" required></div>
                        <div class="col-4"><label class="form-label small mb-1">Months</label><input type="number" min="1" max="120" name="total_installments" id="loanMonths" class="form-control form-control-sm" placeholder="e.g. 3"></div>
                        <div class="col-4"><label class="form-label small mb-1">Inst./Mo (৳) *</label><input type="number" step="0.01" name="monthly_installment" id="loanInst" class="form-control form-control-sm" required></div>
                    </div>
                    <div id="loanBreakdownHint" class="text-primary small mb-2 d-none" style="font-size:11px;"></div>
                    <div class="row g-2 mb-3">
                        <div class="col-6"><label class="form-label small mb-1">Paid / Disb. Date *</label><input type="date" name="disbursement_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required></div>
                        <div class="col-6"><label class="form-label small mb-1">Deduct From Month *</label><input type="month" name="deduct_from_month" value="{{ now()->format('Y-m') }}" class="form-control form-control-sm" required></div>
                    </div>
                    <button class="btn btn-primary btn-sm w-100">Save Loan</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card"><div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-sm align-middle" style="font-size:12px;">
                    <thead class="table-light">
                        <tr><th>Employee</th><th>Type</th><th>Amount</th><th>Paid / Rem.</th><th>Inst./Mo</th><th>Paid / Deduct From</th><th>Status</th><th>Action</th></tr>
                    </thead>
                    <tbody>@foreach($loans as $l)
                        <tr>
                            <td>{{ $l->employee?->full_name }}</td>
                            <td><span class="badge bg-info text-dark text-uppercase">{{ $l->loan_type }}</span></td>
                            <td class="text-nowrap">{{ number_format($l->amount, 2) }}</td>
                            <td class="text-nowrap" style="font-size:11px;">
                                <div>Paid: {{ number_format($l->paid_amount, 2) }}</div>
                                <div class="fw-bold">Rem: {{ number_format($l->remaining_balance, 2) }}</div>
                            </td>
                            <td class="text-nowrap">{{ number_format($l->monthly_installment, 2) }}@if($l->total_installments) <span class="text-muted">({{ $l->total_installments }}m)</span>@endif</td>
                            <td class="text-nowrap" style="font-size:11px;">
                                <div>Paid: {{ $l->disbursement_date?->format('Y-m-d') }}</div>
                                <div class="text-primary">From: {{ $l->deduct_from_month ?: $l->disbursement_date?->format('Y-m') }}</div>
                            </td>
                            <td><span class="badge bg-{{ $l->status === 'settled' ? 'success' : 'warning text-dark' }} text-uppercase">{{ $l->status }}</span></td>
                            <td class="text-nowrap">
                                <div class="dropdown">
                                    <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle py-0 px-2 btn-loan-action" data-bs-toggle="dropdown" style="font-size:11px;">Action</button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm" style="font-size:12px;">
                                        <li><button type="button" class="dropdown-item text-primary btn-edit-loan" data-loan='@json($l)' data-action="{{ route('loans.update', $l) }}"><i class="fa-solid fa-pen me-2"></i>Edit</button></li>
                                        @if($l->status !== 'settled')
                                            <li><form action="{{ route('loans.settle', $l) }}" method="POST" onsubmit="return confirm('Mark this loan as settled?')">@csrf<button class="dropdown-item text-success"><i class="fa-solid fa-check me-2"></i>Settle</button></form></li>
                                        @endif
                                        <li><hr class="dropdown-divider my-1"></li>
                                        <li><form action="{{ route('loans.destroy', $l) }}" method="POST" onsubmit="return confirm('Delete this loan record?')">@csrf @method('DELETE')<button class="dropdown-item text-danger"><i class="fa-solid fa-trash me-2"></i>Delete</button></form></li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @endforeach</tbody>
                </table>
            </div>
        </div></div>
    </div>
</div>

<div class="modal fade" id="editLoanModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <form method="POST" id="editLoanForm">@csrf @method('PUT')
                <div class="modal-header py-2">
                    <h6 class="modal-title fw-semibold">Edit Loan Schedule</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2"><label class="form-label small mb-1">Months</label><input type="number" min="1" max="120" name="total_installments" id="el_months" class="form-control form-control-sm"></div>
                    <div class="mb-2"><label class="form-label small mb-1">Monthly Inst. (৳) *</label><input type="number" step="0.01" name="monthly_installment" id="el_inst" class="form-control form-control-sm" required></div>
                    <div class="mb-2"><label class="form-label small mb-1">Paid / Disb. Date *</label><input type="date" name="disbursement_date" id="el_date" class="form-control form-control-sm" required></div>
                    <div class="mb-2"><label class="form-label small mb-1">Deduct From Month *</label><input type="month" name="deduct_from_month" id="el_deduct" class="form-control form-control-sm" required></div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary btn-sm">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const amtEl = document.getElementById('loanAmt');
    const monEl = document.getElementById('loanMonths');
    const instEl = document.getElementById('loanInst');
    const hintEl = document.getElementById('loanBreakdownHint');

    function updateHint() {
        if (!hintEl) return;
        const amt = parseFloat(amtEl?.value || 0);
        const inst = parseFloat(instEl?.value || 0);
        if (amt > 0 && inst > 0) {
            const fullMonths = Math.floor(amt / inst);
            const remainder = +(amt - (fullMonths * inst)).toFixed(2);
            if (remainder > 0.01) {
                hintEl.textContent = `${fullMonths} mo × ${inst.toFixed(2)} + Last mo: ${remainder.toFixed(2)} = ${amt.toFixed(2)}`;
            } else {
                hintEl.textContent = `${fullMonths} mo × ${inst.toFixed(2)} = ${amt.toFixed(2)}`;
            }
            hintEl.classList.remove('d-none');
        } else {
            hintEl.classList.add('d-none');
        }
    }

    function recalcFromMonths() {
        const amt = parseFloat(amtEl?.value || 0);
        const mos = parseInt(monEl?.value || 0, 10);
        if (amt > 0 && mos > 0 && instEl) {
            instEl.value = (amt / mos).toFixed(2);
        }
        updateHint();
    }

    function recalcFromInst() {
        const amt = parseFloat(amtEl?.value || 0);
        const inst = parseFloat(instEl?.value || 0);
        if (amt > 0 && inst > 0 && monEl) {
            monEl.value = Math.ceil(amt / inst);
        }
        updateHint();
    }

    amtEl?.addEventListener('input', recalcFromMonths);
    monEl?.addEventListener('input', recalcFromMonths);
    instEl?.addEventListener('input', recalcFromInst);

    document.querySelectorAll('.btn-loan-action').forEach(function (toggle) {
        new bootstrap.Dropdown(toggle, { popperConfig: { strategy: 'fixed' } });
    });

    document.querySelectorAll('.btn-edit-loan').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const l = JSON.parse(this.dataset.loan);
            document.getElementById('editLoanForm').action = this.dataset.action;
            document.getElementById('el_months').value = l.total_installments || '';
            document.getElementById('el_inst').value = l.monthly_installment || 0;
            document.getElementById('el_date').value = (l.disbursement_date || '').slice(0, 10);
            document.getElementById('el_deduct').value = l.deduct_from_month || (l.disbursement_date || '').slice(0, 7);
            new bootstrap.Modal(document.getElementById('editLoanModal')).show();
        });
    });
});
</script>
@endpush
