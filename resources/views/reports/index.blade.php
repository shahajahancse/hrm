@extends('layouts.app')

@section('title', 'Reports & Grid Window')
@section('page-title', "HR, Attendance & Payroll Reports — {$company->name}")

@section('content')
<div class="row g-3">
    <!-- Left: Garments-style Grid Filters & Employee Checklist -->
    <div class="col-lg-5">
        <div class="card mb-3">
            <div class="card-header bg-white fw-semibold">
                <i class="fa-solid fa-calendar-days text-primary me-1"></i> Date, Mode &amp; Category Options
            </div>
            <div class="card-body">
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small mb-0">From Date / Date</label>
                        <input type="date" id="rptFrom" value="{{ now()->toDateString() }}" class="form-control form-control-sm">
                    </div>
                    <div class="col-6">
                        <label class="form-label small mb-0">To Date</label>
                        <input type="date" id="rptTo" value="{{ now()->toDateString() }}" class="form-control form-control-sm">
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-4">
                        <label class="form-label small mb-0">Month</label>
                        <input type="month" id="rptMonth" value="{{ now()->format('Y-m') }}" class="form-control form-control-sm">
                    </div>
                    <div class="col-4">
                        <label class="form-label small mb-0">OT Mode</label>
                        <select id="rptMode" class="form-select form-select-sm">
                            <option value="actual">Actual Mode</option>
                            @companyCan('mode.7pm')<option value="7pm">7PM Mode</option>@endcompanyCan
                            @companyCan('mode.9pm')<option value="9pm">9PM Mode</option>@endcompanyCan
                            @companyCan('mode.10pm')<option value="10pm">10PM Mode</option>@endcompanyCan
                            @companyCan('mode.12am')<option value="12am">12AM Mode</option>@endcompanyCan
                        </select>
                    </div>
                    <div class="col-4">
                        <label class="form-label small mb-0">Sheet Type</label>
                        <select id="rptSheet" class="form-select form-select-sm">
                            <option value="actual">Actual</option>
                            @companyCan('payroll.compliance')<option value="compliance">Compliance</option>@endcompanyCan
                        </select>
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    @if($company->industry_type !== \App\Models\Company::INDUSTRY_BANK)
                    <div class="{{ $company->industry_type === \App\Models\Company::INDUSTRY_GARMENTS ? 'col-6' : 'col-6' }}">
                        <label class="form-label small mb-0">Unit</label>
                        <select id="rptUnit" class="form-select form-select-sm rpt-emp-filter"><option value="">-- All Units --</option>@foreach($units as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select>
                    </div>
                    @endif
                    @if($company->industry_type !== \App\Models\Company::INDUSTRY_GARMENTS)
                    <div class="col-6">
                        <label class="form-label small mb-0">Branch</label>
                        <select id="rptBranch" class="form-select form-select-sm rpt-emp-filter"><option value="">-- All Branches --</option>@foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</select>
                    </div>
                    @endif
                    <div class="col-6">
                        <label class="form-label small mb-0">Department</label>
                        <select id="rptDept" class="form-select form-select-sm rpt-emp-filter"><option value="">-- All Departments --</option>@foreach($departments as $dept)<option value="{{ $dept->id }}">{{ $dept->name }}</option>@endforeach</select>
                    </div>
                </div>
                @if($company->hasFeature('floor_line_hierarchy'))
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label small mb-0">Section</label>
                        <select id="rptSec" class="form-select form-select-sm rpt-emp-filter"><option value="">-- All --</option>@foreach($sections as $s)<option value="{{ $s->id }}" data-department="{{ $s->department_id }}">{{ $s->name }}</option>@endforeach</select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small mb-0">Line</label>
                        <select id="rptLine" class="form-select form-select-sm rpt-emp-filter"><option value="">-- All --</option>@foreach($lines as $l)<option value="{{ $l->id }}" data-section="{{ $l->section_id }}">{{ $l->name }}</option>@endforeach</select>
                    </div>
                </div>
                @endif
            </div>
        </div>

        <!-- Employee Checklist (for Job Card / Selected Employees) -->
        <div class="card">
            <div class="card-header bg-white d-flex justify-content-between align-items-center py-2">
                <span class="fw-semibold small">Employees (<span id="rptEmpCount">0</span>)</span>
                <div class="d-flex gap-1 align-items-center">
                    <input type="text" id="rptEmpSearch" class="form-control form-control-sm" placeholder="Filter..." style="width: 120px;">
                    <button type="button" id="btnRptLoadEmp" class="btn btn-sm btn-outline-primary py-0 px-2">Load</button>
                </div>
            </div>
            <div class="card-body p-0" style="max-height: 290px; overflow-y: auto;">
                <table class="table table-sm table-hover mb-0 no-datatable">
                    <thead class="table-light sticky-top">
                        <tr>
                            <th style="width: 32px;"><input type="checkbox" id="rptCheckAll" class="form-check-input"></th>
                            <th>Code</th>
                            <th>Name</th>
                            <th>Dept / Line</th>
                        </tr>
                    </thead>
                    <tbody id="rptEmpBody">
                        <tr><td colspan="4" class="text-center text-muted small py-3">Select Unit/Dept/Line or click <strong>Load</strong> to pick specific employees (optional for Job Card).</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Right: All Report Buttons (Merged on One Page) -->
    <div class="col-lg-7">
        @foreach($catalog as $category => $items)
            <div class="card mb-2">
                <div class="card-header bg-white py-2 fw-semibold text-primary small">
                    <i class="fa-solid fa-folder-open me-1"></i> {{ $category }}
                </div>
                <div class="card-body p-2">
                    <div class="row g-2">
                        @if($category === 'Attendance & Manpower')
                            <div class="col-xl-6 col-12">
                                <div class="btn-group btn-group-sm w-100">
                                    <button type="button" id="btnOpenJobCard" class="btn btn-primary text-start text-truncate flex-fill">
                                        <i class="fa-solid fa-address-card me-1"></i> Job Card (Single / Bulk Print)
                                    </button>
                                </div>
                            </div>
                        @endif
                        @foreach($items as $rpt)
                            <div class="col-xl-6 col-12">
                                <div class="btn-group btn-group-sm w-100">
                                    <button type="button" class="btn btn-outline-dark text-start text-truncate flex-fill rpt-open" data-report="{{ $rpt['key'] }}" data-action="view" title="{{ $rpt['desc'] }}">
                                        <i class="fa-solid {{ $rpt['icon'] }} text-primary me-1"></i> {{ $rpt['title'] }}
                                    </button>
                                    <button type="button" class="btn btn-outline-success rpt-open" data-report="{{ $rpt['key'] }}" data-action="export" title="Download Excel (.csv)" style="flex: 0 0 auto;">
                                        <i class="fa-solid fa-file-excel"></i>
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const viewBase = "{{ route('reports.view', [], false) }}";
    const exportBase = "{{ route('reports.export', [], false) }}";
    const jobCardBase = "{{ route('attendance.job-card', [], false) }}";

    function buildFilterParams(extra = {}) {
        const params = new URLSearchParams({
            ...extra,
            from_date: document.getElementById('rptFrom').value,
            to_date: document.getElementById('rptTo').value,
            month: document.getElementById('rptMonth').value,
            unit_id: document.getElementById('rptUnit')?.value || '',
            branch_id: document.getElementById('rptBranch')?.value || '',
            department_id: document.getElementById('rptDept')?.value || '',
            section_id: document.getElementById('rptSec')?.value || '',
            line_id: document.getElementById('rptLine')?.value || '',
            mode: document.getElementById('rptMode').value,
            sheet_type: document.getElementById('rptSheet').value,
        });
        document.querySelectorAll('.rpt-emp-chk:checked').forEach(chk => {
            params.append('employee_ids[]', chk.value);
        });
        return params;
    }

    document.querySelectorAll('.rpt-open').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const params = buildFilterParams({ report: this.dataset.report });
            const targetUrl = (this.dataset.action === 'export' ? exportBase : viewBase) + '?' + params.toString();
            window.open(targetUrl, '_blank');
        });
    });

    document.getElementById('btnOpenJobCard')?.addEventListener('click', function () {
        const params = buildFilterParams();
        window.open(jobCardBase + '?' + params.toString(), '_blank');
    });

    const empBody = document.getElementById('rptEmpBody');
    const empCount = document.getElementById('rptEmpCount');
    const checkAll = document.getElementById('rptCheckAll');
    const searchInput = document.getElementById('rptEmpSearch');

    async function loadRptEmployees() {
        const params = new URLSearchParams({
            unit_id: document.getElementById('rptUnit')?.value || '',
            branch_id: document.getElementById('rptBranch')?.value || '',
            department_id: document.getElementById('rptDept')?.value || '',
            section_id: document.getElementById('rptSec')?.value || '',
            line_id: document.getElementById('rptLine')?.value || '',
        });
        empBody.innerHTML = '<tr><td colspan="4" class="text-center text-muted small py-2">Loading...</td></tr>';
        const res = await fetch("{{ route('shifts.filter-employees', [], false) }}?" + params.toString());
        const list = await res.json();
        empCount.textContent = list.length;
        if (!list.length) {
            empBody.innerHTML = '<tr><td colspan="4" class="text-center text-muted small py-2">No active employees matched.</td></tr>';
            return;
        }
        empBody.innerHTML = list.map(e => `
            <tr class="rpt-emp-row">
                <td><input type="checkbox" value="${e.id}" class="form-check-input rpt-emp-chk"></td>
                <td><code>${e.code}</code></td>
                <td class="small fw-semibold">${e.name}</td>
                <td class="small">${e.dept} / ${e.line}</td>
            </tr>
        `).join('');
        if (checkAll) checkAll.checked = false;
    }

    document.getElementById('btnRptLoadEmp')?.addEventListener('click', loadRptEmployees);
    document.querySelectorAll('.rpt-emp-filter').forEach(el => el.addEventListener('change', loadRptEmployees));

    const rptDept = document.getElementById('rptDept');
    const rptSec = document.getElementById('rptSec');
    const rptLine = document.getElementById('rptLine');
    rptDept?.addEventListener('change', function () {
        const dId = this.value;
        Array.from(rptSec?.options || []).forEach(o => { if (o.value) o.hidden = dId !== '' && o.dataset.department !== dId; });
        if (rptSec?.selectedOptions[0]?.hidden) rptSec.value = '';
    });
    rptSec?.addEventListener('change', function () {
        const sId = this.value;
        Array.from(rptLine?.options || []).forEach(o => { if (o.value) o.hidden = sId !== '' && o.dataset.section !== sId; });
        if (rptLine?.selectedOptions[0]?.hidden) rptLine.value = '';
    });

    checkAll?.addEventListener('change', function () {
        document.querySelectorAll('.rpt-emp-chk').forEach(chk => {
            if (chk.closest('tr').style.display !== 'none') chk.checked = this.checked;
        });
    });

    searchInput?.addEventListener('input', function () {
        const q = this.value.toLowerCase().trim();
        document.querySelectorAll('.rpt-emp-row').forEach(tr => {
            tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
        });
    });
});
</script>
@endpush
