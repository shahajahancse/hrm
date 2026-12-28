@extends('layouts.app')

@section('title', 'Earn Leave Process')
@section('page-title', "Earn Leave Process & Encashment — {$company->name}")

@section('content')
<div class="card mb-3">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-end gap-2">
        <form action="{{ route('payroll.earn-leave') }}" method="GET" class="d-flex align-items-end gap-2">
            <div>
                <label class="form-label small mb-0">View Year</label>
                <input type="number" name="year" value="{{ $year }}" class="form-control form-control-sm" style="width: 110px;">
            </div>
            <button class="btn btn-sm btn-outline-dark">View</button>
        </form>

        <div class="d-flex flex-wrap align-items-end gap-2">
            <form action="{{ route('leave.earn.calculate') }}" method="POST" class="d-flex align-items-end gap-2">@csrf
                <div>
                    <label class="form-label small mb-0">Calculate Earn Leave (Year)</label>
                    <input type="number" name="year" value="{{ $year }}" class="form-control form-control-sm" style="width: 110px;">
                </div>
                <button class="btn btn-sm btn-primary"><i class="fa-solid fa-calculator me-1"></i> Run Process</button>
            </form>
            <a href="{{ route('reports.view', ['report' => 'earn_leave_summary', 'month' => $year . '-01']) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                <i class="fa-solid fa-print me-1"></i> Earn Leave Report
            </a>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white fw-semibold">Earn Leave Summary ({{ $year }})</div>
    <div class="card-body table-responsive">
        <table class="table table-bordered table-sm align-middle">
            <thead>
                <tr>
                    <th>SL</th>
                    <th>Code</th>
                    <th>Employee</th>
                    <th>Department</th>
                    <th>Present Days</th>
                    <th>Earned Days (1/18)</th>
                    <th>Encashed Days</th>
                    <th>Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach($earnLeaves as $idx => $el)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td><code>{{ $el->employee?->employee_code }}</code></td>
                        <td class="fw-semibold">{{ $el->employee?->full_name }}</td>
                        <td>{{ $el->employee?->department?->name ?? '-' }}</td>
                        <td>{{ $el->present_days }}</td>
                        <td class="fw-bold text-primary">{{ $el->earned_days }}</td>
                        <td>{{ $el->encashed_days ?? 0 }}</td>
                        <td>{{ number_format((float) ($el->encashment_amount ?? 0), 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
