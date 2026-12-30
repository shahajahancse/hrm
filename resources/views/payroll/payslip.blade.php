<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payslip — {{ $sheet->employee?->employee_code }} ({{ $sheet->salary_month }})</title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; margin: 24px; color: #1e293b; font-size: 13px; }
        .slip { max-width: 720px; margin: 0 auto; border: 1px solid #cbd5e1; padding: 20px; border-radius: 6px; }
        .header { text-align: center; border-bottom: 2px solid #0177bc; padding-bottom: 10px; margin-bottom: 14px; }
        .header h2 { margin: 0; color: #0177bc; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        th { background: #f1f5f9; }
        .right { text-align: right; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
<div class="slip">
    <div class="header">
        <h2>{{ $company->name }}</h2>
        <div>Salary Payslip — <strong>{{ $sheet->salary_month }}</strong> ({{ strtoupper($sheet->sheet_type) }})</div>
    </div>

    <table>
        <tr>
            <th>Employee</th><td>{{ $sheet->employee?->full_name }} ({{ $sheet->employee?->employee_code }})</td>
            <th>Department</th><td>{{ $sheet->employee?->department?->name ?? '-' }}</td>
        </tr>
        <tr>
            <th>Designation</th><td>{{ $sheet->employee?->designation?->name ?? '-' }}</td>
            <th>Attendance</th><td>P: {{ $sheet->present_days }} | A: {{ $sheet->absent_days }} | L: {{ $sheet->leave_days }}</td>
        </tr>
    </table>

    <table>
        <thead><tr><th>Earnings</th><th class="right">Amount</th><th>Deductions</th><th class="right">Amount</th></tr></thead>
        <tbody>
            <tr><td>Basic Salary</td><td class="right">{{ number_format($sheet->basic_salary, 2) }}</td><td>Absent / ABA Deduction</td><td class="right">{{ number_format($sheet->absent_deduction + $sheet->aba_deduction, 2) }}</td></tr>
            <tr><td>House Rent</td><td class="right">{{ number_format($sheet->house_rent, 2) }}</td><td>Late Deduction</td><td class="right">{{ number_format($sheet->late_deduction, 2) }}</td></tr>
            <tr><td>Medical / Trans / Food</td><td class="right">{{ number_format($sheet->medical_allowance + $sheet->transport_allowance + $sheet->food_allowance + $sheet->other_allowances, 2) }}</td><td>Provident Fund</td><td class="right">{{ number_format($sheet->pf_deduction, 2) }}</td></tr>
            <tr><td>Overtime ({{ $sheet->ot_hours }}h)</td><td class="right">{{ number_format($sheet->ot_amount, 2) }}</td><td>Loan / Lunch / Welfare / Stamp</td><td class="right">{{ number_format($sheet->loan_deduction + $sheet->lunch_deduction + $sheet->welfare_deduction + $sheet->stamp_deduction, 2) }}</td></tr>
            <tr><td>Attendance Bonus &amp; Piece-Rate</td><td class="right">{{ number_format($sheet->attendance_bonus + $sheet->piece_rate_amount, 2) }}</td><td>Tax / TDS &amp; Prev. Carry-Forward</td><td class="right">{{ number_format($sheet->tax_deduction + $sheet->prev_deduct, 2) }}</td></tr>
            <tr><th>Gross + Additions</th><th class="right">{{ number_format($sheet->gross_salary + $sheet->ot_amount + $sheet->attendance_bonus + $sheet->piece_rate_amount, 2) }}</th><th>Total Deduction</th><th class="right">{{ number_format($sheet->total_deduction, 2) }}</th></tr>
        </tbody>
    </table>

    <h3 style="text-align: right; color: #0177bc;">Net Payable: {{ number_format($sheet->net_payable, 2) }}</h3>
    <div style="display:flex; justify-content:space-between; margin-top:42px; font-size:11px;">
        <div style="width:28%; text-align:center; border-top:1px solid #334155; padding-top:4px;">Prepared By</div>
        <div style="width:28%; text-align:center; border-top:1px solid #334155; padding-top:4px;">Accounts / HR</div>
        <div style="width:28%; text-align:center; border-top:1px solid #334155; padding-top:4px;">Employee Signature</div>
    </div>
    <div class="no-print" style="text-align: center; margin-top: 12px;">
        <button onclick="window.print()">Print Payslip</button>
    </div>
</div>
</body>
</html>
