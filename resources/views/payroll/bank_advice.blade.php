<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Bank Advice — {{ $month }}</title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; margin: 24px; font-size: 12.5px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        th { background: #f1f5f9; }
        .right { text-align: right; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <h2>{{ $company->name }} — Bank Salary Advice ({{ $month }} / {{ strtoupper($sheetType) }})</h2>
    <table>
        <thead><tr><th>SL</th><th>Code</th><th>Employee Name</th><th>Bank Name</th><th>Account Number</th><th class="right">Net Payable</th></tr></thead>
        <tbody>
            @foreach($sheets as $idx => $s)
                @php $bank = $s->employee?->bankAccounts->first(); @endphp
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>{{ $s->employee?->employee_code }}</td>
                    <td>{{ $s->employee?->full_name }}</td>
                    <td>{{ $bank?->bank_name ?? 'Cash / N/A' }}</td>
                    <td>{{ $bank?->account_number ?? '-' }}</td>
                    <td class="right">{{ number_format($s->net_payable, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot><tr><th colspan="5" class="right">Total Disbursable</th><th class="right">{{ number_format($sheets->sum('net_payable'), 2) }}</th></tr></tfoot>
    </table>
    <div class="no-print" style="margin-top: 14px;"><button onclick="window.print()">Print Bank Advice</button></div>
</body>
</html>
