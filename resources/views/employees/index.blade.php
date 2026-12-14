@extends('layouts.app')

@section('title', 'Employees')
@section('page-title', "Employees — {$company->name}")

@section('content')
<div class="card">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-semibold">Employee Directory</span>
        <div class="d-flex gap-2">
            @companyCan('settings.manage')
                <a href="{{ route('employee-form-config.index') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="fa-solid fa-sliders me-1"></i> Form Fields
                </a>
            @endcompanyCan
            @companyCan('employees.create')
                <a href="{{ route('employees.create') }}" class="btn btn-sm btn-primary">
                    <i class="fa-solid fa-user-plus me-1"></i> Add Employee
                </a>
            @endcompanyCan
        </div>
    </div>
    <div class="card-body">
        <table id="employeesTable" class="table table-bordered table-striped table-sm w-100">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Name</th>
                    <th>Department</th>
                    <th>Designation</th>
                    <th>Unit / Branch</th>
                    <th>Join Date</th>
                    <th>Status</th>
                    <th style="width: 170px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($employees as $emp)
                    <tr>
                        <td><code>{{ $emp->employee_code }}</code></td>
                        <td class="fw-semibold">{{ $emp->full_name }}</td>
                        <td>{{ $emp->department?->name ?? '-' }}</td>
                        <td>{{ $emp->designation?->name ?? '-' }}</td>
                        <td>{{ $emp->unit?->name ?? $emp->branch?->name ?? '-' }}</td>
                        <td>{{ $emp->join_date?->format('Y-m-d') }}</td>
                        <td>
                            <span class="badge {{ $emp->status === 'active' ? 'bg-success' : 'bg-secondary' }} text-uppercase">
                                {{ $emp->status }}
                            </span>
                        </td>
                        <td>
                            <a href="{{ route('employees.show', $emp) }}" class="btn btn-sm btn-outline-primary py-0 px-2" title="360 Profile">
                                <i class="fa-solid fa-eye"></i>
                            </a>
                            @companyCan('employees.edit')
                                <a href="{{ route('employees.edit', $emp) }}" class="btn btn-sm btn-outline-dark py-0 px-2" title="Edit">
                                    <i class="fa-solid fa-pen"></i>
                                </a>
                            @endcompanyCan
                            <a href="{{ route('employees.id-card', $emp) }}" target="_blank" class="btn btn-sm btn-outline-info py-0 px-2" title="ID Card">
                                <i class="fa-solid fa-id-card"></i>
                            </a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () { $('#employeesTable').DataTable({ pageLength: 15 }); });
</script>
@endpush
