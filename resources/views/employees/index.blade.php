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
                <button type="button" class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#bulkImportModal">
                    <i class="fa-solid fa-file-import me-1"></i> Bulk Import
                </button>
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

{{-- Bulk Employee Import Modal --}}
@companyCan('employees.create')
<div class="modal fade" id="bulkImportModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('employees.import') }}" method="POST" enctype="multipart/form-data" class="modal-content">
            @csrf
            <div class="modal-header py-2">
                <h6 class="modal-title fw-semibold"><i class="fa-solid fa-file-import text-success me-1"></i> Bulk Employee Import (CSV / Excel)</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info py-2 small mb-3">
                    <strong>Note:</strong> Put text names for <code>unit_or_branch</code>, <code>department_name</code>, <code>section_name</code>, <code>line_name</code>, <code>designation_name</code>, <code>salary_grade_name</code>. Missing items are auto-created and all imported employees start as <strong>Active</strong>.
                    <div class="mt-1">
                        <a href="{{ route('employees.import.template') }}" class="fw-semibold text-decoration-underline">
                            <i class="fa-solid fa-download me-1"></i> Download Sample Format (.csv)
                        </a>
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small">CSV File *</label>
                    <input type="file" name="file" accept=".csv,.txt" class="form-control form-control-sm" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Default Employment Type (if blank in file)</label>
                    <select name="default_employment_type" class="form-select form-select-sm" required>
                        <option value="permanent">Permanent</option>
                        <option value="probation">Probation</option>
                        <option value="contractual">Contractual</option>
                        <option value="daily">Daily</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-success"><i class="fa-solid fa-upload me-1"></i> Upload &amp; Import</button>
            </div>
        </form>
    </div>
</div>
@endcompanyCan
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
