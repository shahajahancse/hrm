@extends('layouts.app')

@section('title', 'Companies & Licensing')
@section('page-title', 'Companies & Licensing')

@section('content')
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header bg-white fw-semibold">Add New Company / Unit</div>
            <div class="card-body">
                <form action="{{ route('companies.store') }}" method="POST">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label small">Company Name *</label>
                        <input type="text" name="name" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Code *</label>
                        <input type="text" name="code" class="form-control form-control-sm" placeholder="e.g. GAR-01" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Industry Profile *</label>
                        <select name="industry_type" class="form-select form-select-sm select2" required>
                            <option value="corporate">Corporate</option>
                            <option value="garments">Garments / Manufacturing</option>
                            <option value="bank">Bank / Financial</option>
                            <option value="hybrid">Hybrid (All Features)</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Email</label>
                        <input type="email" name="email" class="form-control form-control-sm">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Phone</label>
                        <input type="text" name="phone" class="form-control form-control-sm">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">Address</label>
                        <textarea name="address" class="form-control form-control-sm" rows="2"></textarea>
                    </div>
                    <hr class="my-2">
                    <div class="small fw-semibold text-primary mb-2">
                        <i class="fa-solid fa-user-shield me-1"></i> Company Admin Login (Optional)
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Admin Name</label>
                        <input type="text" name="admin_name" class="form-control form-control-sm" placeholder="e.g. Company Admin">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Admin Login Email</label>
                        <input type="email" name="admin_email" class="form-control form-control-sm" placeholder="admin@company.com">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">Admin Password</label>
                        <input type="password" name="admin_password" class="form-control form-control-sm" placeholder="Min 6 characters">
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm w-100">
                        <i class="fa-solid fa-plus me-1"></i> Create Company
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header bg-white fw-semibold">Registered Companies</div>
            <div class="card-body">
                <table id="companiesTable" class="table table-bordered table-striped table-sm w-100">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Name</th>
                            <th>Industry</th>
                            <th>Licensed</th>
                            <th>Users</th>
                            <th>Status</th>
                            <th style="width: 150px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($companies as $company)
                            <tr>
                                <td><code>{{ $company->code }}</code></td>
                                <td>{{ $company->name }}</td>
                                <td><span class="badge bg-primary text-uppercase">{{ $company->industry_type }}</span></td>
                                <td><span class="badge bg-info text-dark">{{ $company->permissions_count }} perms</span></td>
                                <td>{{ $company->users_count }}</td>
                                <td>
                                    <span class="badge {{ $company->is_active ? 'bg-success' : 'bg-danger' }}">
                                        {{ $company->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td>
                                    <a href="{{ route('companies.permissions', $company) }}" class="btn btn-xs btn-sm btn-outline-primary py-0 px-2" title="License Permissions">
                                        <i class="fa-solid fa-key"></i> License
                                    </a>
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
        $('#companiesTable').DataTable({ pageLength: 10, order: [[1, 'asc']] });
    });
</script>
@endpush
