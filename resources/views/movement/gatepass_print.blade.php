<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Gate Pass — {{ $gatePass->pass_number }}</title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; font-size: 12px; color: #111; margin: 20px; }
        .slip { max-width: 560px; margin: 0 auto; border: 1.5px solid #222; padding: 16px 20px; }
        .hdr { text-align: center; border-bottom: 1.5px solid #222; padding-bottom: 8px; margin-bottom: 12px; }
        .hdr h3 { margin: 0; font-size: 16px; }
        .hdr p { margin: 2px 0; font-size: 11px; color: #444; }
        .title { display: inline-block; border: 1px solid #222; padding: 2px 12px; font-weight: 700; margin-top: 6px; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        th, td { border: 1px solid #777; padding: 5px 8px; text-align: left; }
        th { background: #f3f4f6; width: 28%; }
        .sigs { display: flex; justify-content: space-between; margin-top: 40px; }
        .sig { width: 28%; text-align: center; border-top: 1px solid #222; padding-top: 4px; font-size: 11px; }
        @media print { body { margin: 0; } .slip { border: 1px solid #222; } }
    </style>
</head>
<body>
@php $emp = $gatePass->employee; @endphp
<div class="slip">
    <div class="hdr">
        <h3>{{ $company->name }}</h3>
        <p>{{ $company->address ?? 'Garments Division' }}</p>
        <div class="title">GATE PASS (গেট পাস) — {{ $gatePass->pass_number }}</div>
    </div>

    <table>
        <tr><th>Pass Number</th><td><strong>{{ $gatePass->pass_number }}</strong></td></tr>
        <tr><th>Date &amp; Out Time</th><td>{{ $gatePass->pass_date->format('d M Y') }} | {{ $gatePass->out_time }}</td></tr>
        <tr><th>Pass Type</th><td>{{ ucfirst($gatePass->pass_type) }}</td></tr>
        <tr><th>Employee ID</th><td>{{ $emp?->employee_code }}</td></tr>
        <tr><th>Employee Name</th><td>{{ $emp?->full_name }}</td></tr>
        <tr><th>Department / Desig.</th><td>{{ $emp?->department?->name ?? '-' }} / {{ $emp?->designation?->name ?? '-' }}</td></tr>
        <tr><th>Section / Line</th><td>{{ $emp?->section?->name ?? '-' }} / {{ $emp?->line?->name ?? '-' }}</td></tr>
        <tr><th>Reason</th><td>{{ $gatePass->reason ?: '-' }}</td></tr>
    </table>

    <div class="sigs">
        <div class="sig">Employee</div>
        <div class="sig">HR / Admin</div>
        <div class="sig">Security Gate</div>
    </div>
</div>
</body>
</html>
