@extends('layouts.app')

@section('title', 'Replace Duty')
@section('page-title', "Replace Duty — {$company->name}")

@section('content')
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header bg-white fw-semibold">
                <i class="fa-solid fa-repeat text-primary me-1"></i> Assign Replace Duty
            </div>
            <div class="card-body">
                <form action="{{ route('attendance.replace-duty.store') }}" method="POST">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label small">Duty Date *</label>
                        <input type="date" name="duty_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Original Employee (Absent / Off / Swap) *</label>
                        <select name="original_employee_id" class="form-select form-select-sm select2-employee" required>
                            <option value="">-- Search employee --</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Replacement Employee (Covering Duty) *</label>
                        <select name="replacement_employee_id" class="form-select form-select-sm select2-employee" required>
                            <option value="">-- Search employee --</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Shift (Optional — defaults to Original's Shift)</label>
                        <select name="shift_id" class="form-select form-select-sm">
                            <option value="">-- Same as Original Employee --</option>
                            @foreach($shifts as $s)
                                <option value="{{ $s->id }}">{{ $s->name }} ({{ substr($s->start_time,0,5) }} - {{ substr($s->end_time,0,5) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">Reason / Remarks</label>
                        <input type="text" name="reason" class="form-control form-control-sm" placeholder="e.g. Off-day duty cover / Leave replacement">
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm w-100">Save Replace Duty</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header bg-white fw-semibold">Duty Replacement List</div>
            <div class="card-body table-responsive">
                <table class="table table-bordered table-sm align-middle">
                    <thead>
                        <tr>
                            <th>SL</th>
                            <th>Date</th>
                            <th>Original Employee</th>
                            <th>Replacement Employee</th>
                            <th>Shift</th>
                            <th>Reason</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($replacements as $idx => $rep)
                            <tr>
                                <td>{{ $idx + 1 }}</td>
                                <td class="small">{{ $rep->duty_date->format('Y-m-d') }}</td>
                                <td class="small">
                                    <code>{{ $rep->originalEmployee?->employee_code }}</code>
                                    {{ $rep->originalEmployee?->full_name }}
                                </td>
                                <td class="small fw-semibold">
                                    <code>{{ $rep->replacementEmployee?->employee_code }}</code>
                                    {{ $rep->replacementEmployee?->full_name }}
                                </td>
                                <td class="small">{{ $rep->shift?->name ?? '-' }}</td>
                                <td class="small">{{ $rep->reason ?? '-' }}</td>
                                <td>
                                    <form action="{{ route('attendance.replace-duty.destroy', $rep) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this duty replacement?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger py-0 px-2"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
