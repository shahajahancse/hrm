@extends('layouts.app')

@section('title', 'Maternity Entry')
@section('page-title', "Maternity Leave & Installments — {$company->name}")

@section('content')
<div class="row g-3">
    <div class="col-md-4">
        <div class="card"><div class="card-header bg-white fw-semibold">New Maternity Entry</div>
            <div class="card-body">
                <form action="{{ route('maternity.store') }}" method="POST">@csrf
                    <div class="mb-2"><label class="form-label small">Employee *</label>
                        <select name="employee_id" class="form-select form-select-sm select2-employee" required>
                            @foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->employee_code }} - {{ $e->full_name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6"><label class="form-label small">Leave Start *</label><input type="date" name="leave_start_date" class="form-control form-control-sm" required></div>
                        <div class="col-6"><label class="form-label small">Leave End *</label><input type="date" name="leave_end_date" class="form-control form-control-sm" required></div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6"><label class="form-label small">1st Installment</label><input type="number" step="0.01" name="first_installment_amount" class="form-control form-control-sm" value="0"></div>
                        <div class="col-6"><label class="form-label small">1st Date</label><input type="date" name="first_installment_date" class="form-control form-control-sm"></div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6"><label class="form-label small">2nd Installment</label><input type="number" step="0.01" name="second_installment_amount" class="form-control form-control-sm" value="0"></div>
                        <div class="col-6"><label class="form-label small">2nd Date</label><input type="date" name="second_installment_date" class="form-control form-control-sm"></div>
                    </div>
                    <button class="btn btn-primary btn-sm w-100">Save Maternity Entry</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-8">
        <div class="card"><div class="card-header bg-white fw-semibold">Maternity Records</div>
            <div class="card-body">
                <table class="table table-bordered table-sm">
                    <thead><tr><th>Employee</th><th>Leave Period</th><th>1st Installment</th><th>2nd Installment</th><th>Status</th></tr></thead>
                    <tbody>
                        @foreach($records as $rec)
                            <tr>
                                <td>{{ $rec->employee?->full_name }}</td>
                                <td>{{ $rec->leave_start_date->format('Y-m-d') }} &rarr; {{ $rec->leave_end_date->format('Y-m-d') }}</td>
                                <td>{{ number_format($rec->first_installment_amount, 2) }}</td>
                                <td>{{ number_format($rec->second_installment_amount, 2) }}</td>
                                <td><span class="badge bg-info text-dark text-uppercase">{{ $rec->status }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
