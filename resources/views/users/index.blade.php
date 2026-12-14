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
                            <th>Code</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role &amp; Direct</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($users as $u)
                            <tr>
                                <td><code>{{ $u->employee_code ?? '-' }}</code></td>
                                <td>{{ $u->name }}</td>
                                <td>{{ $u->email }}</td>
                                <td>
                                    @foreach($u->roles as $r)
                                        <span class="badge bg-primary">{{ $r->name }}</span>
                                    @endforeach
                                    @if($u->permissions->count() > 0)
                                        <span class="badge bg-info text-dark">+{{ $u->permissions->count() }} direct</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge {{ $u->is_active ? 'bg-success' : 'bg-danger' }}">
                                        {{ $u->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td>
                                    <a href="{{ route('users.permissions', $u) }}" class="btn btn-sm btn-outline-primary py-0 px-2" title="Single / Direct Permissions">
                                        <i class="fa-solid fa-user-lock"></i> Direct Perms
                                    </a>
                                    @if($u->id !== auth()->id())
                                        <form action="{{ route('users.toggle', $u) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm btn-outline-secondary py-0 px-2">
                                                {{ $u->is_active ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>
                                    @endif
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

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        $('#usersTable').DataTable({ pageLength: 10 });
    });
</script>
@endpush
