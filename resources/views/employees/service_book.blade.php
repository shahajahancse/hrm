<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Service Book — {{ $employee->employee_code }}</title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f8fafc; color: #0f172a; margin: 0; padding: 24px; font-size: 13px; }
        .sheet { max-width: 900px; margin: 0 auto; background: #fff; padding: 28px 32px; border: 1px solid #cbd5e1; border-radius: 6px; box-shadow: 0 2px 10px rgba(0,0,0,0.06); }
        .header { text-align: center; border-bottom: 2px solid #0177bc; padding-bottom: 10px; margin-bottom: 18px; }
        .header h2 { margin: 0; color: #0177bc; font-size: 18px; }
        .header p { margin: 3px 0 0; font-size: 12px; color: #475569; }
        .section-title { background: #eff6ff; color: #0177bc; font-weight: 700; padding: 5px 10px; border-left: 4px solid #0177bc; margin: 16px 0 8px; font-size: 13px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; vertical-align: top; }
        th { background: #f1f5f9; font-weight: 600; }
        .badge { display: inline-block; padding: 2px 7px; border-radius: 4px; font-size: 11px; font-weight: 600; background: #e2e8f0; text-transform: uppercase; }
        .no-print { text-align: right; max-width: 900px; margin: 0 auto 12px; }
        .btn { padding: 6px 14px; border: none; border-radius: 4px; cursor: pointer; font-size: 13px; text-decoration: none; }
        .btn-primary { background: #0177bc; color: #fff; }
        .btn-secondary { background: #e2e8f0; color: #1e293b; }
        @media print {
            body { background: #fff; padding: 0; }
            .sheet { border: none; box-shadow: none; padding: 0; max-width: 100%; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
<div class="no-print">
    <a href="{{ route('employees.show', $employee) }}" class="btn btn-secondary">Back</a>
    <button onclick="window.print()" class="btn btn-primary">Print / Save PDF</button>
</div>

<div class="sheet">
    <div class="header">
        <h2>{{ $company->name }}</h2>
        <p>{{ $company->address ?? strtoupper($company->industry_type) . ' DIVISION' }}</p>
        <p style="font-weight:700; color:#0f172a; margin-top:6px;">EMPLOYEE SERVICE BOOK &amp; CAREER JOURNAL</p>
    </div>

    <div class="section-title">1. Personal &amp; Employment Summary</div>
    <table>
        <tr>
            <th style="width:18%">Employee Code</th><td style="width:32%"><strong>{{ $employee->employee_code }}</strong></td>
            <th style="width:18%">Full Name</th><td style="width:32%"><strong>{{ $employee->full_name }}</strong></td>
        </tr>
        <tr>
            <th>Department</th><td>{{ $employee->department?->name ?? '-' }}</td>
            <th>Designation</th><td>{{ $employee->designation?->name ?? '-' }}</td>
        </tr>
        <tr>
            <th>Unit / Branch</th><td>{{ $employee->unit?->name ?? $employee->branch?->name ?? '-' }}</td>
            <th>Section / Line</th><td>{{ $employee->section?->name ?? '-' }} / {{ $employee->line?->name ?? '-' }}</td>
        </tr>
        <tr>
            <th>Join Date</th><td>{{ $employee->join_date?->format('d M Y') ?? '-' }}</td>
            <th>Confirmation</th><td>{{ $employee->confirmation_date?->format('d M Y') ?? '-' }} ({{ strtoupper($employee->employment_type) }})</td>
        </tr>
        <tr>
            <th>Phone / Email</th><td>{{ $employee->phone ?? '-' }} / {{ $employee->email ?? '-' }}</td>
            <th>NID / Birth Cert.</th><td>{{ $employee->nid_no ?? '-' }}</td>
        </tr>
        <tr>
            <th>Present Address</th><td colspan="3">{{ $employee->present_address ?? '-' }}</td>
        </tr>
        <tr>
            <th>Permanent Address</th><td colspan="3">{{ $employee->permanent_address ?? '-' }}</td>
        </tr>
        <tr>
            <th>Current Gross / Basic</th><td>{{ number_format((float)$employee->gross_salary, 2) }} / {{ number_format((float)$employee->basic_salary, 2) }}</td>
            <th>Payment Method</th><td>{{ strtoupper($employee->payment_type ?? 'cash') }} {{ $employee->bank_account_no ? "({$employee->bank_name}: {$employee->bank_account_no})" : '' }}</td>
        </tr>
    </table>

    <div class="section-title">2. Career Journal (Confirmation, Increment, Promotion &amp; Transfer Register)</div>
    <table>
        <thead>
            <tr>
                <th style="width:40px;">SL</th>
                <th style="width:95px;">Date</th>
                <th style="width:110px;">Event</th>
                <th>Details (From &rarr; To)</th>
                <th>Remarks / Reason</th>
            </tr>
        </thead>
        <tbody>
            @forelse($employee->lifecycles as $idx => $ev)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>{{ $ev->effective_date?->format('d M Y') }}</td>
                    <td><span class="badge">{{ $ev->event_type }}</span></td>
                    <td>
                        @if($ev->event_type === 'increment')
                            Gross: {{ number_format((float)$ev->previous_gross, 0) }} + {{ number_format((float)$ev->increment_amount, 0) }} &rarr; <strong>{{ number_format((float)$ev->new_gross, 0) }}</strong>
                        @elseif($ev->event_type === 'promotion')
                            {{ $ev->fromDesignation?->name ?? '-' }} ({{ $ev->fromDepartment?->name ?? '-' }}{{ $ev->fromLine ? ' / '.$ev->fromLine->name : '' }})
                            &rarr;
                            <strong>{{ $ev->toDesignation?->name ?? '-' }} ({{ $ev->toDepartment?->name ?? '-' }}{{ $ev->toLine ? ' / '.$ev->toLine->name : '' }})</strong>
                        @elseif($ev->event_type === 'transfer')
                            @if($ev->transfer_type === 'unit')
                                Unit: {{ $ev->fromUnit?->name ?? '-' }} &rarr; <strong>{{ $ev->toUnit?->name ?? '-' }}</strong>
                            @elseif($ev->transfer_type === 'branch')
                                Branch: {{ $ev->fromBranch?->name ?? '-' }} &rarr; <strong>{{ $ev->toBranch?->name ?? '-' }}</strong>
                            @else
                                {{ $ev->fromDepartment?->name ?? '-' }}{{ $ev->fromLine ? ' / '.$ev->fromLine->name : '' }} &rarr; <strong>{{ $ev->toDepartment?->name ?? '-' }}{{ $ev->toLine ? ' / '.$ev->toLine->name : '' }}</strong>
                            @endif
                        @else
                            Confirmed as <strong>Permanent</strong>
                        @endif
                    </td>
                    <td>{{ $ev->reason ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="5" style="text-align:center; color:#64748b;">No career progression events recorded yet.</td></tr>
            @endforelse
        </tbody>
    </table>

    @if($employee->exits->isNotEmpty())
        <div class="section-title">3. Separation / Exit Records</div>
        <table>
            <thead><tr><th>Exit Date</th><th>Type</th><th>Reason</th><th>Settlement</th></tr></thead>
            <tbody>
                @foreach($employee->exits as $ex)
                    <tr>
                        <td>{{ $ex->exit_date?->format('d M Y') }}</td>
                        <td>{{ strtoupper($ex->exit_type) }}</td>
                        <td>{{ $ex->reason ?? '-' }}</td>
                        <td>{{ $ex->is_settled ? 'Settled' : 'Pending' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="section-title">4. Nominees &amp; Qualifications</div>
    <table>
        <thead><tr><th>Category</th><th>Details</th></tr></thead>
        <tbody>
            @foreach($employee->nominees as $nom)
                <tr><td>Nominee ({{ $nom->share_percentage }}%)</td><td>{{ $nom->name }} ({{ $nom->relation }}) {{ $nom->phone ? "| Ph: {$nom->phone}" : '' }} {{ $nom->nid_no ? "| NID: {$nom->nid_no}" : '' }}</td></tr>
            @endforeach
            @foreach($employee->educations as $edu)
                <tr><td>Education</td><td>{{ $edu->degree }} — {{ $edu->institution }} {{ $edu->passing_year ? "({$edu->passing_year})" : '' }}</td></tr>
            @endforeach
            @foreach($employee->trainings as $tr)
                <tr><td>Training</td><td>{{ $tr->title }} {{ $tr->provider ? "— {$tr->provider}" : '' }}</td></tr>
            @endforeach
        </tbody>
    </table>

    <div style="display:flex; justify-content:space-between; margin-top:40px; padding-top:10px;">
        <div style="border-top:1px solid #334155; width:180px; text-align:center; padding-top:4px; font-size:11px;">Employee Signature</div>
        <div style="border-top:1px solid #334155; width:180px; text-align:center; padding-top:4px; font-size:11px;">HR Officer</div>
        <div style="border-top:1px solid #334155; width:180px; text-align:center; padding-top:4px; font-size:11px;">Authorized Signatory</div>
    </div>
</div>
</body>
</html>
