@extends('layouts.app')

@section('title', 'Users Management')
@section('page-title', "Users — {$company->name}")

@section('content')
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header bg-white fw-semibold">Add Company User</div>
            <div class="card-body">
                <form action="{{ route('users.store') }}" method="POST">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label small">Full Name *</label>
                        <input type="text" name="name" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Employee Code</label>
                        <input type="text" name="employee_code" class="form-control form-control-sm" placeholder="e.g. EMP-101">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Email *</label>
                        <input type="email" name="email" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Phone</label>
                        <input type="text" name="phone" class="form-control form-control-sm">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Role *</label>
                        <select name="role_id" class="form-select form-select-sm select2" required>
                            @foreach($roles as $role)
                                <option value="{{ $role->id }}">{{ $role->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">Password *</label>
                        <input type="password" name="password" class="form-control form-control-sm" required>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm w-100">
                        <i class="fa-solid fa-user-plus me-1"></i> Create User
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header bg-white fw-semibold">Company Users</div>
            <div class="card-body">
                <table id="usersTable" class="table table-bordered table-striped table-sm w-100">
                    <thead>
                        <tr>
                            <th style="width: 45px;">SL</th>
                            <th>Code</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role &amp; Direct</th>
                            <th>Status</th>
                            <th style="width: 170px;">Action</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        $('#usersTable').DataTable({
            processing: true,
            serverSide: true,
            searchDelay: 350,
            pageLength: 25,
            lengthMenu: [15, 25, 50, 100, 250],
            order: [[2, 'asc']],
            ajax: "{{ route('users.index') }}",
            columns: [
                { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
                { data: 'employee_code', name: 'employee_code' },
                { data: 'name', name: 'name' },
                { data: 'email', name: 'email' },
                { data: 'role_badges', name: 'role_badges', orderable: false, searchable: false },
                { data: 'is_active', name: 'is_active' },
                { data: 'actions', name: 'actions', orderable: false, searchable: false }
            ]
        });
    });
</script>
@endpush
