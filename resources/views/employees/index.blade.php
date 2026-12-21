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
                <a href="{{ route('employees.import.template') }}" class="btn btn-sm btn-outline-success">
                    <i class="fa-solid fa-file-excel me-1"></i> Download Import Format
                </a>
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
                    <th style="width: 50px;">SL</th>
                    <th>Code</th>
                    <th>Name</th>
                    <th>Department</th>
                    <th>Designation</th>
                    <th>Unit / Branch</th>
                    <th>Join Date</th>
                    <th>Status</th>
                    <th style="width: 140px;">Actions</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        $('#employeesTable').DataTable({
            processing: true,
            serverSide: true,
            searchDelay: 350,
            pageLength: 25,
            lengthMenu: [15, 25, 50, 100, 250],
            order: [[1, 'asc']],
            ajax: "{{ route('employees.index') }}",
            columns: [
                { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
                { data: 'employee_code', name: 'employee_code' },
                { data: 'full_name', name: 'full_name' },
                { data: 'department_name', name: 'department.name', orderable: false },
                { data: 'designation_name', name: 'designation.name', orderable: false },
                { data: 'unit_branch', name: 'unit_branch', orderable: false, searchable: false },
                { data: 'join_date', name: 'join_date' },
                { data: 'status', name: 'status' },
                { data: 'actions', name: 'actions', orderable: false, searchable: false }
            ]
        });
    });
</script>
@endpush
