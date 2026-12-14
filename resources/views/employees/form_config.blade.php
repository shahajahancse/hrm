@extends('layouts.app')

@section('title', 'Dynamic Employee Form Configurator')
@section('page-title', "Employee Form Fields — {$company->name}")

@section('content')
<div class="card">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <div>
            <span class="fw-semibold">Permission-Based Employee Entry Form Fields</span>
            <span class="badge bg-primary text-uppercase ms-2">{{ $company->industry_type }}</span>
        </div>
        <a href="{{ route('employees.index') }}" class="btn btn-sm btn-outline-dark">Go to Employees</a>
    </div>
    <div class="card-body">
        <p class="text-muted small">
            Core fields (Employee Code, First Name, Department, Designation, Join Date, Status) are always enabled.
            Toggle visibility and required rules for domain-specific fields below.
        </p>

        <form action="{{ route('employee-form-config.update') }}" method="POST">
            @csrf
            @method('PUT')
            <div class="row g-3">
                @foreach($configs as $tab => $fields)
                    <div class="col-md-6">
                        <div class="border rounded p-3 bg-light h-100">
                            <h6 class="fw-bold text-uppercase small text-primary border-bottom pb-2 mb-2">
                                Tab: {{ $tab }}
                            </h6>
                            <table class="table table-sm table-borderless mb-0">
                                <thead>
                                    <tr class="small text-muted">
                                        <th>Field</th>
                                        <th class="text-center">Visible</th>
                                        <th class="text-center">Required</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($fields as $cfg)
                                        <tr>
                                            <td class="small">
                                                {{ $cfg->label }}
                                                @if($cfg->permission_name)
                                                    <span class="badge bg-warning-subtle text-dark border ms-1" style="font-size: 0.65rem;">{{ $cfg->permission_name }}</span>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                <input type="checkbox" class="form-check-input" name="visible[]" value="{{ $cfg->id }}" @checked($cfg->is_visible)>
                                            </td>
                                            <td class="text-center">
                                                <input type="checkbox" class="form-check-input" name="required[]" value="{{ $cfg->id }}" @checked($cfg->is_required)>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="fa-solid fa-save me-1"></i> Save Field Configuration
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
