@extends('layouts.app')

@section('title', 'Payroll Settings')
@section('page-title', "Allowances, Bonus & PF Rules — {$company->name}")

@section('content')
<div class="row g-3">
    <div class="col-md-4">
        <div class="card mb-3"><div class="card-header bg-white fw-semibold">Optional Allowances (Night, Tiffin, Iftar, Holiday)</div>
            <div class="card-body">
                @php $opt = $company->settings['optional_allowances'] ?? []; @endphp
                <form action="{{ route('payroll.settings.optional-allowances') }}" method="POST">@csrf
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small">Night Allowance / Day</label>
                            <input type="number" step="0.01" name="night_allowance_rate" value="{{ $opt['night_allowance_rate'] ?? 0 }}" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small">Holiday / Weekend / Day</label>
                            <input type="number" step="0.01" name="holiday_allowance_rate" value="{{ $opt['holiday_allowance_rate'] ?? 0 }}" class="form-control form-control-sm" required>
                        </div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small">Tiffin Allowance / Day</label>
                            <input type="number" step="0.01" name="tiffin_allowance_rate" value="{{ $opt['tiffin_allowance_rate'] ?? 0 }}" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small">Iftar Allowance / Day</label>
                            <input type="number" step="0.01" name="iftar_allowance_rate" value="{{ $opt['iftar_allowance_rate'] ?? 0 }}" class="form-control form-control-sm" required>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Disbursement Mode</label>
                        <select name="include_in_salary_sheet" class="form-select form-select-sm">
                            <option value="0" @selected(empty($opt['include_in_salary_sheet']))>Separate Allowance Sheet Only (Default)</option>
                            <option value="1" @selected(!empty($opt['include_in_salary_sheet']))>Include in Monthly Salary Sheet</option>
                        </select>
                    </div>
                    <button class="btn btn-primary btn-sm w-100">Save Optional Allowances</button>
                </form>
            </div>
        </div>

        <div class="card mb-3"><div class="card-header bg-white fw-semibold">Add Custom Allowance (Multiple)</div>
            <div class="card-body">
                <form action="{{ route('payroll.settings.allowance') }}" method="POST">@csrf
                    <div class="mb-2"><label class="form-label small">Name *</label><input type="text" name="name" class="form-control form-control-sm" placeholder="e.g. HRA, Medical Allowance" required></div>
                    <div class="row g-2 mb-2">
                        <div class="col-6"><label class="form-label small">Type</label><select name="type" class="form-select form-select-sm"><option value="percentage">% of Basic</option><option value="fixed">Fixed</option></select></div>
                        <div class="col-6"><label class="form-label small">Value *</label><input type="number" step="0.01" name="value" class="form-control form-control-sm" required></div>
                    </div>
                    <button class="btn btn-primary btn-sm w-100">Add Allowance</button>
                </form>
            </div>
        </div>

        <div class="card"><div class="card-header bg-white fw-semibold">Provident Fund Settings</div>
            <div class="card-body">
                <form action="{{ route('payroll.settings.pf') }}" method="POST">@csrf
                    <div class="row g-2 mb-2">
                        <div class="col-4"><label class="form-label small">Emp %</label><input type="number" step="0.01" name="employee_contribution" value="{{ $pfSetting?->employee_contribution ?? 5 }}" class="form-control form-control-sm" required></div>
                        <div class="col-4"><label class="form-label small">Co %</label><input type="number" step="0.01" name="employer_contribution" value="{{ $pfSetting?->employer_contribution ?? 5 }}" class="form-control form-control-sm" required></div>
                        <div class="col-4"><label class="form-label small">Interest %</label><input type="number" step="0.01" name="bank_interest_rate" value="{{ $pfSetting?->bank_interest_rate ?? 0 }}" class="form-control form-control-sm" required></div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6"><label class="form-label small">Basis</label><select name="salary_basis" class="form-select form-select-sm"><option value="basic" @selected($pfSetting?->salary_basis === 'basic')>Basic</option><option value="gross" @selected($pfSetting?->salary_basis === 'gross')>Gross</option></select></div>
                        <div class="col-6"><label class="form-label small">Min Service (m)</label><input type="number" name="min_service_months" value="{{ $pfSetting?->min_service_months ?? 0 }}" class="form-control form-control-sm" required></div>
                    </div>
                    <button class="btn btn-primary btn-sm w-100">Save PF Rule</button>
                </form>
            </div>
        </div>

        <div class="card mt-3"><div class="card-header bg-white fw-semibold">Monthly Lump-Sum Tax / TDS (For TIN)</div>
            <div class="card-body">
                @php $taxCfg = $company->settings['tax_tds'] ?? []; @endphp
                <form action="{{ route('payroll.settings.tax-tds') }}" method="POST">@csrf
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small">Earning Threshold (&ge; ৳)</label>
                            <input type="number" step="0.01" name="threshold" value="{{ $taxCfg['threshold'] ?? 0 }}" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small">Lump-Sum TDS / Mo (৳)</label>
                            <input type="number" step="0.01" name="lump_sum_amount" value="{{ $taxCfg['lump_sum_amount'] ?? 0 }}" class="form-control form-control-sm" required>
                        </div>
                    </div>
                    <div class="text-muted small mb-2" style="font-size:11px;">Deducts fixed TDS when monthly earning &ge; threshold (0 = off).</div>
                    <button class="btn btn-outline-dark btn-sm w-100">Save TDS Rule</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-8">
        <div class="card mb-3"><div class="card-header bg-white fw-semibold">Configured Allowances</div>
            <div class="card-body">
                <table class="table table-bordered table-sm"><thead><tr><th>Name</th><th>Type</th><th>Value</th><th>Action</th></tr></thead>
                    <tbody>@foreach($allowances as $a)<tr><td>{{ $a->name }}</td><td>{{ $a->type }}</td><td>{{ $a->value }}</td><td><form action="{{ route('payroll.settings.allowance.destroy', $a) }}" method="POST" onsubmit="return confirm('Delete this allowance?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger py-0 px-2"><i class="fa-solid fa-trash"></i></button></form></td></tr>@endforeach</tbody>
                </table>
            </div>
        </div>

        <div class="card"><div class="card-header bg-white fw-semibold">Attendance Bonus Rules (Garments)</div>
            <div class="card-body">
                <form action="{{ route('payroll.settings.bonus-rule') }}" method="POST" class="row g-2 mb-3 align-items-end">@csrf
                    <div class="col-3"><label class="form-label small mb-0">Designation</label><select name="designation_id" class="form-select form-select-sm"><option value="">All Designations</option>@foreach($designations as $des)<option value="{{ $des->id }}">{{ $des->name }}</option>@endforeach</select></div>
                    <div class="col-2"><label class="form-label small mb-0">Rule Name *</label><input type="text" name="name" class="form-control form-control-sm" placeholder="Regular" required></div>
                    <div class="col-2"><label class="form-label small mb-0">Amount *</label><input type="number" step="0.01" name="amount" class="form-control form-control-sm" placeholder="500" required></div>
                    <div class="col-1"><label class="form-label small mb-0">Abs</label><input type="number" name="max_absent" class="form-control form-control-sm" value="0"></div>
                    <div class="col-1"><label class="form-label small mb-0">Late</label><input type="number" name="max_late_days" class="form-control form-control-sm" value="0"></div>
                    <div class="col-1"><label class="form-label small mb-0">Leave</label><input type="number" name="max_leave_days" class="form-control form-control-sm" value="0"></div>
                    <div class="col-2"><button class="btn btn-primary btn-sm w-100">Add Rule</button></div>
                </form>
                <table class="table table-bordered table-sm"><thead><tr><th>Designation</th><th>Rule</th><th>Amount</th><th>Max Abs / Late / Leave</th><th>Action</th></tr></thead>
                    <tbody>@foreach($bonusRules as $r)<tr><td>{{ $r->designation?->name ?? 'All Designations' }}</td><td>{{ $r->name }}</td><td>{{ $r->amount }}</td><td>{{ $r->max_absent }} / {{ $r->max_late_days }} / {{ $r->max_leave_days }}</td><td><form action="{{ route('payroll.settings.bonus-rule.destroy', $r) }}" method="POST" onsubmit="return confirm('Delete this bonus rule?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger py-0 px-2"><i class="fa-solid fa-trash"></i></button></form></td></tr>@endforeach</tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
