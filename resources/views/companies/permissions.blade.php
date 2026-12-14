@extends('layouts.app')

@section('title', 'Company Permission Licensing')
@section('page-title', "License Permissions — {$company->name}")

@section('content')
<div class="card">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <div>
            <span class="fw-semibold">Grant Permissions to {{ $company->name }}</span>
            <span class="badge bg-primary text-uppercase ms-2">{{ $company->industry_type }}</span>
        </div>
        <div class="d-flex gap-2">
            <button type="button" id="checkAllPerms" class="btn btn-sm btn-outline-secondary">Select All</button>
            <button type="button" id="uncheckAllPerms" class="btn btn-sm btn-outline-secondary">Clear All</button>
            <a href="{{ route('companies.index') }}" class="btn btn-sm btn-outline-dark">Back</a>
        </div>
    </div>
    <div class="card-body">
        <p class="text-muted small">
            Only permissions checked here will be visible and assignable by this company's Admin. Unchecked features are completely hidden and blocked.
        </p>

        <form action="{{ route('companies.permissions.sync', $company) }}" method="POST">
            @csrf
            <div class="row g-3">
                @foreach($permissions as $module => $perms)
                    <div class="col-md-4">
                        <div class="border rounded p-3 h-100 bg-light">
                            <h6 class="fw-bold text-uppercase small text-primary border-bottom pb-2 mb-2">
                                <i class="fa-solid fa-layer-group me-1"></i> {{ $module }}
                            </h6>
                            @foreach($perms as $perm)
                                <div class="form-check">
                                    <input class="form-check-input perm-checkbox" type="checkbox"
                                           name="permissions[]" value="{{ $perm->id }}"
                                           id="perm_{{ $perm->id }}"
                                           @checked(in_array($perm->id, $grantedIds))>
                                    <label class="form-check-label small" for="perm_{{ $perm->id }}">
                                        {{ $perm->name }}
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-save me-1"></i> Save Company License
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        $('#checkAllPerms').on('click', () => $('.perm-checkbox').prop('checked', true));
        $('#uncheckAllPerms').on('click', () => $('.perm-checkbox').prop('checked', false));
    });
</script>
@endpush
