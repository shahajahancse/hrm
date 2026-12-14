@extends('layouts.app')

@section('title', 'PF & Gratuity Ledgers')
@section('page-title', "Provident Fund & Gratuity — {$company->name}")

@section('content')
<div class="row g-3">
    <div class="col-md-7">
        <div class="card"><div class="card-header bg-white fw-semibold">Provident Fund Contributions (+ Bank Interest)</div>
            <div class="card-body">
                <table class="table table-bordered table-sm">
                    <thead><tr><th>Month</th><th>Employee</th><th>Emp Cont.</th><th>Co Cont.</th><th>Interest</th><th>Total Added</th></tr></thead>
                    <tbody>@foreach($pfContributions as $pf)
                        <tr><td>{{ $pf->salary_month }}</td><td>{{ $pf->employee?->full_name }}</td><td>{{ number_format($pf->employee_amount, 2) }}</td><td>{{ number_format($pf->employer_amount, 2) }}</td><td>{{ number_format($pf->interest_amount, 2) }}</td><td class="fw-bold">{{ number_format($pf->total_added, 2) }}</td></tr>
                    @endforeach</tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-md-5">
        <div class="card"><div class="card-header bg-white fw-semibold">Gratuity Accrual Ledger</div>
            <div class="card-body">
                <table class="table table-bordered table-sm">
                    <thead><tr><th>Month</th><th>Employee</th><th>Accrued Amount</th></tr></thead>
                    <tbody>@foreach($gratuities as $g)
                        <tr><td>{{ $g->salary_month }}</td><td>{{ $g->employee?->full_name }}</td><td class="fw-bold">{{ number_format($g->accrued_amount, 2) }}</td></tr>
                    @endforeach</tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
