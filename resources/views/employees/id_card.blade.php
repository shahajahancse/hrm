<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>ID Card — {{ $employee->employee_code }}</title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f1f5f9; display: flex; justify-content: center; padding: 30px; }
        .id-card { width: 320px; background: #fff; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 16px rgba(0,0,0,0.12); border: 1px solid #cbd5e1; }
        .id-header { background: #0177bc; color: #fff; padding: 14px; text-align: center; }
        .id-header h3 { margin: 0; font-size: 14px; }
        .id-header small { font-size: 11px; opacity: 0.9; }
        .id-body { padding: 18px; text-align: center; }
        .avatar { width: 90px; height: 90px; border-radius: 50%; object-fit: cover; border: 3px solid #0177bc; margin-bottom: 10px; background: #e2e8f0; display: inline-flex; align-items: center; justify-content: center; font-size: 28px; color: #64748b; }
        .emp-name { font-size: 16px; font-weight: 700; color: #0f172a; margin: 0; }
        .emp-desig { font-size: 12px; color: #0177bc; font-weight: 600; margin: 2px 0 12px; }
        .meta-table { width: 100%; font-size: 12px; text-align: left; border-top: 1px solid #e2e8f0; padding-top: 10px; }
        .meta-table td { padding: 3px 0; }
        .id-footer { background: #1a2226; color: #fff; text-align: center; padding: 8px; font-size: 11px; }
        @media print { body { background: #fff; padding: 0; } .no-print { display: none; } }
    </style>
</head>
<body>
<div>
    <div class="id-card">
        <div class="id-header">
            <h3>{{ $company->name }}</h3>
            <small>EMPLOYEE IDENTITY CARD</small>
        </div>
        <div class="id-body">
            @if($employee->photo)
                <img src="{{ asset('storage/'.$employee->photo) }}" class="avatar" alt="Photo">
            @else
                <div class="avatar">{{ strtoupper(substr($employee->first_name, 0, 1)) }}</div>
            @endif
            <p class="emp-name">{{ $employee->full_name }}</p>
            <p class="emp-desig">{{ $employee->designation?->name ?? 'Employee' }}</p>

            <table class="meta-table">
                <tr><td><strong>ID Code:</strong></td><td>{{ $employee->employee_code }}</td></tr>
                <tr><td><strong>Department:</strong></td><td>{{ $employee->department?->name ?? '-' }}</td></tr>
                @php
                    $locLabel = $company->industry_type === \App\Models\Company::INDUSTRY_GARMENTS
                        ? 'Unit'
                        : ($company->industry_type === \App\Models\Company::INDUSTRY_BANK ? 'Branch' : ($employee->unit ? 'Unit' : 'Branch'));
                @endphp
                <tr><td><strong>{{ $locLabel }}:</strong></td><td>{{ $employee->unit?->name ?? $employee->branch?->name ?? '-' }}</td></tr>
                @if($employee->blood_group)
                    <tr><td><strong>Blood Group:</strong></td><td>{{ $employee->blood_group }}</td></tr>
                @endif
                <tr><td><strong>Join Date:</strong></td><td>{{ $employee->join_date?->format('d M Y') }}</td></tr>
            </table>
        </div>
        <div class="id-footer">
            If found, please return to HR Department
        </div>
    </div>
    <div class="no-print" style="text-align:center; margin-top: 14px;">
        <button onclick="window.print()" style="padding: 6px 16px; cursor: pointer;">Print ID Card</button>
    </div>
</div>
</body>
</html>
