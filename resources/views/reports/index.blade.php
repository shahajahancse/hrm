@extends('layouts.app')

@section('title', 'Dynamic Report Center')
@section('page-title', "Reports & Excel/CSV Exports — {$company->name}")

@section('content')
<div class="row g-3">
    <div class="col-md-6">
        <div class="card"><div class="card-header bg-white fw-semibold"><i class="fa-solid fa-file-excel text-success me-1"></i> Daily Attendance Export (CSV/Excel)</div>
            <div class="card-body">
                <form action="{{ route('reports.attendance') }}" method="GET" class="d-flex gap-2">
                    <input type="date" name="date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required>
                    <button class="btn btn-primary btn-sm text-nowrap"><i class="fa-solid fa-download me-1"></i> Export</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card"><div class="card-header bg-white fw-semibold"><i class="fa-solid fa-file-excel text-success me-1"></i> Salary Sheet Export (Actual / Compliance)</div>
            <div class="card-body">
                <form action="{{ route('reports.payroll') }}" method="GET" class="d-flex gap-2">
                    <input type="month" name="month" value="{{ now()->format('Y-m') }}" class="form-control form-control-sm" required>
                    @companyCan('payroll.compliance')
                    <select name="sheet_type" class="form-select form-select-sm">
                        <option value="actual">Actual</option>
                        <option value="compliance">Compliance</option>
                    </select>
                    @endcompanyCan
                    <button class="btn btn-primary btn-sm text-nowrap"><i class="fa-solid fa-download me-1"></i> Export</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card"><div class="card-header bg-white fw-semibold">Provident Fund Ledger Export</div>
            <div class="card-body">
                <a href="{{ route('reports.pf') }}" class="btn btn-outline-primary btn-sm">
                    <i class="fa-solid fa-download me-1"></i> Download PF Ledger CSV
                </a>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card"><div class="card-header bg-white fw-semibold">Store &amp; Welfare Summary Export</div>
            <div class="card-body">
                <a href="{{ route('reports.store-welfare') }}" class="btn btn-outline-primary btn-sm">
                    <i class="fa-solid fa-download me-1"></i> Download Store &amp; Welfare CSV
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
