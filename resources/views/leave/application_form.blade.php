@extends('layouts.app')

@section('title', 'Leave Application Form')
@section('page-title', "Leave Application Form — {$company->name}")

@push('styles')
<style>
@media print {
    @page { size: A4 portrait; margin: 8mm; }
    html, body, .hrm-wrapper, .hrm-main, .hrm-content {
        height: auto !important;
        overflow: visible !important;
        display: block !important;
        margin: 0 !important;
        padding: 0 !important;
        background: #fff !important;
    }
    #hrmSidebar, .hrm-topbar, .no-print { display: none !important; }
    .leave-form-sheet { border: none !important; box-shadow: none !important; max-width: 100% !important; }
    .leave-form-sheet .card-body { padding: 4px 8px !important; font-size: 11.5px !important; line-height: 1.35 !important; }
    .leave-form-sheet table th, .leave-form-sheet table td { padding: 2px 6px !important; font-size: 11px !important; }
}
</style>
@endpush

@section('content')
<div class="mb-2 d-flex justify-content-between align-items-center no-print">
    <a href="{{ route('leave.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="fa-solid fa-arrow-left me-1"></i> Back to Leave Management
    </a>
    <button type="button" onclick="window.print()" class="btn btn-sm btn-primary">
        <i class="fa-solid fa-print me-1"></i> Print / Download PDF
    </button>
</div>

<div class="card leave-form-sheet mx-auto" style="max-width: 820px;">
    <div class="card-body p-4" style="font-size: 13px;">
        <!-- OFFICE COPY -->
        <div class="d-flex justify-content-between small text-muted mb-1">
            <span>Effective Date: {{ now()->format('d.m.Y') }}</span>
            <span>Version # 00</span>
            <span>Doc Code: {{ $company->code }}/HR/LV/{{ $employee->employee_code }}</span>
        </div>

        <div class="text-center border-bottom border-dark pb-2 mb-2">
            <h5 class="fw-bold mb-0">{{ $company->name }}</h5>
            <div class="small text-muted">{{ $company->address ?? strtoupper($company->industry_type) . ' DIVISION' }}</div>
            <div class="mt-1 d-inline-block border border-success rounded px-3 py-1 fw-bold">
                ছুটির আবেদন ফরম (LEAVE APPLICATION FORM — OFFICE COPY)
            </div>
        </div>

        <div class="d-flex justify-content-between mb-2">
            <span><strong>তারিখ (Date):</strong> {{ now()->format('d/m/Y') }}</span>
            <span><strong>কার্ড নং (Card No):</strong> <code>{{ $employee->employee_code }}</code></span>
        </div>

        <p class="mb-2">
            জনাব/জনাবা,<br>
            বিনীত নিবেদন এই যে, আমি <strong>{{ $employee->full_name }}</strong>
            আগামী/গত <strong>{{ \Carbon\Carbon::parse($fromDate)->format('d/m/Y') }}</strong> তারিখ হতে
            <strong>{{ \Carbon\Carbon::parse($toDate)->format('d/m/Y') }}</strong> তারিখ পর্যন্ত মোট
            <strong>{{ $days }} দিন</strong>-এর
            <strong>{{ $leaveType?->name ?? 'ছুটির' }}</strong> ছুটির জন্য আবেদন করছি।
        </p>

        <div class="row g-1 mb-2">
            <div class="col-6"><strong>আবেদনকারীর নাম:</strong> {{ $employee->full_name }}</div>
            <div class="col-6"><strong>পদবী (Designation):</strong> {{ $employee->designation?->name ?? '-' }}</div>
            <div class="col-4"><strong>বিভাগ (Dept):</strong> {{ $employee->department?->name ?? '-' }}</div>
            <div class="col-4"><strong>সেকশন / লাইন:</strong> {{ $employee->section?->name ?? '-' }} / {{ $employee->line?->name ?? '-' }}</div>
            <div class="col-4"><strong>যোগদানের তারিখ:</strong> {{ $employee->join_date?->format('d/m/Y') ?? '-' }}</div>
            <div class="col-6"><strong>ছুটির কারণ:</strong> {{ $reason !== '' ? $reason : '___________________________' }}</div>
            <div class="col-6"><strong>ছুটিতে অবস্থানরত ঠিকানা ও ফোন:</strong> {{ $employee->present_address ?: ($employee->phone ?? '-') }}</div>
        </div>

        <div class="text-center fw-bold my-2">
            <span class="border border-success rounded px-3 py-1">অফিস কর্তৃক পূরণীয় (For Office Use Only)</span>
        </div>

        <table class="table table-bordered table-sm mb-2 no-datatable text-center">
            <thead class="table-light">
                <tr>
                    <th>ছুটির ধরন (Leave Type)</th>
                    <th>মোট প্রাপ্য (Entitled)</th>
                    <th>ভোগকৃত (Enjoyed)</th>
                    <th>অবশিষ্ট (Balance)</th>
                    <th>মন্তব্য (Remarks)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($balances as $b)
                    <tr>
                        <td class="text-start">{{ $b['name'] }} (<code>{{ $b['code'] }}</code>)</td>
                        <td>{{ $b['allocated'] }}</td>
                        <td>{{ $b['used'] }}</td>
                        <td class="fw-bold text-primary">{{ $b['remaining'] }}</td>
                        <td></td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="d-flex justify-content-end mt-3 mb-2">
            <div class="text-center" style="min-width: 170px;">
                <div class="border-top border-dark pt-1 small">আবেদনকারীর স্বাক্ষর (Applicant)</div>
            </div>
        </div>

        <p class="mb-3">
            আবেদনকারীকে <strong>{{ \Carbon\Carbon::parse($fromDate)->format('d/m/Y') }}</strong> তারিখ হতে
            <strong>{{ \Carbon\Carbon::parse($toDate)->format('d/m/Y') }}</strong> পর্যন্ত মোট
            <strong>{{ $days }} দিন</strong>-এর <strong>{{ $leaveType?->name ?? '...........' }}</strong> ছুটি মঞ্জুর করা যেতে পারে।
        </p>

        <div class="row text-center small mt-4 pt-2 mb-3">
            <div class="col-3"><div class="border-top border-dark pt-1">সুপারিশকারী<br>(Recommended)</div></div>
            <div class="col-3"><div class="border-top border-dark pt-1">সেকশন/বিভাগীয় প্রধান<br>(Dept Head)</div></div>
            <div class="col-3"><div class="border-top border-dark pt-1">মানব সম্পদ বিভাগ<br>(HR Dept)</div></div>
            <div class="col-3"><div class="border-top border-dark pt-1">মহাব্যবস্থাপক/অনুমোদনকারী<br>(GM / Approver)</div></div>
        </div>

        <!-- TEAR-OFF DIVIDER -->
        <hr style="border-top: 2px dashed #333; margin: 14px 0;">

        <!-- WORKER / APPLICANT COPY -->
        <div class="text-center fw-bold mb-2">
            <span class="border border-success rounded px-3 py-1">আবেদনকারীর অংশ (Worker / Applicant Copy)</span>
        </div>

        <p class="mb-3">
            <strong>আবেদনকারীর নাম:</strong> {{ $employee->full_name }},
            <strong>পদবী:</strong> {{ $employee->designation?->name ?? '-' }},
            <strong>কার্ড নং:</strong> <code>{{ $employee->employee_code }}</code>,
            <strong>সেকশন/লাইন:</strong> {{ $employee->section?->name ?? '-' }} / {{ $employee->line?->name ?? '-' }},
            <strong>বিভাগ:</strong> {{ $employee->department?->name ?? '-' }} —
            আপনাকে <strong>{{ \Carbon\Carbon::parse($fromDate)->format('d/m/Y') }}</strong> ইং হতে
            <strong>{{ \Carbon\Carbon::parse($toDate)->format('d/m/Y') }}</strong> পর্যন্ত মোট
            <strong>{{ $days }} দিন</strong> {{ $leaveType?->name ?? '...........' }} ছুটি মঞ্জুর করা হলো।
            উল্লেখ্য যে, কর্তৃপক্ষ জরুরি অবস্থার প্রেক্ষিতে মঞ্জুরীকৃত ছুটি স্থগিত কিংবা বাতিল করতে পারবেন।
        </p>

        <div class="d-flex justify-content-end mt-4 pt-2">
            <div class="text-center small" style="min-width: 220px;">
                <div class="border-top border-dark pt-1">
                    <strong>গ্রহণকারী কর্মকর্তার স্বাক্ষর</strong><br>
                    (মানব সম্পদ বিভাগ)<br>
                    {{ $company->name }}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
