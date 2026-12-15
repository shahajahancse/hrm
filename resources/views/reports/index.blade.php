@extends('layouts.app')

@section('title', 'All Reports Center')
@section('page-title', "All Reports (HTML Print / PDF & Excel) — {$company->name}")

@section('content')
<div class="card mb-3">
    <div class="card-header bg-white fw-semibold">
        <i class="fa-solid fa-filter text-primary me-1"></i> Report Filters (Applied to HTML Print/PDF &amp; Excel Export)
    </div>
    <div class="card-body">
        <div class="row g-2 align-items-end">
            <div class="col-md-2 col-sm-6">
                <label class="form-label small mb-1">From Date / Date</label>
                <input type="date" id="rptFrom" value="{{ now()->toDateString() }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-2 col-sm-6">
                <label class="form-label small mb-1">To Date</label>
                <input type="date" id="rptTo" value="{{ now()->toDateString() }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-2 col-sm-6">
                <label class="form-label small mb-1">Month</label>
                <input type="month" id="rptMonth" value="{{ now()->format('Y-m') }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-2 col-sm-6">
                <label class="form-label small mb-1">Department</label>
                <select id="rptDept" class="form-select form-select-sm">
                    <option value="">All Departments</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 col-sm-6">
                <label class="form-label small mb-1">OT / Report Mode</label>
                <select id="rptMode" class="form-select form-select-sm">
                    <option value="actual">Actual Mode</option>
                    @companyCan('mode.7pm')<option value="7pm">7PM Mode</option>@endcompanyCan
                    @companyCan('mode.9pm')<option value="9pm">9PM Mode</option>@endcompanyCan
                    @companyCan('mode.10pm')<option value="10pm">10PM Mode</option>@endcompanyCan
                    @companyCan('mode.12am')<option value="12am">12AM Mode</option>@endcompanyCan
                </select>
            </div>
            <div class="col-md-2 col-sm-6">
                <label class="form-label small mb-1">Salary Sheet Type</label>
                <select id="rptSheet" class="form-select form-select-sm">
                    <option value="actual">Actual</option>
                    @companyCan('payroll.compliance')<option value="compliance">Compliance</option>@endcompanyCan
                </select>
            </div>
        </div>
    </div>
</div>

@foreach($catalog as $category => $items)
    <div class="card mb-3">
        <div class="card-header bg-white fw-semibold text-primary">
            <i class="fa-solid fa-folder-open me-1"></i> {{ $category }}
        </div>
        <div class="card-body">
            <div class="row g-2">
                @foreach($items as $rpt)
                    <div class="col-lg-4 col-md-6">
                        <div class="border rounded p-2 h-100 d-flex flex-column justify-content-between bg-light-subtle">
                            <div class="mb-2">
                                <div class="fw-semibold small">
                                    <i class="fa-solid {{ $rpt['icon'] }} text-primary me-1"></i> {{ $rpt['title'] }}
                                </div>
                                <div class="text-muted" style="font-size: 0.76rem;">{{ $rpt['desc'] }}</div>
                            </div>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-sm btn-primary py-0 px-2 flex-fill rpt-open" data-report="{{ $rpt['key'] }}" data-action="view">
                                    <i class="fa-solid fa-print me-1"></i> View / Print PDF
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-success py-0 px-2 rpt-open" data-report="{{ $rpt['key'] }}" data-action="export">
                                    <i class="fa-solid fa-file-excel me-1"></i> Excel
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endforeach
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const viewBase = "{{ route('reports.view') }}";
    const exportBase = "{{ route('reports.export') }}";

    document.querySelectorAll('.rpt-open').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const params = new URLSearchParams({
                report: this.dataset.report,
                from_date: document.getElementById('rptFrom').value,
                to_date: document.getElementById('rptTo').value,
                month: document.getElementById('rptMonth').value,
                department_id: document.getElementById('rptDept').value,
                mode: document.getElementById('rptMode').value,
                sheet_type: document.getElementById('rptSheet').value,
            });
            const base = this.dataset.action === 'export' ? exportBase : viewBase;
            if (this.dataset.action === 'view') {
                window.open(base + '?' + params.toString(), '_blank');
            } else {
                window.location.href = base + '?' + params.toString();
            }
        });
    });
});
</script>
@endpush
