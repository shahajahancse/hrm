@extends('layouts.app')

@section('title', 'PF & Gratuity Ledgers')
@section('page-title', "Provident Fund & Gratuity — {$company->name}")

@section('content')
<div class="card mb-3">
    <div class="card-header bg-white fw-semibold py-2">Employee PF &amp; Gratuity Settlement Summary</div>
    <div class="card-body pt-2 table-responsive">
        <table class="table table-bordered table-sm align-middle" style="font-size:12px;">
            <thead class="table-light">
                <tr>
                    <th>Employee</th>
                    <th>Emp PF</th>
                    <th>Co PF</th>
                    <th>Interest</th>
                    <th>Total PF</th>
                    <th>Gratuity</th>
                    <th>Grand Total</th>
                    <th>Unpaid Due</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($summary as $row)
                    @php
                        $emp = $row['employee'];
                        $grand = $row['pf_total'] + $row['gratuity_total'];
                        $unpaid = $row['pf_unpaid'] + $row['gratuity_unpaid'];
                    @endphp
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $emp?->full_name }}</div>
                            <div class="text-muted" style="font-size:11px;">{{ $emp?->employee_code }}</div>
                        </td>
                        <td>{{ number_format($row['emp_cont'], 2) }}</td>
                        <td>{{ number_format($row['co_cont'], 2) }}</td>
                        <td>{{ number_format($row['interest'], 2) }}</td>
                        <td class="fw-semibold">{{ number_format($row['pf_total'], 2) }}</td>
                        <td>{{ number_format($row['gratuity_total'], 2) }}</td>
                        <td class="fw-bold text-primary">{{ number_format($grand, 2) }}</td>
                        <td class="fw-bold text-danger">{{ number_format($unpaid, 2) }}</td>
                        <td>
                            @if($row['has_unpaid'])
                                <span class="badge bg-warning text-dark">UNPAID</span>
                            @else
                                <span class="badge bg-success">DISBURSED</span>
                            @endif
                        </td>
                        <td class="text-nowrap">
                            <button type="button" class="btn btn-sm btn-outline-dark py-0 px-2 btn-print-pf" data-url="{{ route('pf.slip', $emp) }}"><i class="fa-solid fa-print me-1"></i>Slip</button>
                            @if($row['has_unpaid'])
                                @companyCan('pf.manage')
                                <form action="{{ route('pf.disburse', $emp) }}" method="POST" class="d-inline" onsubmit="return confirm('Mark all unpaid PF & Gratuity as disbursed for {{ $emp?->full_name }}?')">
                                    @csrf
                                    <button class="btn btn-sm btn-success py-0 px-2">Disburse</button>
                                </form>
                                @endcompanyCan
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="text-center text-muted py-2">No PF or Gratuity accruals yet. Run monthly Payroll Process first.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="row g-3">
    <div class="col-md-7">
        <div class="card"><div class="card-header bg-white fw-semibold py-2">Monthly Provident Fund Contributions (+ Bank Interest)</div>
            <div class="card-body pt-2 table-responsive">
                <table class="table table-bordered table-sm" style="font-size:12px;">
                    <thead><tr><th>Month</th><th>Employee</th><th>Emp Cont.</th><th>Co Cont.</th><th>Interest</th><th>Total Added</th><th>Status</th></tr></thead>
                    <tbody>@foreach($pfContributions as $pf)
                        <tr>
                            <td>{{ $pf->salary_month }}</td>
                            <td>{{ $pf->employee?->full_name }}</td>
                            <td>{{ number_format($pf->employee_amount, 2) }}</td>
                            <td>{{ number_format($pf->employer_amount, 2) }}</td>
                            <td>{{ number_format($pf->interest_amount, 2) }}</td>
                            <td class="fw-bold">{{ number_format($pf->total_added, 2) }}</td>
                            <td><span class="badge bg-{{ $pf->is_disbursed ? 'success' : 'warning text-dark' }}">{{ $pf->is_disbursed ? 'Disbursed' : 'Due' }}</span></td>
                        </tr>
                    @endforeach</tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-md-5">
        <div class="card"><div class="card-header bg-white fw-semibold py-2">Monthly Gratuity Accrual Ledger</div>
            <div class="card-body pt-2 table-responsive">
                <table class="table table-bordered table-sm" style="font-size:12px;">
                    <thead><tr><th>Month</th><th>Employee</th><th>Accrued Amount</th><th>Status</th></tr></thead>
                    <tbody>@foreach($gratuities as $g)
                        <tr>
                            <td>{{ $g->salary_month }}</td>
                            <td>{{ $g->employee?->full_name }}</td>
                            <td class="fw-bold">{{ number_format($g->accrued_amount, 2) }}</td>
                            <td><span class="badge bg-{{ $g->is_disbursed ? 'success' : 'warning text-dark' }}">{{ $g->is_disbursed ? 'Disbursed' : 'Due' }}</span></td>
                        </tr>
                    @endforeach</tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<iframe id="pfPrintFrame" class="d-none"></iframe>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.btn-print-pf').forEach(function (btn) {
    btn.addEventListener('click', function () {
        const frame = document.getElementById('pfPrintFrame');
        if (!frame) return;
        frame.onload = function () {
            frame.contentWindow.focus();
            frame.contentWindow.print();
        };
        frame.src = this.dataset.url;
    });
});
</script>
@endpush
