@extends('layouts.app')

@section('title', 'Single / Direct User Permissions')
@section('page-title', "Direct Permissions — {$user->name}")

@section('content')
<div class="card">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <div>
            <span class="fw-semibold">Extra Single Permissions for {{ $user->name }}</span>
            <span class="badge bg-secondary ms-2">{{ $user->roles->pluck('name')->join(', ') ?: 'No Role' }}</span>
        </div>
        <a href="{{ route('users.index') }}" class="btn btn-sm btn-outline-dark">Back to Users</a>
    </div>
    <div class="card-body">
        <p class="text-muted small">
            Permissions marked <span class="badge bg-success-subtle text-success border">From Role</span> are already inherited from the user's role.
            Check any additional <strong>Single / Direct Permissions</strong> below (capped to <strong>{{ $company->name }}</strong>'s license).
        </p>

        <form action="{{ route('users.permissions.sync', $user) }}" method="POST">
            @csrf
            <div class="row g-3">
                @forelse($groupedPermissions as $module => $perms)
                    <div class="col-md-4">
                        <div class="border rounded p-3 h-100 bg-light">
                            <h6 class="fw-bold text-uppercase small text-primary border-bottom pb-2 mb-2">
                                <i class="fa-solid fa-layer-group me-1"></i> {{ $module }}
                            </h6>
                            @foreach($perms as $perm)
                                @php
                                    $fromRole = in_array($perm->id, $rolePermissionIds);
                                    $isDirect = in_array($perm->id, $directPermissionIds);
                                @endphp
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox"
                                           name="permissions[]" value="{{ $perm->id }}"
                                           id="u_perm_{{ $perm->id }}"
                                           @checked($isDirect)>
                                    <label class="form-check-label small" for="u_perm_{{ $perm->id }}">
                                        {{ $perm->name }}
                                        @if($fromRole)
                                            <span class="badge bg-success-subtle text-success border ms-1" style="font-size: 0.65rem;">From Role</span>
                                        @endif
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <div class="col-12">
                        <div class="alert alert-warning small">No permissions licensed to this company yet.</div>
                    </div>
                @endforelse
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="fa-solid fa-save me-1"></i> Save Direct Permissions
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
