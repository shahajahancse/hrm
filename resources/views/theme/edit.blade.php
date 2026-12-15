@extends('layouts.app')

@section('title', 'Theme & Branding')
@section('page-title', 'Theme & Branding Settings')

@section('content')
<div class="card" style="max-width: 720px;">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-semibold">Customize Appearance ({{ $company?->name }})</span>
        <button type="button" id="presetSmartHrm" class="btn btn-sm btn-outline-primary">
            <i class="fa-solid fa-wand-magic-sparkles me-1"></i> Smart HRM Default (#0177bc)
        </button>
    </div>
    <div class="card-body">
        <form action="{{ route('theme.update') }}" method="POST">
            @csrf
            @method('PUT')
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label small">Application Title *</label>
                    <input type="text" name="app_title" id="app_title" value="{{ old('app_title', $theme->app_title) }}" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small">Sidebar Layout Mode *</label>
                    <select name="layout_mode" class="form-select form-select-sm">
                        <option value="expanded" @selected($theme->layout_mode === 'expanded')>Expanded</option>
                        <option value="compact" @selected($theme->layout_mode === 'compact')>Compact (Collapsed)</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small">Primary Color *</label>
                    <input type="color" name="primary_color" id="primary_color" value="{{ old('primary_color', $theme->primary_color) }}" class="form-control form-control-color w-100">
                </div>
                <div class="col-md-3">
                    <label class="form-label small">Sidebar Background *</label>
                    <input type="color" name="sidebar_bg" id="sidebar_bg" value="{{ old('sidebar_bg', $theme->sidebar_bg) }}" class="form-control form-control-color w-100">
                </div>
                <div class="col-md-3">
                    <label class="form-label small">Sidebar Text *</label>
                    <input type="color" name="sidebar_text" id="sidebar_text" value="{{ old('sidebar_text', $theme->sidebar_text) }}" class="form-control form-control-color w-100">
                </div>
                <div class="col-md-3">
                    <label class="form-label small">Topbar Background *</label>
                    <input type="color" name="topbar_bg" id="topbar_bg" value="{{ old('topbar_bg', $theme->topbar_bg) }}" class="form-control form-control-color w-100">
                </div>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="fa-solid fa-save me-1"></i> Save Theme
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.getElementById('presetSmartHrm')?.addEventListener('click', function () {
            document.getElementById('primary_color').value = '#0177bc';
            document.getElementById('sidebar_bg').value = '#ffffff';
            document.getElementById('sidebar_text').value = '#334155';
            document.getElementById('topbar_bg').value = '#0177bc';
            document.querySelector('select[name="layout_mode"]').value = 'expanded';

            if (window.Swal) {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'info',
                    title: 'Smart HRM preset applied — click Save Theme to persist.',
                    showConfirmButton: false,
                    timer: 2500
                });
            }
        });
    });
</script>
@endpush
