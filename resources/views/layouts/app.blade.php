@php
    $currentCompanyId = session('active_company_id') ?? auth()->user()?->company_id;
    $navCompany = $currentCompanyId
        ? \App\Models\Company::find($currentCompanyId)
        : \App\Models\Company::where('is_active', true)->first();
    $navCompanies = \App\Models\Company::where('is_active', true)->orderBy('name')->get();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ config('app.name', 'Unified HRM') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body>
<div class="hrm-wrapper">
    <!-- Sidebar -->
    <aside id="hrmSidebar" class="hrm-sidebar">
        <a href="{{ route('dashboard') }}" class="brand-link">
            <i class="fa-solid fa-building-user text-primary"></i>
            <span>Unified HRM</span>
        </a>

        <nav class="nav flex-column pb-4">
            <div class="nav-section-title">Core</div>
            <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                <i class="fa-solid fa-gauge-high"></i> Dashboard
            </a>
            <a class="nav-link {{ request()->routeIs('companies.*') ? 'active' : '' }}" href="{{ route('companies.index') }}">
                <i class="fa-solid fa-city"></i> Companies & Profiles
            </a>

            <div class="nav-section-title">Organization & HR (Phase 1)</div>
            <a class="nav-link disabled opacity-50" href="#">
                <i class="fa-solid fa-sitemap"></i> Org Hierarchy
            </a>
            <a class="nav-link disabled opacity-50" href="#">
                <i class="fa-solid fa-users"></i> Employees
            </a>

            <div class="nav-section-title">Time & Leave (Phase 2)</div>
            <a class="nav-link disabled opacity-50" href="#">
                <i class="fa-solid fa-fingerprint"></i> Attendance & Shifts
            </a>
            <a class="nav-link disabled opacity-50" href="#">
                <i class="fa-solid fa-calendar-check"></i> Leave & Movement
            </a>

            <div class="nav-section-title">Payroll & Finance (Phase 3)</div>
            <a class="nav-link disabled opacity-50" href="#">
                <i class="fa-solid fa-money-check-dollar"></i> Payroll Engine
            </a>
            @if($navCompany?->hasFeature('compliance_dual_payroll'))
                <a class="nav-link disabled opacity-50" href="#">
                    <i class="fa-solid fa-shield-halved"></i> Compliance Sheet
                </a>
            @endif
            @if($navCompany?->hasFeature('provident_fund'))
                <a class="nav-link disabled opacity-50" href="#">
                    <i class="fa-solid fa-piggy-bank"></i> PF & Loans
                </a>
            @endif
        </nav>
    </aside>

    <!-- Main Area -->
    <div class="hrm-main">
        <!-- Topbar -->
        <header class="hrm-topbar d-flex align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <button id="sidebarToggle" class="btn btn-sm btn-outline-secondary" type="button" title="Toggle Sidebar">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <h5 class="mb-0 fw-semibold">@yield('page-title', 'Dashboard')</h5>
                @if($navCompany)
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle text-uppercase">
                        {{ $navCompany->industry_type }}
                    </span>
                @endif
            </div>

            <div class="d-flex align-items-center gap-3">
                @if($navCompanies->count() > 0)
                    <form action="{{ route('company.switch') }}" method="POST" class="d-flex align-items-center gap-2">
                        @csrf
                        <select name="company_id" class="form-select form-select-sm" onchange="this.form.submit()" style="min-width: 200px;">
                            @foreach($navCompanies as $comp)
                                <option value="{{ $comp->id }}" @selected($navCompany?->id === $comp->id)>
                                    {{ $comp->name }} ({{ strtoupper($comp->industry_type) }})
                                </option>
                            @endforeach
                        </select>
                    </form>
                @endif

                <div class="dropdown">
                    <button class="btn btn-sm btn-outline-dark dropdown-toggle" type="button" data-bs-toggle="dropdown">
                        <i class="fa-solid fa-user-circle me-1"></i> {{ auth()->user()->name }}
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li class="dropdown-header small text-muted">{{ auth()->user()->email }}</li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger">
                                    <i class="fa-solid fa-right-from-bracket me-1"></i> Logout
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <!-- Content -->
        <main class="hrm-content">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fa-solid fa-circle-check me-1"></i> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <ul class="mb-0 ps-3">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>
@stack('scripts')
</body>
</html>
