@extends('layouts.app')

@section('title', 'Visual Org Chart')
@section('page-title', "Visual Org Chart — {$company->name}")

@section('content')
<div class="card">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-semibold"><i class="fa-solid fa-sitemap me-1 text-primary"></i> Organization Hierarchy Tree</span>
        <a href="{{ route('org.index') }}" class="btn btn-sm btn-outline-dark">Back to Org Setup</a>
    </div>
    <div class="card-body">
        <div class="p-3 bg-light border rounded mb-3 text-center">
            <span class="badge bg-primary fs-6 px-3 py-2">{{ $company->name }} ({{ strtoupper($company->industry_type) }})</span>
        </div>

        <div class="row g-3 mb-3">
            @if($units->isNotEmpty())
                <div class="col-md-6">
                    <div class="border rounded p-3 h-100">
                        <h6 class="fw-bold text-primary"><i class="fa-solid fa-industry me-1"></i> Units</h6>
                        <ul class="mb-0">@foreach($units as $u)<li>{{ $u->name }} <small class="text-muted">({{ $u->code ?? 'N/A' }})</small></li>@endforeach</ul>
                    </div>
                </div>
            @endif
            @if($branches->isNotEmpty())
                <div class="col-md-6">
                    <div class="border rounded p-3 h-100">
                        <h6 class="fw-bold text-primary"><i class="fa-solid fa-code-branch me-1"></i> Branches</h6>
                        <ul class="mb-0">@foreach($branches as $b)<li>{{ $b->name }} <small class="text-muted">(TA: {{ $b->ta_rate_per_km }}/km)</small></li>@endforeach</ul>
                    </div>
                </div>
            @endif
        </div>

        <div class="row g-3">
            @foreach($departments as $dept)
                <div class="col-md-4">
                    <div class="border rounded p-3 h-100 bg-white shadow-sm">
                        <h6 class="fw-bold text-dark border-bottom pb-2">
                            <i class="fa-solid fa-building me-1 text-primary"></i> {{ $dept->name }}
                        </h6>
                        @forelse($dept->sections as $section)
                            <div class="ms-2 mb-2">
                                <span class="badge bg-info-subtle text-dark border">{{ $section->name }}</span>
                                @if($section->lines->isNotEmpty())
                                    <div class="ms-3 mt-1">
                                        @foreach($section->lines as $line)
                                            <span class="badge bg-secondary-subtle text-dark border small">{{ $line->name }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @empty
                            <span class="text-muted small">No sections</span>
                        @endforelse
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
