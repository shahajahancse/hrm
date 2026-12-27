@extends('layouts.app')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@section('content')
{{-- Top 4 Clean KPI Cards (Smart HRM / Garments style) --}}
<div class="row g-3 mb-4">
    <div class="col-md-3 col-sm-6">
        <a href="{{ route('org.index', ['tab' => 'departments']) }}" class="text-decoration-none">
            <div class="card stat-kpi-card text-center py-3">
                <div class="card-body py-2">
                    <div class="text-primary fw-semibold mb-1">Total Department</div>
                    <h3 class="fw-bold mb-0 text-dark">{{ $stats['departments'] }}</h3>
                </div>
            </div>
        </a>
    </div>
    <div class="col-md-3 col-sm-6">
        <a href="{{ route('org.index', ['tab' => 'sections']) }}" class="text-decoration-none">
            <div class="card stat-kpi-card text-center py-3">
                <div class="card-body py-2">
                    <div class="text-primary fw-semibold mb-1">Total Section</div>
                    <h3 class="fw-bold mb-0 text-dark">{{ $stats['sections'] }}</h3>
                </div>
            </div>
        </a>
    </div>
    <div class="col-md-3 col-sm-6">
        <a href="{{ route('org.index', ['tab' => 'designations']) }}" class="text-decoration-none">
            <div class="card stat-kpi-card text-center py-3">
                <div class="card-body py-2">
                    <div class="text-primary fw-semibold mb-1">Total Designation</div>
                    <h3 class="fw-bold mb-0 text-dark">{{ $stats['designations'] }}</h3>
                </div>
            </div>
        </a>
    </div>
    <div class="col-md-3 col-sm-6">
        <a href="{{ route('org.index', ['tab' => 'lines']) }}" class="text-decoration-none">
            <div class="card stat-kpi-card text-center py-3">
                <div class="card-body py-2">
                    <div class="text-primary fw-semibold mb-1">Total Line</div>
                    <h3 class="fw-bold mb-0 text-dark">{{ $stats['lines'] }}</h3>
                </div>
            </div>
        </a>
    </div>
</div>

{{-- Quick Actions Bar --}}
<div class="card mb-3">
    <div class="card-body py-2 d-flex flex-wrap align-items-center gap-2">
        <span class="small fw-semibold text-muted me-1"><i class="fa-solid fa-bolt text-warning me-1"></i> Quick Actions:</span>
        <a href="{{ route('employees.create') }}" class="btn btn-sm btn-primary"><i class="fa-solid fa-user-plus me-1"></i> Add Employee</a>
        <a href="{{ route('employees.index') }}" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-users me-1"></i> Employee Directory</a>
        <a href="{{ route('shifts.index') }}" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-clock me-1"></i> Shifts &amp; Schedule</a>
        <a href="{{ route('attendance.index') }}" class="btn btn-sm btn-outline-success"><i class="fa-solid fa-fingerprint me-1"></i> Daily Attendance</a>
        <a href="{{ route('attendance.job-card') }}" class="btn btn-sm btn-outline-dark"><i class="fa-solid fa-address-card me-1"></i> Job Card</a>
        <a href="{{ route('reports.index') }}" class="btn btn-sm btn-outline-info"><i class="fa-solid fa-file-lines me-1"></i> All Reports</a>
    </div>
</div>

{{-- Manpower, Today Attendance & Active Company Summary --}}
<div class="row g-3 mb-4">
    <div class="col-lg-4 col-md-6">
        <div class="card h-100">
            <div class="card-body">
                <div class="mb-3">
                    <span class="smart-pill-badge">Manpower</span>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom">
                    <span class="fw-semibold">Total Employee</span>
                    <span class="fw-bold">{{ $stats['employees_total'] }}</span>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom text-muted">
                    <span>Total Male</span>
                    <span>{{ $stats['employees_male'] }}</span>
                </div>
                <div class="d-flex justify-content-between py-1 text-muted">
                    <span>Total Female</span>
                    <span>{{ $stats['employees_female'] }}</span>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4 col-md-6">
        <div class="card h-100">
            <div class="card-body">
                <div class="mb-3">
                    <span class="smart-pill-badge">Attendance (Today)</span>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom">
                    <span class="fw-semibold">Present</span>
                    <span class="fw-bold text-success">{{ $stats['present_today'] }}</span>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom text-muted">
                    <span>Absent</span>
                    <span class="text-danger fw-semibold">{{ $stats['absent_today'] }}</span>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom text-muted">
                    <span>Leave</span>
                    <span>{{ $stats['leave_today'] }}</span>
                </div>
                <div class="d-flex justify-content-between py-1 text-muted">
                    <span>Late</span>
                    <span class="text-warning fw-semibold">{{ $stats['late_today'] }}</span>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4 col-md-12">
        <div class="card h-100">
            <div class="card-body">
                <div class="mb-3">
                    <span class="smart-pill-badge">System &amp; Company</span>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom">
                    <span class="fw-semibold">Active Company</span>
                    <span class="fw-bold text-primary text-end">{{ $activeCompany?->name ?? 'Not Selected' }}</span>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom text-muted">
                    <span>Industry Profile</span>
                    <span class="badge bg-primary-subtle text-primary text-uppercase">{{ $activeCompany?->industry_type ?? 'N/A' }}</span>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom text-muted">
                    <span>Total Companies / Units</span>
                    <span>{{ $stats['companies'] }}</span>
                </div>
                <div class="d-flex justify-content-between py-1 text-muted">
                    <span>Active Users / Roles</span>
                    <span>{{ $stats['users'] }} / {{ $stats['roles'] }} roles</span>
                </div>
            </div>
        </div>
    </div>
</div>

@if($activeCompany)
<div class="card">
    <div class="card-header bg-white fw-semibold">
        <i class="fa-solid fa-sliders me-1 text-primary"></i>
        Active Industry Feature Flags ({{ strtoupper($activeCompany->industry_type) }})
    </div>
    <div class="card-body">
        <div class="row g-2">
            @foreach(\App\Models\Company::defaultFeaturesForIndustry($activeCompany->industry_type) as $feature => $defaultVal)
                @php $enabled = $activeCompany->hasFeature($feature); @endphp
                <div class="col-md-3 col-sm-6">
                    <div class="p-2 border rounded d-flex align-items-center justify-content-between">
                        <span class="small">{{ str_replace('_', ' ', ucfirst($feature)) }}</span>
                        <span class="badge {{ $enabled ? 'bg-success' : 'bg-secondary' }}">
                            {{ $enabled ? 'ON' : 'OFF' }}
                        </span>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endif
@endsection
