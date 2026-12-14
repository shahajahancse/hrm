@php
    $permissionService = app(\App\Services\CompanyPermissionService::class);
    $navCompany = $permissionService->activeCompany();
    $navCompanies = auth()->user()?->hasRole('Super Admin')
        ? \App\Models\Company::where('is_active', true)->orderBy('name')->get()
        : collect([$navCompany])->filter();
    $activeTheme = \App\Models\ThemeSetting::resolveFor($navCompany?->id);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ $activeTheme->app_title }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            --hrm-primary: {{ $activeTheme->primary_color }};
            --hrm-sidebar-bg: {{ $activeTheme->sidebar_bg }};
            --hrm-sidebar-text: {{ $activeTheme->sidebar_text }};
            --hrm-topbar-bg: {{ $activeTheme->topbar_bg }};
        }
    </style>
    @stack('styles')
</head>
<body>
<div class="hrm-wrapper">
    <!-- Smart HRM-style Left Menu Sidebar -->
    <aside id="hrmSidebar" class="hrm-sidebar {{ $activeTheme->layout_mode === 'compact' ? 'collapsed' : '' }}">
        <a href="{{ route('dashboard') }}" class="brand-link">
            <i class="fa-solid fa-building-user text-info"></i>
            <span>{{ $activeTheme->app_title }}</span>
        </a>

        <div class="sidebar-search">
            <input id="sidebarMenuSearch" type="text" class="form-control form-control-sm" placeholder="Search menu...">
        </div>

        <nav class="nav flex-column pb-4">
            <div class="nav-section-title">Main</div>
            <a class="nav-link menu-searchable {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                <span class="nav-label"><i class="fa-solid fa-gauge-high menu-icon"></i> Dashboard</span>
            </a>

            @role('Super Admin')
            <a class="nav-link menu-searchable {{ request()->routeIs('companies.*') ? 'active' : '' }}" href="{{ route('companies.index') }}">
                <span class="nav-label"><i class="fa-solid fa-city menu-icon"></i> Companies &amp; Licensing</span>
            </a>
            @endrole

            @php
                $canAccessMenu = collect(['roles.manage', 'users.manage', 'settings.manage'])
                    ->contains(fn ($p) => $permissionService->userCan(auth()->user(), $p, $navCompany));
            @endphp
            @if($canAccessMenu)
            <!-- Access & Security Treeview -->
            <div class="nav-section-title">Access &amp; Settings</div>
            <a class="nav-link" data-bs-toggle="collapse" href="#menuAccess" role="button" aria-expanded="{{ request()->routeIs('roles.*', 'users.*', 'theme.*', 'audit.*') ? 'true' : 'false' }}">
                <span class="nav-label"><i class="fa-solid fa-user-shield menu-icon"></i> Access &amp; Theme</span>
                <i class="fa-solid fa-chevron-right nav-chevron"></i>
            </a>
            <div class="collapse treeview-menu {{ request()->routeIs('roles.*', 'users.*', 'theme.*', 'audit.*') ? 'show' : '' }}" id="menuAccess">
                @companyCan('roles.manage')
                <a class="nav-link menu-searchable {{ request()->routeIs('roles.*') ? 'active' : '' }}" href="{{ route('roles.index') }}">
                    <span class="nav-label"><i class="fa-regular fa-circle fa-2xs"></i> Roles &amp; Permissions</span>
                </a>
                @endcompanyCan
                @companyCan('users.manage')
                <a class="nav-link menu-searchable {{ request()->routeIs('users.*') ? 'active' : '' }}" href="{{ route('users.index') }}">
                    <span class="nav-label"><i class="fa-regular fa-circle fa-2xs"></i> Users</span>
                </a>
                @endcompanyCan
                @companyCan('settings.manage')
                <a class="nav-link menu-searchable {{ request()->routeIs('theme.*') ? 'active' : '' }}" href="{{ route('theme.edit') }}">
                    <span class="nav-label"><i class="fa-regular fa-circle fa-2xs"></i> Theme &amp; Branding</span>
                </a>
                <a class="nav-link menu-searchable {{ request()->routeIs('audit.*') ? 'active' : '' }}" href="{{ route('audit.index') }}">
                    <span class="nav-label"><i class="fa-regular fa-circle fa-2xs"></i> Audit &amp; Login Logs</span>
                </a>
                @endcompanyCan
            </div>
            @endif

            <!-- HR Modules -->
            <div class="nav-section-title">Organization &amp; HR</div>
            @companyCan('org.view')
            <a class="nav-link menu-searchable {{ request()->routeIs('org.*') ? 'active' : '' }}" href="{{ route('org.index') }}">
                <span class="nav-label"><i class="fa-solid fa-sitemap menu-icon"></i> Organization &amp; Chart</span>
            </a>
            @endcompanyCan
            @companyCan('employees.view')
            <a class="nav-link menu-searchable {{ request()->routeIs('employees.*', 'employee-form-config.*') ? 'active' : '' }}" href="{{ route('employees.index') }}">
                <span class="nav-label"><i class="fa-solid fa-users menu-icon"></i> Employees 360</span>
            </a>
            @endcompanyCan
            @if(config('hrm_modules.modules.attendance.enabled', true))
            @companyCan('attendance.view')
            <a class="nav-link" data-bs-toggle="collapse" href="#menuAttendance" role="button" aria-expanded="{{ request()->routeIs('shifts.*', 'attendance.*') ? 'true' : 'false' }}">
                <span class="nav-label"><i class="fa-solid fa-fingerprint menu-icon"></i> Time &amp; Attendance</span>
                <i class="fa-solid fa-chevron-right nav-chevron"></i>
            </a>
            <div class="collapse treeview-menu {{ request()->routeIs('shifts.*', 'attendance.*') ? 'show' : '' }}" id="menuAttendance">
                <a class="nav-link menu-searchable {{ request()->routeIs('shifts.*') ? 'active' : '' }}" href="{{ route('shifts.index') }}">
                    <span class="nav-label"><i class="fa-regular fa-circle fa-2xs"></i> Shifts, Holidays &amp; Devices</span>
                </a>
                <a class="nav-link menu-searchable {{ request()->routeIs('attendance.index') ? 'active' : '' }}" href="{{ route('attendance.index') }}">
                    <span class="nav-label"><i class="fa-regular fa-circle fa-2xs"></i> Daily &amp; Manual Entry</span>
                </a>
                <a class="nav-link menu-searchable {{ request()->routeIs('attendance.job-card') ? 'active' : '' }}" href="{{ route('attendance.job-card') }}">
                    <span class="nav-label"><i class="fa-regular fa-circle fa-2xs"></i> Job Card (Mode-Wise)</span>
                </a>
            </div>
            @endcompanyCan
            @endif

            @if(config('hrm_modules.modules.leave_maternity.enabled', true))
            @companyCan('leave.view')
            <a class="nav-link menu-searchable {{ request()->routeIs('leave.*', 'maternity.*') ? 'active' : '' }}" href="{{ route('leave.index') }}">
                <span class="nav-label"><i class="fa-solid fa-calendar-check menu-icon"></i> Leave &amp; Maternity</span>
            </a>
            @endcompanyCan
            @endif

            @if(config('hrm_modules.modules.movement_gatepass.enabled', true))
            @companyCan('movement.manage')
            <a class="nav-link menu-searchable {{ request()->routeIs('movement.*') ? 'active' : '' }}" href="{{ route('movement.index') }}">
                <span class="nav-label"><i class="fa-solid fa-route menu-icon"></i> Movement &amp; Gate Pass</span>
            </a>
            @endcompanyCan
            @endif

            @if(config('hrm_modules.modules.payroll.enabled', true))
            @companyCan('payroll.view')
            <a class="nav-link" data-bs-toggle="collapse" href="#menuPayroll" role="button" aria-expanded="{{ request()->routeIs('payroll.*', 'loans.*', 'pf.*') ? 'true' : 'false' }}">
                <span class="nav-label"><i class="fa-solid fa-money-check-dollar menu-icon"></i> Payroll, PF &amp; Loans</span>
                <i class="fa-solid fa-chevron-right nav-chevron"></i>
            </a>
            <div class="collapse treeview-menu {{ request()->routeIs('payroll.*', 'loans.*', 'pf.*') ? 'show' : '' }}" id="menuPayroll">
                <a class="nav-link menu-searchable {{ request()->routeIs('payroll.index') ? 'active' : '' }}" href="{{ route('payroll.index') }}">
                    <span class="nav-label"><i class="fa-regular fa-circle fa-2xs"></i> Salary Sheet &amp; Payslip</span>
                </a>
                @companyCan('payroll.process')
                <a class="nav-link menu-searchable {{ request()->routeIs('payroll.settings') ? 'active' : '' }}" href="{{ route('payroll.settings') }}">
                    <span class="nav-label"><i class="fa-regular fa-circle fa-2xs"></i> Allowance, Bonus &amp; PF Rules</span>
                </a>
                @if($navCompany?->hasFeature('piece_rate_production'))
                <a class="nav-link menu-searchable {{ request()->routeIs('payroll.production') ? 'active' : '' }}" href="{{ route('payroll.production') }}">
                    <span class="nav-label"><i class="fa-regular fa-circle fa-2xs"></i> Piece-Rate Production</span>
                </a>
                @endif
                @endcompanyCan
                <a class="nav-link menu-searchable {{ request()->routeIs('payroll.festival-bonus') ? 'active' : '' }}" href="{{ route('payroll.festival-bonus') }}">
                    <span class="nav-label"><i class="fa-regular fa-circle fa-2xs"></i> Festival Bonus</span>
                </a>
                @companyCan('loans.view')
                <a class="nav-link menu-searchable {{ request()->routeIs('loans.*') ? 'active' : '' }}" href="{{ route('loans.index') }}">
                    <span class="nav-label"><i class="fa-regular fa-circle fa-2xs"></i> Loans &amp; Advance</span>
                </a>
                @endcompanyCan
                @companyCan('pf.view')
                <a class="nav-link menu-searchable {{ request()->routeIs('pf.*') ? 'active' : '' }}" href="{{ route('pf.index') }}">
                    <span class="nav-label"><i class="fa-regular fa-circle fa-2xs"></i> PF &amp; Gratuity Ledger</span>
                </a>
                @endcompanyCan
            </div>
            @endcompanyCan
            @endif
            @if(config('hrm_modules.modules.welfare_discipline.enabled', true))
            @companyCan('welfare.view')
            <a class="nav-link menu-searchable {{ request()->routeIs('welfare.*') ? 'active' : '' }}" href="{{ route('welfare.index') }}">
                <span class="nav-label"><i class="fa-solid fa-hand-holding-heart menu-icon"></i> Welfare &amp; Discipline</span>
            </a>
            @endcompanyCan
            @endif

            @if(config('hrm_modules.modules.lunch_meeting.enabled', true))
            @companyCan('lunch.manage')
            <a class="nav-link menu-searchable {{ request()->routeIs('ops.lunch') ? 'active' : '' }}" href="{{ route('ops.lunch') }}">
                <span class="nav-label"><i class="fa-solid fa-utensils menu-icon"></i> Lunch &amp; Meeting Rooms</span>
            </a>
            @endcompanyCan
            @endif

            @if(config('hrm_modules.modules.store_assets.enabled', true))
            @companyCan('store.view')
            <a class="nav-link menu-searchable {{ request()->routeIs('ops.store') ? 'active' : '' }}" href="{{ route('ops.store') }}">
                <span class="nav-label"><i class="fa-solid fa-boxes-stacked menu-icon"></i> Store, Assets &amp; Req.</span>
            </a>
            @endcompanyCan
            @endif

            @if(config('hrm_modules.modules.talent_kpi_ats.enabled', true))
            @companyCan('kpi.manage')
            <a class="nav-link menu-searchable {{ request()->routeIs('talent.*') ? 'active' : '' }}" href="{{ route('talent.index') }}">
                <span class="nav-label"><i class="fa-solid fa-chart-line menu-icon"></i> KPI &amp; Recruitment</span>
            </a>
            @endcompanyCan
            @endif

            @if(config('hrm_modules.modules.comms_calendar.enabled', true))
            <a class="nav-link menu-searchable {{ request()->routeIs('comms.*') ? 'active' : '' }}" href="{{ route('comms.index') }}">
                <span class="nav-label"><i class="fa-solid fa-bullhorn menu-icon"></i> Notices, Calendar &amp; Tickets</span>
            </a>
            @endif

            @companyCan('reports.view')
            <a class="nav-link menu-searchable {{ request()->routeIs('reports.*') ? 'active' : '' }}" href="{{ route('reports.index') }}">
                <span class="nav-label"><i class="fa-solid fa-file-export menu-icon"></i> Reports &amp; Exports</span>
            </a>
            @endcompanyCan
        </nav>
    </aside>

    <!-- Main Area -->
    <div class="hrm-main">
        <header class="hrm-topbar d-flex align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <button id="sidebarToggle" class="btn btn-sm btn-outline-secondary" type="button" title="Toggle Sidebar">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <h5 class="mb-0 fw-semibold">@yield('page-title', 'Dashboard')</h5>
                @if($navCompany)
                    <span class="badge bg-primary text-uppercase">{{ $navCompany->industry_type }}</span>
                @endif
            </div>

            <div class="d-flex align-items-center gap-3">
                @if(auth()->user()->hasRole('Super Admin') && $navCompanies->count() > 0)
                    <form action="{{ route('company.switch') }}" method="POST" class="d-flex align-items-center gap-2">
                        @csrf
                        <select name="company_id" class="form-select form-select-sm" onchange="this.form.submit()" style="min-width: 210px;">
                            @foreach($navCompanies as $comp)
                                <option value="{{ $comp->id }}" @selected($navCompany?->id === $comp->id)>
                                    {{ $comp->name }} ({{ strtoupper($comp->industry_type) }})
                                </option>
                            @endforeach
                        </select>
                    </form>
                @elseif($navCompany)
                    <span class="small text-muted fw-semibold d-none d-md-inline">{{ $navCompany->name }}</span>
                @endif

                <div class="dropdown">
                    <button class="btn btn-sm btn-outline-dark dropdown-toggle" type="button" data-bs-toggle="dropdown">
                        <i class="fa-solid fa-user-circle me-1"></i> {{ auth()->user()->name }}
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li class="dropdown-header small text-muted">{{ auth()->user()->email }}</li>
                        <li>
                            <a class="dropdown-item" href="{{ route('profile.edit') }}">
                                <i class="fa-solid fa-id-badge me-1"></i> My Profile &amp; Password
                            </a>
                        </li>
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
