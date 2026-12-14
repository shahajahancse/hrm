@extends('layouts.app')

@section('title', 'Roles & Permissions')
@section('page-title', "Roles & Permissions — {$company->name}")

@section('content')
<div class="row g-3">
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header bg-white fw-semibold">Create Scoped Role</div>
            <div class="card-body">
                <p class="small text-muted">
                    Showing only permissions licensed to <strong>{{ $company->name }}</strong>.
                </p>
                <form action="{{ route('roles.store') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label small">Role Name *</label>
                        <input type="text" name="name" class="form-control form-control-sm" placeholder="e.g. HR Manager" required>
                    </div>

                    <div class="mb-3" style="max-height: 360px; overflow-y: auto;">
                        @forelse($groupedPermissions as $module => $perms)
                            <div class="mb-2 border rounded p-2 bg-light">
                                <div class="fw-bold small text-uppercase text-primary mb-1">{{ $module }}</div>
                                @foreach($perms as $perm)
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $perm->id }}" id="role_perm_{{ $perm->id }}">
                                        <label class="form-check-label small" for="role_perm_{{ $perm->id }}">{{ $perm->name }}</label>
                                    </div>
                                @endforeach
                            </div>
                        @empty
                            <div class="alert alert-warning small">No permissions licensed to this company yet.</div>
                        @endforelse
                    </div>

                    <button type="submit" class="btn btn-primary btn-sm w-100">
                        <i class="fa-solid fa-plus me-1"></i> Create Role
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card">
            <div class="card-header bg-white fw-semibold">Company Roles</div>
            <div class="card-body">
                <table id="rolesTable" class="table table-bordered table-striped table-sm w-100">
                    <thead>
                        <tr>
                            <th>Role Name</th>
                            <th>Assigned Permissions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($roles as $role)
                            <tr>
                                <td class="fw-semibold">{{ $role->name }}</td>
                                <td>
                                    @forelse($role->permissions as $p)
                                        <span class="badge bg-secondary-subtle text-dark border mb-1">{{ $p->name }}</span>
                                    @empty
                                        <span class="text-muted small">No permissions</span>
                                    @endforelse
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
        $('#rolesTable').DataTable({ pageLength: 10 });
    });
</script>
@endpush
