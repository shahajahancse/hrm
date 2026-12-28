<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Maternity Benefit — {{ $installment === 1 ? '1st' : '2nd' }} Installment</title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; font-size: 12px; color: #111; margin: 20px; }
        .sheet { max-width: 820px; margin: 0 auto; border: 1px solid #333; padding: 18px 22px; }
        .hdr { text-align: center; border-bottom: 2px solid #222; padding-bottom: 8px; margin-bottom: 14px; }
        .hdr h2 { margin: 0; font-size: 18px; }
        .hdr p { margin: 2px 0; font-size: 12px; color: #444; }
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
    $emp = $record->employee;
    $instDate = $installment === 1 ? $record->first_installment_date : $record->second_installment_date;
    $instAmt = $installment === 1 ? (float) $record->first_installment_amount : (float) $record->second_installment_amount;
    $payDays = (int) ($record->pay_day ?: floor(($record->leave_start_date->diffInDays($record->leave_end_date) + 1) / 2));
@endphp
<div class="sheet">
    <div class="hdr">
        <h2>{{ $company->name }}</h2>
        <p>{{ $company->address ?? 'Garments Division' }}</p>
        <div class="badge">MATERNITY BENEFIT PAYMENT SHEET — {{ $installment === 1 ? '1ST INSTALLMENT (প্রথম কিস্তি)' : '2ND INSTALLMENT (দ্বিতীয় কিস্তি)' }}</div>
    </div>

    <table>
        <tr>
            <th>Employee ID</th><td>{{ $emp?->employee_code }}</td>
            <th>Employee Name</th><td>{{ $emp?->full_name }}</td>
        </tr>
        <tr>
            <th>Department</th><td>{{ $emp?->department?->name ?? '-' }}</td>
            <th>Designation</th><td>{{ $emp?->designation?->name ?? '-' }}</td>
        </tr>
        <tr>
            <th>Section / Line</th><td>{{ $emp?->section?->name ?? '-' }} / {{ $emp?->line?->name ?? '-' }}</td>
            <th>Joining Date</th><td>{{ $emp?->join_date?->format('d M Y') ?? '-' }}</td>
        </tr>
        <tr>
            <th>Inform Date (নোটিশ)</th><td>{{ $record->inform_date?->format('d M Y') ?? '-' }}</td>
            <th>Probable Delivery Date</th><td>{{ $record->expected_delivery_date?->format('d M Y') ?? '-' }}</td>
        </tr>
        <tr>
            <th>Maternity Leave Period</th><td>{{ $record->leave_start_date->format('d M Y') }} &rarr; {{ $record->leave_end_date->format('d M Y') }}</td>
            <th>Payment Date</th><td><strong>{{ $instDate?->format('d M Y') ?? '-' }}</strong></td>
        </tr>
    </table>

    <table>
        <thead>
            <tr>
                <th>Particulars</th>
                <th class="num">Amount / Days</th>
            </tr>
        </thead>
        <tbody>
            <tr><td>Previous Month Gross Salary</td><td class="num">{{ number_format((float) $record->prev_month_salary, 2) }}</td></tr>
            <tr><td>Attendance Bonus</td><td class="num">{{ number_format((float) $record->attn_bonus, 2) }}</td></tr>
            <tr><td>Festival Bonus {{ $record->festival_month ? "({$record->festival_month})" : '' }}</td><td class="num">{{ number_format((float) $record->festival_bonus, 2) }}</td></tr>
            <tr><td>Other Benefit {{ $record->benefit_month ? "({$record->benefit_month})" : '' }}</td><td class="num">{{ number_format((float) $record->other_benefit, 2) }}</td></tr>
            <tr><td>Payable Days ({{ $installment === 1 ? '1st' : '2nd' }} Installment)</td><td class="num">{{ $payDays }} days (Total {{ $record->total_pay_day ?: ($payDays * 2) }} days)</td></tr>
            <tr>
                <th>Net Payable ({{ $installment === 1 ? '1st' : '2nd' }} Installment)</th>
                <th class="num">{{ number_format($instAmt, 2) }} BDT</th>
            </tr>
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
