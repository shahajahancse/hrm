@extends('layouts.app')

@section('title', 'Leave & Earn Leave')
@section('page-title', "Leave Management — {$company->name}")

@section('content')
<div class="row g-3 mb-3">
    <div class="col-md-5">
        <div class="card h-100"><div class="card-header bg-white fw-semibold">Leave Application / Manual Leave Entry</div>
            <div class="card-body">
                <form action="{{ route('leave.apply') }}" method="POST">@csrf
                    <div class="mb-2"><label class="form-label small">Employee *</label>
                        <select name="employee_id" class="form-select form-select-sm select2-employee" required>
                            @foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->employee_code }} - {{ $e->full_name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="mb-2"><label class="form-label small">Leave Type *</label>
                        <select name="leave_type_id" class="form-select form-select-sm" required>
                            @foreach($leaveTypes as $lt)<option value="{{ $lt->id }}">{{ $lt->name }} ({{ $lt->annual_days }}d)</option>@endforeach
                        </select>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6"><label class="form-label small">From *</label><input type="date" name="from_date" class="form-control form-control-sm" required></div>
                        <div class="col-6"><label class="form-label small">To *</label><input type="date" name="to_date" class="form-control form-control-sm" required></div>
                    </div>
                    <div class="mb-2"><label class="form-label small">Reason</label><input type="text" name="reason" class="form-control form-control-sm"></div>
                    @companyCan('leave.manual')
                        <div class="form-check mb-2">
                            <input type="checkbox" name="is_manual_entry" value="1" class="form-check-input" id="manualLeave">
                            <label class="form-check-label small fw-semibold text-primary" for="manualLeave">Manual Leave Entry (Auto-Approve)</label>
                        </div>
                    @endcompanyCan
                    <button class="btn btn-primary btn-sm w-100">Submit Leave</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card h-100"><div class="card-header bg-white fw-semibold">Add Leave Type</div>
            <div class="card-body">
                <form action="{{ route('leave.types.store') }}" method="POST">@csrf
                    <div class="mb-2"><label class="form-label small">Name *</label><input type="text" name="name" class="form-control form-control-sm" placeholder="e.g. Casual Leave" required></div>
                    <div class="row g-2 mb-2">
                        <div class="col-6"><label class="form-label small">Code *</label><input type="text" name="code" class="form-control form-control-sm" placeholder="CL" required></div>
                        <div class="col-6"><label class="form-label small">Days/Year *</label><input type="number" name="annual_days" class="form-control form-control-sm" value="10" required></div>
                    </div>
                    <div class="form-check mb-2"><input type="checkbox" name="is_paid" value="1" class="form-check-input" id="paidLv" checked><label class="form-check-label small" for="paidLv">Paid Leave</label></div>
                    <button class="btn btn-outline-primary btn-sm w-100">Add Type</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card h-100"><div class="card-header bg-white fw-semibold">Earn Leave &amp; Maternity</div>
            <div class="card-body d-flex flex-column justify-content-between">
                <form action="{{ route('leave.earn.calculate') }}" method="POST" class="mb-2">@csrf
                    <label class="form-label small">Calculate Earn Leave (Year)</label>
                    <div class="input-group input-group-sm">
                        <input type="number" name="year" value="{{ now()->year }}" class="form-control">
                        <button class="btn btn-primary">Run</button>
                    </div>
                </form>
                @companyCan('maternity.manage')
                    <a href="{{ route('maternity.index') }}" class="btn btn-sm btn-outline-danger w-100">
                        <i class="fa-solid fa-person-pregnant me-1"></i> Maternity Entry
                    </a>
                @endcompanyCan
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white fw-semibold">Leave Applications</div>
    <div class="card-body">
        <table id="leaveTable" class="table table-bordered table-sm w-100">
            <thead><tr><th>Employee</th><th>Type</th><th>Dates</th><th>Days</th><th>Entry</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
                @foreach($applications as $app)
                    <tr>
                        <td>{{ $app->employee?->full_name }}</td>
                        <td>{{ $app->leaveType?->name }}</td>
                        <td>{{ $app->from_date->format('Y-m-d') }} &rarr; {{ $app->to_date->format('Y-m-d') }}</td>
                        <td>{{ $app->total_days }}</td>
                        <td><span class="badge bg-light text-dark border">{{ $app->is_manual_entry ? 'Manual' : 'Self' }}</span></td>
                        <td><span class="badge bg-{{ $app->status === 'approved' ? 'success' : ($app->status === 'rejected' ? 'danger' : 'warning text-dark') }} text-uppercase">{{ $app->status }}</span></td>
                        <td>
                            @if($app->status === 'pending')
                                @companyCan('leave.approve')
                                    <form action="{{ route('leave.approve', $app) }}" method="POST" class="d-inline">@csrf<button class="btn btn-sm btn-success py-0 px-2">Approve</button></form>
                                    <form action="{{ route('leave.reject', $app) }}" method="POST" class="d-inline">@csrf<button class="btn btn-sm btn-danger py-0 px-2">Reject</button></form>
                                @endcompanyCan
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>document.addEventListener('DOMContentLoaded', function () { $('#leaveTable').DataTable({ pageLength: 15 }); });</script>
@endpush
