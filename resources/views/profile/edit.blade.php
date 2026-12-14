@extends('layouts.app')

@section('title', 'My Profile')
@section('page-title', 'My Profile & Password')

@section('content')
<div class="card" style="max-width: 640px;">
    <div class="card-header bg-white fw-semibold">Update Account Details</div>
    <div class="card-body">
        <form action="{{ route('profile.update') }}" method="POST">
            @csrf
            @method('PUT')
            <div class="mb-3">
                <label class="form-label small">Name *</label>
                <input type="text" name="name" value="{{ old('name', $user->name) }}" class="form-control form-control-sm" required>
            </div>
            <div class="mb-3">
                <label class="form-label small">Email</label>
                <input type="email" value="{{ $user->email }}" class="form-control form-control-sm" disabled>
            </div>
            <div class="mb-3">
                <label class="form-label small">Phone</label>
                <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="form-control form-control-sm">
            </div>

            <hr>
            <h6 class="fw-semibold small text-muted">Change Password (Optional)</h6>
            <div class="mb-2">
                <label class="form-label small">Current Password</label>
                <input type="password" name="current_password" class="form-control form-control-sm">
            </div>
            <div class="mb-2">
                <label class="form-label small">New Password</label>
                <input type="password" name="new_password" class="form-control form-control-sm">
            </div>
            <div class="mb-3">
                <label class="form-label small">Confirm New Password</label>
                <input type="password" name="new_password_confirmation" class="form-control form-control-sm">
            </div>

            <button type="submit" class="btn btn-primary btn-sm">
                <i class="fa-solid fa-save me-1"></i> Update Profile
            </button>
        </form>
    </div>
</div>
@endsection
