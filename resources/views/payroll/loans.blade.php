@extends('layouts.app')

@section('title', 'Loans & Advance')
@section('page-title', "Loans & Advance / Due — {$company->name}")

@section('content')
@php
    $permSvc = app(\App\Services\CompanyPermissionService::class);
    $canSingle = $permSvc->userCan(auth()->user(), 'loans.manage', $company);
    $canBulk = $permSvc->userCan(auth()->user(), 'loans.bulk_advance', $company);
@endphp
<div class="row g-3">
    @if($canSingle || $canBulk)
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header bg-white py-2">
                <ul class="nav nav-pills nav-fill small" id="loanModeTabs" role="tablist">
                    @if($canSingle)
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active py-1" id="tabSingleLoanBtn" data-bs-toggle="pill" data-bs-target="#tabSingleLoan" type="button" role="tab">Single Loan</button>
                    </li>
                    @endif
                    @if($canBulk)
                    <li class="nav-item" role="presentation">
                        <button class="nav-link {{ !$canSingle ? 'active' : '' }} py-1" id="tabBulkAdvBtn" data-bs-toggle="pill" data-bs-target="#tabBulkAdv" type="button" role="tab">Bulk Advance (Garments)</button>
                    </li>
                    @endif
                </ul>
            </div>
            <div class="card-body pt-2 tab-content">
                @if($canSingle)
                <div class="tab-pane fade show active" id="tabSingleLoan" role="tabpanel">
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
                @endif

                @if($canBulk)
                <div class="tab-pane fade {{ !$canSingle ? 'show active' : '' }}" id="tabBulkAdv" role="tabpanel">
                    <form action="{{ route('loans.bulk-advance') }}" method="POST">@csrf
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label small mb-1">Unit</label>
                                <select name="unit_id" class="form-select form-select-sm"><option value="">All Units</option>@foreach($units as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select>
                            </div>
                            <div class="col-6">
                                <label class="form-label small mb-1">Department</label>
                                <select name="department_id" class="form-select form-select-sm"><option value="">All Depts</option>@foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</select>
                            </div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label small mb-1">Section</label>
                                <select name="section_id" class="form-select form-select-sm"><option value="">All Sections</option>@foreach($sections as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select>
                            </div>
                            <div class="col-6">
                                <label class="form-label small mb-1">Line</label>
                                <select name="line_id" class="form-select form-select-sm"><option value="">All Lines</option>@foreach($lines as $ln)<option value="{{ $ln->id }}">{{ $ln->name }}</option>@endforeach</select>
                            </div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6"><label class="form-label small mb-1">Pay Month *</label><input type="month" name="pay_month" value="{{ now()->format('Y-m') }}" class="form-control form-control-sm" required></div>
                            <div class="col-6"><label class="form-label small mb-1">Salary Basis *</label><select name="salary_type" class="form-select form-select-sm"><option value="gross">Gross Salary</option><option value="basic">Basic Salary</option></select></div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6"><label class="form-label small mb-1">From Date *</label><input type="date" name="from_date" value="{{ now()->startOfMonth()->toDateString() }}" class="form-control form-control-sm" required></div>
                            <div class="col-6"><label class="form-label small mb-1">To Date *</label><input type="date" name="to_date" value="{{ now()->startOfMonth()->addDays(14)->toDateString() }}" class="form-control form-control-sm" required></div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-4"><label class="form-label small mb-1">Include OT *</label><select name="include_ot" class="form-select form-select-sm"><option value="1">Yes (OT)</option><option value="0" selected>No OT</option></select></div>
                            <div class="col-4"><label class="form-label small mb-1">Attn. Bonus *</label><select name="include_attn_bonus" class="form-select form-select-sm"><option value="1">Yes</option><option value="0" selected>No</option></select></div>
                            <div class="col-4"><label class="form-label small mb-1">Round Figure</label><select name="round_to" class="form-select form-select-sm"><option value="none">Actual</option><option value="1">1 ৳</option><option value="floor_10">10 ৳</option><option value="floor_100" selected>100 ৳</option></select></div>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-4"><label class="form-label small mb-1">Months *</label><input type="number" min="1" max="24" name="total_installments" value="1" class="form-control form-control-sm" required></div>
                            <div class="col-4"><label class="form-label small mb-1">Paid Date *</label><input type="date" name="disbursement_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required></div>
                            <div class="col-4"><label class="form-label small mb-1">Deduct From *</label><input type="month" name="deduct_from_month" value="{{ now()->format('Y-m') }}" class="form-control form-control-sm" required></div>
                        </div>
                        <button class="btn btn-dark btn-sm w-100">Generate Bulk Advance</button>
                    </form>
                </div>
                @endif
            </div>
        </div>
    </div>
    @endif
    <div class="{{ ($canSingle || $canBulk) ? 'col-lg-8' : 'col-lg-12' }}">
        <div class="card">
            <div class="card-header bg-white py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="fw-semibold small">Loans &amp; Advance List</span>
                @if($canBulk)
                <form action="{{ route('loans.bulk-delete') }}" method="POST" class="d-flex flex-wrap align-items-center gap-1" onsubmit="return confirm('Delete all unpaid records matching the selected Paid Date or Deduct Month?')">
                    @csrf @method('DELETE')
                    <select name="filter_by" id="bulkDelBy" class="form-select form-select-sm" style="width:auto;font-size:11px;">
                        <option value="deduct_month">By Deduct Month</option>
                        <option value="paid_date">By Paid Date</option>
                    </select>
                    <input type="month" name="deduct_from_month" id="bulkDelMonth" value="{{ now()->format('Y-m') }}" class="form-control form-control-sm" style="width:auto;font-size:11px;">
                    <input type="date" name="disbursement_date" id="bulkDelDate" value="{{ now()->toDateString() }}" class="form-control form-control-sm d-none" style="width:auto;font-size:11px;">
                    <button class="btn btn-sm btn-outline-danger py-0 px-2" style="font-size:11px;"><i class="fa-solid fa-trash me-1"></i>Bulk Delete</button>
                </form>
                @endif
            </div>
            <div class="card-body pt-2">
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

    const savedLoanTab = sessionStorage.getItem('activeLoanTab');
    if (savedLoanTab) {
        const btn = document.querySelector(`#loanModeTabs button[data-bs-target="${savedLoanTab}"]`);
        if (btn) new bootstrap.Tab(btn).show();
    }
    document.querySelectorAll('#loanModeTabs button').forEach(function (btn) {
        btn.addEventListener('shown.bs.tab', function (e) {
            sessionStorage.setItem('activeLoanTab', e.target.dataset.bsTarget);
        });
    });

    const bulkDelBy = document.getElementById('bulkDelBy');
    const bulkDelMonth = document.getElementById('bulkDelMonth');
    const bulkDelDate = document.getElementById('bulkDelDate');
    bulkDelBy?.addEventListener('change', function () {
        const isMonth = this.value === 'deduct_month';
        bulkDelMonth?.classList.toggle('d-none', !isMonth);
        bulkDelDate?.classList.toggle('d-none', isMonth);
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
