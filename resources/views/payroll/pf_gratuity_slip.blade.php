<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>PF &amp; Gratuity Settlement Voucher — {{ $employee->employee_code }}</title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; font-size: 12px; color: #111; margin: 20px; }
        .sheet { max-width: 760px; margin: 0 auto; border: 1.5px solid #222; padding: 18px 22px; }
        .hdr { text-align: center; border-bottom: 2px solid #222; padding-bottom: 8px; margin-bottom: 14px; }
        .hdr h2 { margin: 0; font-size: 18px; }
        .hdr p { margin: 2px 0; font-size: 11px; color: #444; }
        .badge { display: inline-block; border: 1px solid #222; padding: 3px 12px; font-weight: 700; margin-top: 6px; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        th, td { border: 1px solid #777; padding: 6px 8px; text-align: left; }
        th { background: #f3f4f6; }
        .num { text-align: right; }
        .sigs { display: flex; justify-content: space-between; margin-top: 48px; }
        .sig { width: 22%; text-align: center; border-top: 1px solid #222; padding-top: 4px; font-size: 11px; }
        @media print { body { margin: 0; } .sheet { border: none; } }
    </style>
</head>
<body>
@php
    $empCont = (float) $pfRows->sum('employee_amount');
    $coCont = (float) $pfRows->sum('employer_amount');
    $interest = (float) $pfRows->sum('interest_amount');
    $totalPf = (float) $pfRows->sum('total_added');
    $totalGrat = (float) $gratRows->sum('accrued_amount');
    $grandTotal = $totalPf + $totalGrat;
    $unpaidTotal = (float) $pfRows->where('is_disbursed', false)->sum('total_added') + (float) $gratRows->where('is_disbursed', false)->sum('accrued_amount');
@endphp
<div class="sheet">
    <div class="hdr">
        <h2>{{ $company->name }}</h2>
        <p>{{ $company->address ?? '' }}</p>
        <div class="badge">PROVIDENT FUND &amp; GRATUITY SETTLEMENT VOUCHER</div>
    </div>

    <table>
        <tr>
            <th>Employee ID</th><td>{{ $employee->employee_code }}</td>
            <th>Employee Name</th><td>{{ $employee->full_name }}</td>
        </tr>
        <tr>
            <th>Department</th><td>{{ $employee->department?->name ?? '-' }}</td>
            <th>Designation</th><td>{{ $employee->designation?->name ?? '-' }}</td>
        </tr>
        <tr>
            <th>Joining Date</th><td>{{ $employee->join_date?->format('d M Y') ?? '-' }}</td>
            <th>Voucher Date</th><td>{{ now()->format('d M Y') }}</td>
        </tr>
    </table>

    <table>
        <thead>
            <tr>
                <th>Particulars</th>
                <th class="num">Amount (BDT)</th>
            </tr>
        </thead>
        <tbody>
            <tr><td>Employee PF Contribution ({{ $pfRows->count() }} months)</td><td class="num">{{ number_format($empCont, 2) }}</td></tr>
            <tr><td>Employer PF Contribution</td><td class="num">{{ number_format($coCont, 2) }}</td></tr>
            <tr><td>PF Bank Interest</td><td class="num">{{ number_format($interest, 2) }}</td></tr>
            <tr><th>Total Provident Fund (PF)</th><th class="num">{{ number_format($totalPf, 2) }}</th></tr>
            <tr><td>Total Gratuity Accrued ({{ $gratRows->count() }} months)</td><td class="num">{{ number_format($totalGrat, 2) }}</td></tr>
            <tr><th>Grand Total PF &amp; Gratuity</th><th class="num">{{ number_format($grandTotal, 2) }}</th></tr>
            <tr><th>Unpaid / Disbursable Balance</th><th class="num">{{ number_format($unpaidTotal, 2) }}</th></tr>
        </tbody>
    </table>

    <div class="sigs">
        <div class="sig">Prepared By</div>
        <div class="sig">HR / Admin</div>
        <div class="sig">Accounts</div>
        <div class="sig">Receiver Signature</div>
    </div>
</div>
</body>
</html>
