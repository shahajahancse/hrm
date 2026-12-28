@extends('layouts.app')

@section('title', 'Leave Application Form')
@section('page-title', "Leave Application Form — {$company->name}")

@push('styles')
<style>
@media print {
    @page { size: A4 portrait; margin: 12mm; }
    html, body, .hrm-wrapper, .hrm-main, .hrm-content {
        height: auto !important;
        overflow: visible !important;
        display: block !important;
        margin: 0 !important;
        padding: 0 !important;
        background: #fff !important;
    }
    #hrmSidebar, .hrm-topbar, .no-print { display: none !important; }
    .leave-form-sheet { border: 1px solid #333 !important; box-shadow: none !important; }
}
</style>
@endpush

@section('content')
<div class="mb-3 d-flex justify-content-between align-items-center no-print">
    <a href="{{ route('leave.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="fa-solid fa-arrow-left me-1"></i> Back to Leave Management
    </a>
    <button type="button" onclick="window.print()" class="btn btn-sm btn-primary">
        <i class="fa-solid fa-print me-1"></i> Print / Download PDF
    </button>
</div>

<div class="card leave-form-sheet mx-auto" style="max-width: 820px;">
    <div class="card-body p-4">
        <div class="d-flex justify-content-between small text-muted mb-2">
            <span>Effective Date: {{ now()->format('d.m.Y') }}</span>
            <span>Document: HR/LV/{{ $employee->employee_code }}</span>
        </div>

        <div class="text-center border-bottom pb-2 mb-3">
            <h4 class="fw-bold mb-0">{{ $company->name }}</h4>
            <div class="small text-muted">{{ $company->address ?? strtoupper($company->industry_type) . ' DIVISION' }}</div>
            <div class="mt-2 d-inline-block border border-dark rounded px-3 py-1 fw-bold">
                LEAVE APPLICATION FORM (ছুটির আবেদন ফরম)
            </div>
        </div>

        <div class="row g-2 mb-3 small">
            <div class="col-6"><strong>Date:</strong> {{ now()->format('d M Y') }}</div>
            <div class="col-6 text-end"><strong>Card / ID No:</strong> <code>{{ $employee->employee_code }}</code></div>
            <div class="col-6"><strong>Applicant Name:</strong> {{ $employee->full_name }}</div>
            <div class="col-6"><strong>Designation:</strong> {{ $employee->designation?->name ?? '-' }}</div>
            <div class="col-6"><strong>Department:</strong> {{ $employee->department?->name ?? '-' }}</div>
            <div class="col-6"><strong>Section / Line:</strong> {{ $employee->section?->name ?? '-' }} / {{ $employee->line?->name ?? '-' }}</div>
            <div class="col-6"><strong>Join Date:</strong> {{ $employee->join_date?->format('d M Y') ?? '-' }}</div>
            <div class="col-6"><strong>Phone:</strong> {{ $employee->phone ?? '-' }}</div>
        </div>

        <div class="border rounded p-3 bg-light mb-3 small">
            <p class="mb-2">
                <strong>To, The HR / Admin Manager,</strong><br>
                I hereby request leave for <strong>{{ $days }} day(s)</strong>
                of <strong>{{ $leaveType?->name ?? 'Leave' }}</strong>
                from <strong>{{ \Carbon\Carbon::parse($fromDate)->format('d M Y') }}</strong>
                to <strong>{{ \Carbon\Carbon::parse($toDate)->format('d M Y') }}</strong>.
            </p>
            <div><strong>Reason / Remarks:</strong> {{ $reason !== '' ? $reason : '____________________________________________________' }}</div>
        </div>

        <h6 class="fw-semibold small mb-2">Leave Balance Summary ({{ \Carbon\Carbon::parse($fromDate)->year }})</h6>
        <table class="table table-bordered table-sm small mb-4 no-datatable">
            <thead class="table-light">
                <tr>
                    <th>Leave Type</th>
                    <th>Code</th>
                    <th class="text-center">Entitled (Days)</th>
                    <th class="text-center">Enjoyed (Days)</th>
                    <th class="text-center">Remaining Balance</th>
                </tr>
            </thead>
            <tbody>
                @foreach($balances as $b)
                    <tr>
                        <td>{{ $b['name'] }}</td>
                        <td>{{ $b['code'] }}</td>
                        <td class="text-center">{{ $b['allocated'] }}</td>
                        <td class="text-center">{{ $b['used'] }}</td>
                        <td class="text-center fw-bold text-primary">{{ $b['remaining'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="row text-center small mt-5 pt-4">
            <div class="col-3"><div class="border-top border-dark pt-1">Applicant Signature</div></div>
            <div class="col-3"><div class="border-top border-dark pt-1">Line Chief / In-Charge</div></div>
            <div class="col-3"><div class="border-top border-dark pt-1">HR Officer</div></div>
            <div class="col-3"><div class="border-top border-dark pt-1">Authorized Signatory</div></div>
        </div>
    </div>
</div>
@endsection
