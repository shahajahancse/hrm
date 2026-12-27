@extends('layouts.app')

@section('title', $employee ? 'Edit Employee' : 'Add Employee')
@section('page-title', $employee ? "Edit Employee: {$employee->full_name}" : "Add Employee — {$company->name}")

@section('content')
@php
    $has = fn (string $key) => $visibleFields->has($key);
    $req = fn (string $key) => $visibleFields->get($key)?->is_required ? 'required' : '';
    $star = fn (string $key) => $visibleFields->get($key)?->is_required ? ' *' : '';
@endphp

<form action="{{ $employee ? route('employees.update', $employee) : route('employees.store') }}" method="POST" enctype="multipart/form-data">
    @csrf
    @if($employee) @method('PUT') @endif

    <div class="card mb-3">
        <div class="card-header bg-white fw-semibold">Core &amp; Basic Information</div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label small">Employee Code *</label>
                    <input type="text" name="employee_code" value="{{ old('employee_code', $employee?->employee_code) }}" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small">First Name *</label>
                    <input type="text" name="first_name" value="{{ old('first_name', $employee?->first_name) }}" class="form-control form-control-sm" required>
                </div>
                @if($has('last_name'))
                    <div class="col-md-3">
                        <label class="form-label small">Last Name{{ $star('last_name') }}</label>
                        <input type="text" name="last_name" value="{{ old('last_name', $employee?->last_name) }}" class="form-control form-control-sm" {{ $req('last_name') }}>
                    </div>
                @endif
                @if($has('phone'))
                    <div class="col-md-3">
                        <label class="form-label small">Phone{{ $star('phone') }}</label>
                        <input type="text" name="phone" value="{{ old('phone', $employee?->phone) }}" class="form-control form-control-sm" {{ $req('phone') }}>
                    </div>
                @endif
                @if($has('email'))
                    <div class="col-md-3">
                        <label class="form-label small">Email{{ $star('email') }}</label>
                        <input type="email" name="email" value="{{ old('email', $employee?->email) }}" class="form-control form-control-sm" {{ $req('email') }}>
                    </div>
                @endif
                @if($has('gender'))
                    <div class="col-md-3">
                        <label class="form-label small">Gender{{ $star('gender') }}</label>
                        <select name="gender" class="form-select form-select-sm" {{ $req('gender') }}>
                            <option value="">-- Select --</option>
                            @foreach(['male' => 'Male', 'female' => 'Female', 'other' => 'Other'] as $k => $v)
                                <option value="{{ $k }}" @selected(old('gender', $employee?->gender) === $k)>{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                @if($has('date_of_birth'))
                    <div class="col-md-3">
                        <label class="form-label small">Date of Birth{{ $star('date_of_birth') }}</label>
                        <input type="date" name="date_of_birth" value="{{ old('date_of_birth', $employee?->date_of_birth?->format('Y-m-d')) }}" class="form-control form-control-sm" {{ $req('date_of_birth') }}>
                    </div>
                @endif
                @if($has('nid_no'))
                    <div class="col-md-3">
                        <label class="form-label small">NID / Birth Cert. No{{ $star('nid_no') }}</label>
                        <input type="text" name="nid_no" value="{{ old('nid_no', $employee?->nid_no) }}" class="form-control form-control-sm" {{ $req('nid_no') }}>
                    </div>
                @endif
                <div class="col-md-3">
                    <label class="form-label small">Join Date *</label>
                    <input type="date" name="join_date" value="{{ old('join_date', $employee?->join_date?->format('Y-m-d') ?? now()->format('Y-m-d')) }}" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small">Employment Type *</label>
                    <select name="employment_type" class="form-select form-select-sm" required>
                        @foreach(['permanent', 'probation', 'contractual', 'daily'] as $t)
                            <option value="{{ $t }}" @selected(old('employment_type', $employee?->employment_type ?? 'permanent') === $t)>{{ ucfirst($t) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small">Status *</label>
                    <select name="status" class="form-select form-select-sm" required>
                        @foreach(['active', 'inactive', 'resigned', 'terminated', 'left'] as $s)
                            <option value="{{ $s }}" @selected(old('status', $employee?->status ?? 'active') === $s)>{{ ucfirst($s) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small">Photo</label>
                    <input type="file" name="photo" class="form-control form-control-sm" accept="image/*">
                </div>
                @if($has('present_address'))
                    <div class="col-md-6">
                        <div class="border rounded p-2 bg-light-subtle">
                            <div class="fw-semibold small text-primary mb-2">Present Address (Div / Dist / Thana / Post / Vill)</div>
                            <div class="row g-2">
                                <div class="col-6">
                                    <select name="present_division" id="presDiv" class="form-select form-select-sm" data-selected="{{ old('present_division', $employee?->present_division) }}">
                                        <option value="">-- Division --</option>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <select name="present_district" id="presDist" class="form-select form-select-sm" data-selected="{{ old('present_district', $employee?->present_district) }}">
                                        <option value="">-- District --</option>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <input type="text" name="present_thana" id="presThana" value="{{ old('present_thana', $employee?->present_thana) }}" class="form-control form-control-sm" placeholder="Thana / Upazila">
                                </div>
                                <div class="col-6">
                                    <input type="text" name="present_post_office" id="presPost" value="{{ old('present_post_office', $employee?->present_post_office) }}" class="form-control form-control-sm" placeholder="Post Office">
                                </div>
                                <div class="col-12">
                                    <input type="text" name="present_village" id="presVill" value="{{ old('present_village', $employee?->present_village) }}" class="form-control form-control-sm" placeholder="Village / House / Road">
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
                @if($has('permanent_address'))
                    <div class="col-md-6">
                        <div class="border rounded p-2 bg-light-subtle">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-semibold small text-primary">Permanent Address (Div / Dist / Thana / Post / Vill)</span>
                                <label class="form-check-label small"><input type="checkbox" id="sameAsPresent" class="form-check-input me-1">Same as Present</label>
                            </div>
                            <div class="row g-2">
                                <div class="col-6">
                                    <select name="permanent_division" id="permDiv" class="form-select form-select-sm" data-selected="{{ old('permanent_division', $employee?->permanent_division) }}">
                                        <option value="">-- Division --</option>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <select name="permanent_district" id="permDist" class="form-select form-select-sm" data-selected="{{ old('permanent_district', $employee?->permanent_district) }}">
                                        <option value="">-- District --</option>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <input type="text" name="permanent_thana" id="permThana" value="{{ old('permanent_thana', $employee?->permanent_thana) }}" class="form-control form-control-sm" placeholder="Thana / Upazila">
                                </div>
                                <div class="col-6">
                                    <input type="text" name="permanent_post_office" id="permPost" value="{{ old('permanent_post_office', $employee?->permanent_post_office) }}" class="form-control form-control-sm" placeholder="Post Office">
                                </div>
                                <div class="col-12">
                                    <input type="text" name="permanent_village" id="permVill" value="{{ old('permanent_village', $employee?->permanent_village) }}" class="form-control form-control-sm" placeholder="Village / House / Road">
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header bg-white fw-semibold">Organization &amp; Assignment</div>
        <div class="card-body">
            <div class="row g-3">
                @if($has('unit_id'))
                    <div class="col-md-3">
                        <label class="form-label small">Unit{{ $star('unit_id') }}</label>
                        <select name="unit_id" class="form-select form-select-sm select2" {{ $req('unit_id') }}>
                            <option value="">-- Select --</option>
                            @foreach($units as $u)<option value="{{ $u->id }}" @selected(old('unit_id', $employee?->unit_id) == $u->id)>{{ $u->name }}</option>@endforeach
                        </select>
                    </div>
                @endif
                @if($has('branch_id'))
                    <div class="col-md-3">
                        <label class="form-label small">Branch{{ $star('branch_id') }}</label>
                        <select name="branch_id" class="form-select form-select-sm select2" {{ $req('branch_id') }}>
                            <option value="">-- Select --</option>
                            @foreach($branches as $b)<option value="{{ $b->id }}" @selected(old('branch_id', $employee?->branch_id) == $b->id)>{{ $b->name }}</option>@endforeach
                        </select>
                    </div>
                @endif
                <div class="col-md-3">
                    <label class="form-label small">Department</label>
                    <select name="department_id" id="empDeptSelect" class="form-select form-select-sm select2">
                        <option value="">-- Select --</option>
                        @foreach($departments as $d)<option value="{{ $d->id }}" @selected(old('department_id', $employee?->department_id) == $d->id)>{{ $d->name }}</option>@endforeach
                    </select>
                </div>
                @if($has('section_id'))
                    <div class="col-md-3">
                        <label class="form-label small">Section{{ $star('section_id') }}</label>
                        <select name="section_id" id="empSecSelect" class="form-select form-select-sm select2" {{ $req('section_id') }}>
                            <option value="">-- Select --</option>
                            @foreach($sections as $s)<option value="{{ $s->id }}" data-department="{{ $s->department_id }}" @selected(old('section_id', $employee?->section_id) == $s->id)>{{ $s->name }}</option>@endforeach
                        </select>
                    </div>
                @endif
                @if($has('line_id'))
                    <div class="col-md-3">
                        <label class="form-label small">Line{{ $star('line_id') }}</label>
                        <select name="line_id" id="empLineSelect" class="form-select form-select-sm select2" {{ $req('line_id') }}>
                            <option value="">-- Select --</option>
                            @foreach($lines as $l)<option value="{{ $l->id }}" data-section="{{ $l->section_id }}" @selected(old('line_id', $employee?->line_id) == $l->id)>{{ $l->name }}</option>@endforeach
                        </select>
                    </div>
                @endif
                <div class="col-md-3">
                    <label class="form-label small">Designation</label>
                    <select name="designation_id" id="empDesigSelect" class="form-select form-select-sm select2">
                        <option value="">-- Select --</option>
                        @foreach($designations as $des)<option value="{{ $des->id }}" data-department="{{ $des->department_id }}" data-section="{{ $des->section_id }}" @selected(old('designation_id', $employee?->designation_id) == $des->id)>{{ $des->name }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small">Default Shift</label>
                    <select name="shift_id" class="form-select form-select-sm select2">
                        <option value="">-- Auto / Company Default --</option>
                        @foreach($shifts as $sh)<option value="{{ $sh->id }}" @selected(old('shift_id', $employee?->shift_id) == $sh->id)>{{ $sh->name }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small">Weekly Off Day</label>
                    @php $selOff = old('weekly_off_day', $employee?->weekly_off_day ?? 'Fri'); @endphp
                    <select name="weekly_off_day" class="form-select form-select-sm">
                        @foreach(['Fri' => 'Friday', 'Sat' => 'Saturday', 'Sun' => 'Sunday', 'Mon' => 'Monday', 'Tue' => 'Tuesday', 'Wed' => 'Wednesday', 'Thu' => 'Thursday'] as $k => $lbl)
                            <option value="{{ $k }}" @selected($selOff === $k)>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
                @if($has('salary_grade_id'))
                    <div class="col-md-3">
                        <label class="form-label small">Salary Grade{{ $star('salary_grade_id') }}</label>
                        <select name="salary_grade_id" id="empGradeSelect" class="form-select form-select-sm select2" {{ $req('salary_grade_id') }}>
                            <option value="">-- Select --</option>
                            @foreach($salaryGrades as $g)
                                <option value="{{ $g->id }}"
                                    data-rent="{{ $g->house_rent_percent }}"
                                    data-medical="{{ $g->medical_allowance }}"
                                    data-food="{{ $g->food_allowance }}"
                                    data-transport="{{ $g->transport_allowance }}"
                                    data-otmult="{{ $g->ot_multiplier }}"
                                    data-otdiv="{{ $g->ot_divisor }}"
                                    @selected(old('salary_grade_id', $employee?->salary_grade_id) == $g->id)>{{ $g->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                @if($has('biometric_id'))
                    <div class="col-md-3">
                        <label class="form-label small">Biometric / Card ID{{ $star('biometric_id') }}</label>
                        <input type="text" name="biometric_id" value="{{ old('biometric_id', $employee?->biometric_id) }}" class="form-control form-control-sm" {{ $req('biometric_id') }}>
                    </div>
                @endif
            </div>
        </div>
    </div>

    @if($has('basic_salary') || $has('gross_salary') || $has('ot_eligible') || $has('is_pf_member'))
    <div class="card mb-3">
        <div class="card-header bg-white fw-semibold">Payroll &amp; Benefits</div>
        <div class="card-body">
            <div class="row g-3">
                @php $isGarments = $company->industry_type === \App\Models\Company::INDUSTRY_GARMENTS; @endphp
                @if($has('gross_salary'))
                    <div class="col-md-3">
                        <label class="form-label small">{{ $isGarments ? 'Gross Salary (Actual)' : 'Gross Salary' }}{{ $star('gross_salary') }}</label>
                        <input type="number" step="0.01" name="gross_salary" id="empGrossSalary" value="{{ old('gross_salary', $employee?->gross_salary ?? 0) }}" class="form-control form-control-sm" {{ $req('gross_salary') }}>
                    </div>
                @endif
                @if($has('basic_salary'))
                    <div class="{{ $isGarments ? 'col-md-2' : 'col-md-3' }}">
                        <label class="form-label small">Basic Salary{{ $star('basic_salary') }} @if($isGarments)<small class="text-muted">(Auto)</small>@endif</label>
                        <input type="number" step="0.01" name="basic_salary" id="empBasicSalary" value="{{ old('basic_salary', $employee?->basic_salary ?? 0) }}" class="form-control form-control-sm {{ $isGarments ? 'bg-light' : '' }}" {{ $isGarments ? 'readonly' : '' }} {{ $req('basic_salary') }}>
                    </div>
                @endif
                @if($isGarments)
                    <div class="col-md-2">
                        <label class="form-label small">OT Rate <small class="text-muted">(Auto)</small></label>
                        <input type="text" id="empOtRate" value="{{ $employee?->ot_rate ?? 0 }}" class="form-control form-control-sm bg-light" readonly>
                    </div>
                    <div class="col-md-5 d-flex align-items-end">
                        <div id="garmentsBreakupPreview" class="small text-muted border rounded px-2 py-1 bg-light w-100">
                            Enter Actual Gross to see Rent, Med, Food, Trans (100%).
                        </div>
                    </div>
                    @if($has('com_gross_salary') || $company->hasFeature('compliance_dual_payroll'))
                        <div class="col-md-3">
                            <label class="form-label small">Compliance Gross Salary</label>
                            <input type="number" step="0.01" name="com_gross_salary" id="empComGrossSalary" value="{{ old('com_gross_salary', $employee?->com_gross_salary ?? 0) }}" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small">Com. Basic <small class="text-muted">(Auto)</small></label>
                            <input type="text" id="empComBasic" value="0" class="form-control form-control-sm bg-light" readonly>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small">Com. OT Rate <small class="text-muted">(Auto)</small></label>
                            <input type="text" id="empComOtRate" value="0" class="form-control form-control-sm bg-light" readonly>
                        </div>
                        <div class="col-md-5 d-flex align-items-end">
                            <div id="garmentsComBreakupPreview" class="small text-muted border rounded px-2 py-1 bg-light w-100">
                                Enter Compliance Gross (or 0 to mirror Actual).
                            </div>
                        </div>
                    @endif
                @endif
                @if($has('welfare_fund_deduction'))
                    <div class="col-md-3">
                        <label class="form-label small">Welfare Deduction{{ $star('welfare_fund_deduction') }}</label>
                        <input type="number" step="0.01" name="welfare_fund_deduction" value="{{ old('welfare_fund_deduction', $employee?->welfare_fund_deduction ?? 0) }}" class="form-control form-control-sm" {{ $req('welfare_fund_deduction') }}>
                    </div>
                @endif
                @if($has('tin_no'))
                    <div class="col-md-3">
                        <label class="form-label small">TIN No{{ $star('tin_no') }}</label>
                        <input type="text" name="tin_no" value="{{ old('tin_no', $employee?->tin_no) }}" class="form-control form-control-sm" {{ $req('tin_no') }}>
                    </div>
                @endif
                <div class="col-md-3">
                    <label class="form-label small">Payment Type</label>
                    <select name="payment_type" id="empPaymentType" class="form-select form-select-sm">
                        @foreach(['cash' => 'Cash', 'bank' => 'Bank Transfer', 'bkash' => 'bKash', 'nagad' => 'Nagad', 'rocket' => 'Rocket'] as $pKey => $pLabel)
                            <option value="{{ $pKey }}" @selected(old('payment_type', $employee?->payment_type ?? 'cash') === $pKey)>{{ $pLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 emp-pay-account">
                    <label class="form-label small">Bank / MFS Provider</label>
                    <input type="text" name="bank_name" value="{{ old('bank_name', $employee?->bank_name) }}" class="form-control form-control-sm" placeholder="e.g. DBBL / Islami Bank / bKash">
                </div>
                <div class="col-md-3 emp-pay-account">
                    <label class="form-label small">Account / Wallet No</label>
                    <input type="text" name="bank_account_no" value="{{ old('bank_account_no', $employee?->bank_account_no) }}" class="form-control form-control-sm" placeholder="Account or 017... number">
                </div>
            </div>

            <div class="d-flex flex-wrap gap-4 mt-3">
                @foreach(['ot_eligible' => 'OT Eligible', 'com_ot_eligible' => 'Compliance OT Eligible', 'piece_rate_eligible' => 'Piece-Rate', 'maternity_eligible' => 'Maternity Eligible', 'is_pf_member' => 'PF Member', 'ta_applicable' => 'TA Applicable'] as $flag => $label)
                    @if($has($flag) || ($isGarments && $flag === 'com_ot_eligible'))
                        <div class="form-check">
                            <input type="hidden" name="{{ $flag }}" value="0">
                            <input class="form-check-input" type="checkbox" name="{{ $flag }}" value="1" id="{{ $flag }}" @checked(old($flag, $employee?->$flag))>
                            <label class="form-check-label small" for="{{ $flag }}">{{ $label }}</label>
                        </div>
                    @endif
                @endforeach
            </div>
        </div>
    </div>
    @endif

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-save me-1"></i> {{ $employee ? 'Update Employee' : 'Save Employee' }}
        </button>
        <a href="{{ route('employees.index') }}" class="btn btn-outline-secondary btn-sm">Cancel</a>
    </div>
</form>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const deptEl = document.getElementById('empDeptSelect');
    const secEl = document.getElementById('empSecSelect');
    const lineEl = document.getElementById('empLineSelect');
    const desigEl = document.getElementById('empDesigSelect');

    function filterSelect(childEl, filters) {
        if (!childEl) return;
        const current = childEl.value;
        if (!childEl._allOptions) {
            childEl._allOptions = Array.from(childEl.options).map(o => o.cloneNode(true));
        }
        childEl.innerHTML = '';
        childEl._allOptions.forEach(opt => {
            if (!opt.value) {
                childEl.appendChild(opt.cloneNode(true));
                return;
            }
            const ok = filters.every(f => {
                const optVal = opt.getAttribute('data-' + f.attr);
                return !f.val || !optVal || optVal === f.val;
            });
            if (ok) childEl.appendChild(opt.cloneNode(true));
        });
        childEl.value = Array.from(childEl.options).some(o => o.value === current) ? current : '';
        if (window.$ && $(childEl).hasClass('select2-hidden-accessible')) {
            $(childEl).trigger('change.select2');
        }
    }

    function syncCascade() {
        const dVal = deptEl ? deptEl.value : '';
        filterSelect(secEl, [{ attr: 'department', val: dVal }]);
        const sVal = secEl ? secEl.value : '';
        filterSelect(lineEl, [{ attr: 'section', val: sVal }]);
        filterSelect(desigEl, [{ attr: 'department', val: dVal }, { attr: 'section', val: sVal }]);
    }

    if (window.$) {
        $(deptEl).on('change', syncCascade);
        if (secEl) $(secEl).on('change', syncCascade);
    }

    const gradeEl = document.getElementById('empGradeSelect');
    const grossEl = document.getElementById('empGrossSalary');
    const basicEl = document.getElementById('empBasicSalary');
    const otRateEl = document.getElementById('empOtRate');
    const previewEl = document.getElementById('garmentsBreakupPreview');
    const comGrossEl = document.getElementById('empComGrossSalary');
    const comBasicEl = document.getElementById('empComBasic');
    const comOtRateEl = document.getElementById('empComOtRate');
    const comPreviewEl = document.getElementById('garmentsComBreakupPreview');

    function computeBreakup(gross) {
        const opt = gradeEl ? gradeEl.options[gradeEl.selectedIndex] : null;
        const rentPct = parseFloat(opt?.dataset.rent) || 50;
        const med = parseFloat(opt?.dataset.medical) || 750;
        const food = parseFloat(opt?.dataset.food) || 1250;
        const trans = parseFloat(opt?.dataset.transport) || 450;
        const otMult = parseFloat(opt?.dataset.otmult) || 2;
        const otDiv = Math.max(1, parseFloat(opt?.dataset.otdiv) || 208);

        const basic = Math.round(Math.max(0, (gross - (med + food + trans)) / (1 + rentPct / 100)));
        const rent = Math.max(0, Math.round((gross - basic - med - food - trans) * 100) / 100);
        const otRate = ((basic * otMult) / otDiv).toFixed(2);
        return { basic, rent, med, food, trans, otRate };
    }

    function calcGarmentsBreakup() {
        if (grossEl && basicEl && previewEl) {
            const gross = parseFloat(grossEl.value) || 0;
            if (gross <= 0) {
                basicEl.value = 0;
                if (otRateEl) otRateEl.value = '0.00';
                previewEl.textContent = 'Enter Actual Gross to see Rent, Med, Food, Trans (100%).';
            } else {
                const b = computeBreakup(gross);
                basicEl.value = b.basic;
                if (otRateEl) otRateEl.value = b.otRate;
                previewEl.innerHTML = `<strong>Rent:</strong> ${b.rent} | <strong>Med:</strong> ${b.med} | <strong>Food:</strong> ${b.food} | <strong>Trans:</strong> ${b.trans} | <strong>Total:</strong> ${(b.basic + b.rent + b.med + b.food + b.trans).toFixed(0)} (100%)`;
            }
        }
        if (comGrossEl && comPreviewEl) {
            const comGross = parseFloat(comGrossEl.value) || 0;
            if (comGross <= 0) {
                if (comBasicEl) comBasicEl.value = 0;
                if (comOtRateEl) comOtRateEl.value = '0.00';
                comPreviewEl.textContent = 'Enter Compliance Gross (or 0 to mirror Actual).';
            } else {
                const c = computeBreakup(comGross);
                if (comBasicEl) comBasicEl.value = c.basic;
                if (comOtRateEl) comOtRateEl.value = c.otRate;
                comPreviewEl.innerHTML = `<strong>Rent:</strong> ${c.rent} | <strong>Med:</strong> ${c.med} | <strong>Food:</strong> ${c.food} | <strong>Trans:</strong> ${c.trans} | <strong>Total:</strong> ${(c.basic + c.rent + c.med + c.food + c.trans).toFixed(0)} (100%)`;
            }
        }
    }

    if (grossEl && previewEl) {
        grossEl.addEventListener('input', calcGarmentsBreakup);
        if (comGrossEl) comGrossEl.addEventListener('input', calcGarmentsBreakup);
        if (gradeEl && window.$) $(gradeEl).on('change', calcGarmentsBreakup);
        calcGarmentsBreakup();
    }

    const payTypeEl = document.getElementById('empPaymentType');
    function togglePayAccount() {
        const show = payTypeEl && payTypeEl.value !== 'cash';
        document.querySelectorAll('.emp-pay-account').forEach(el => el.classList.toggle('d-none', !show));
    }
    if (payTypeEl) {
        payTypeEl.addEventListener('change', togglePayAccount);
        togglePayAccount();
    }

    // Bangladesh 8 Divisions -> 64 Districts cascading + Same as Present Address
    const bdGeo = {
        'Dhaka': ['Dhaka', 'Faridpur', 'Gazipur', 'Gopalganj', 'Kishoreganj', 'Madaripur', 'Manikganj', 'Munshiganj', 'Narayanganj', 'Narsingdi', 'Rajbari', 'Shariatpur', 'Tangail'],
        'Chattogram': ['Bandarban', 'Brahmanbaria', 'Chandpur', 'Chattogram', 'Cumilla', 'Cox\'s Bazar', 'Feni', 'Khagrachhari', 'Lakshmipur', 'Noakhali', 'Rangamati'],
        'Rajshahi': ['Bogura', 'Chapainawabganj', 'Joypurhat', 'Naogaon', 'Natore', 'Pabna', 'Rajshahi', 'Sirajganj'],
        'Khulna': ['Bagerhat', 'Chuadanga', 'Jashore', 'Jhenaidah', 'Khulna', 'Kushtia', 'Magura', 'Meherpur', 'Narail', 'Satkhira'],
        'Barishal': ['Barguna', 'Barishal', 'Bhola', 'Jhalokati', 'Patuakhali', 'Pirojpur'],
        'Sylhet': ['Habiganj', 'Moulvibazar', 'Sunamganj', 'Sylhet'],
        'Rangpur': ['Dinajpur', 'Gaibandha', 'Kurigram', 'Lalmonirhat', 'Nilphamari', 'Panchagarh', 'Rangpur', 'Thakurgaon'],
        'Mymensingh': ['Jamalpur', 'Mymensingh', 'Netrokona', 'Sherpur']
    };

    function initBdAddress(divId, distId) {
        const divEl = document.getElementById(divId);
        const distEl = document.getElementById(distId);
        if (!divEl || !distEl) return;

        Object.keys(bdGeo).forEach(d => divEl.add(new Option(d, d)));
        if (divEl.dataset.selected) divEl.value = divEl.dataset.selected;

        function fillDistricts(selectedDist) {
            distEl.innerHTML = '<option value="">-- District --</option>';
            (bdGeo[divEl.value] || []).forEach(dist => distEl.add(new Option(dist, dist)));
            if (selectedDist) distEl.value = selectedDist;
        }

        fillDistricts(distEl.dataset.selected);
        divEl.addEventListener('change', () => fillDistricts(''));
    }

    initBdAddress('presDiv', 'presDist');
    initBdAddress('permDiv', 'permDist');

    const sameChk = document.getElementById('sameAsPresent');
    if (sameChk) {
        sameChk.addEventListener('change', function () {
            if (!this.checked) return;
            const presDiv = document.getElementById('presDiv');
            const permDiv = document.getElementById('permDiv');
            const presDist = document.getElementById('presDist');
            const permDist = document.getElementById('permDist');
            if (presDiv && permDiv) {
                permDiv.value = presDiv.value;
                permDiv.dispatchEvent(new Event('change'));
                if (presDist && permDist) permDist.value = presDist.value;
            }
            document.getElementById('permThana').value = document.getElementById('presThana').value;
            document.getElementById('permPost').value = document.getElementById('presPost').value;
            document.getElementById('permVill').value = document.getElementById('presVill').value;
        });
    }
});
</script>
@endpush
