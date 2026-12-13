@extends('layouts.app')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small">Active Company</div>
                    <h5 class="fw-bold mb-0">{{ $activeCompany?->name ?? 'Not Selected' }}</h5>
                    <span class="badge bg-info-subtle text-info text-uppercase mt-1">
                        {{ $activeCompany?->industry_type ?? 'N/A' }}
                    </span>
                </div>
                <i class="fa-solid fa-building fa-2x text-primary opacity-50"></i>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small">Total Companies / Units</div>
                    <h3 class="fw-bold mb-0">{{ $stats['companies'] }}</h3>
                </div>
                <i class="fa-solid fa-city fa-2x text-success opacity-50"></i>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small">Active Users / Roles</div>
                    <h3 class="fw-bold mb-0">{{ $stats['users'] }} <small class="fs-6 text-muted">/ {{ $stats['roles'] }} roles</small></h3>
                </div>
                <i class="fa-solid fa-user-shield fa-2x text-warning opacity-50"></i>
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
