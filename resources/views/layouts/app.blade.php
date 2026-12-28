@php
    $permissionService = app(\App\Services\CompanyPermissionService::class);
    $navCompany = $permissionService->activeCompany();
    $navCompanies = auth()->user()?->hasRole('Super Admin')
        ? \App\Models\Company::where('is_active', true)->orderBy('name')->get()
        : collect([$navCompany])->filter();
    $activeTheme = \App\Models\ThemeSetting::resolveFor($navCompany?->id);
    $canMenu = function (string $perm) use ($permissionService, $navCompany): bool {
        $user = auth()->user();
        if (! $user) {
            return false;
        }
        if ($user->hasRole('Super Admin')) {
            return $navCompany ? $navCompany->hasLicensedPermission($perm) : true;
        }

        return $permissionService->userCan($user, $perm, $navCompany);
    };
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
@php
    $isLightSidebar = in_array(strtolower($activeTheme->sidebar_bg), ['#ffffff', '#fff', '#f8fafc', '#f1f5f9', '#f4f7fa'], true);
    $isLightTopbar = in_array(strtolower($activeTheme->topbar_bg), ['#ffffff', '#fff', '#f8fafc', '#f1f5f9'], true);
@endphp
<div class="hrm-wrapper">
    <!-- Smart HRM-style Grouped Left Menu Sidebar -->
    <aside id="hrmSidebar" class="hrm-sidebar {{ $isLightSidebar ? 'sidebar-light' : 'sidebar-dark' }} {{ $activeTheme->layout_mode === 'compact' ? 'collapsed' : '' }}">
        <a href="{{ route('dashboard') }}" class="brand-link {{ $isLightTopbar ? 'text-dark bg-white border-bottom' : '' }}">
            <i class="fa-solid fa-building-user {{ $isLightTopbar ? 'text-primary' : 'text-white' }}"></i>
            <span>{{ $activeTheme->app_title }}</span>
        </a>

        <div class="sidebar-search">
            <input id="sidebarMenuSearch" type="text" class="form-control form-control-sm" placeholder="Search menu...">
        </div>

        <nav class="nav flex-column pb-4">
            <div class="nav-section-title">Core</div>
            <a class="nav-link menu-searchable {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                <span class="nav-label"><i class="fa-solid fa-gauge-high menu-icon"></i> Dashboard</span>
            </a>

            <div class="nav-section-title">HR Department</div>
            @if(config('hrm_modules.modules.organization.enabled', true) && $canMenu('org.view'))
            <a class="nav-link" data-bs-toggle="collapse" href="#menuOrg" role="button" aria-expanded="{{ request()->routeIs('org.*') ? 'true' : 'false' }}">
                <span class="nav-label"><i class="fa-solid fa-sitemap menu-icon"></i> Organization</span>
                <i class="fa-solid fa-chevron-right nav-chevron"></i>
            </a>
            <div class="collapse treeview-menu {{ request()->routeIs('org.*') ? 'show' : '' }}" id="menuOrg">
                <a class="nav-link menu-searchable {{ request()->routeIs('org.index') ? 'active' : '' }}" href="{{ route('org.index') }}">
                    <span class="nav-label"><i class="fa-regular fa-circle fa-2xs"></i> Org Structure Setup</span>
                </a>
                <a class="nav-link menu-searchable {{ request()->routeIs('org.chart') ? 'active' : '' }}" href="{{ route('org.chart') }}">
                    <span class="nav-label"><i class="fa-regular fa-circle fa-2xs"></i> Visual Org Chart</span>
                </a>
            </div>
            @endif

            @if(config('hrm_modules.modules.employees.enabled', true) && $canMenu('employees.view'))
            <a class="nav-link" data-bs-toggle="collapse" href="#menuEmployees" role="button" aria-expanded="{{ request()->routeIs('employees.*', 'employee-form-config.*') ? 'true' : 'false' }}">
                <span class="nav-label"><i class="fa-solid fa-users menu-icon"></i> Employees</span>
                <i class="fa-solid fa-chevron-right nav-chevron"></i>
            </a>
            <div class="collapse treeview-menu {{ request()->routeIs('employees.*', 'employee-form-config.*') ? 'show' : '' }}" id="menuEmployees">
                <a class="nav-link menu-searchable {{ request()->routeIs('employees.index', 'employees.show', 'employees.edit') ? 'active' : '' }}" href="{{ route('employees.index') }}">
                    <span class="nav-label"><i class="fa-regular fa-circle fa-2xs"></i> Employee Directory</span>
                </a>
                @menuCan('employees.create')
                <a class="nav-link menu-searchable {{ request()->routeIs('employees.create') ? 'active' : '' }}" href="{{ route('employees.create') }}">
                    <span class="nav-label"><i class="fa-regular fa-circle fa-2xs"></i> Add Employee</span>
                </a>
                @endmenuCan
                @menuCan('settings.manage')
                <a class="nav-link menu-searchable {{ request()->routeIs('employee-form-config.*') ? 'active' : '' }}" href="{{ route('employee-form-config.index') }}">
                    <span class="nav-label"><i class="fa-regular fa-circle fa-2xs"></i> Form Field Config</span>
                </a>
                @endmenuCan
            </div>
            @endif

            @if(config('hrm_modules.modules.attendance.enabled', true) && $canMenu('attendance.view'))
            <a class="nav-link" data-bs-toggle="collapse" href="#menuAttendance" role="button" aria-expanded="{{ request()->routeIs('shifts.*', 'attendance.*') ? 'true' : 'false' }}">
                <span class="nav-label"><i class="fa-solid fa-fingerprint menu-icon"></i> Time &amp; Attendance</span>
                <i class="fa-solid fa-chevron-right nav-chevron"></i>
            </a>
            <div class="collapse treeview-menu {{ request()->routeIs('shifts.*', 'attendance.*') ? 'show' : '' }}" id="menuAttendance">
                <a class="nav-link menu-searchable {{ request()->routeIs('shifts.*') ? 'active' : '' }}" href="{{ route('shifts.index') }}">
                    <span class="nav-label"><i class="fa-regular fa-circle fa-2xs"></i> Shifts, Schedule &amp; Roster</span>
                </a>
                <a class="nav-link menu-searchable {{ request()->routeIs('attendance.index') ? 'active' : '' }}" href="{{ route('attendance.index') }}">
                    <span class="nav-label"><i class="fa-regular fa-circle fa-2xs"></i> Daily &amp; Manual Entry</span>
                </a>
                <a class="nav-link menu-searchable {{ request()->routeIs('attendance.replace-duty*') ? 'active' : '' }}" href="{{ route('attendance.replace-duty') }}">
                    <span class="nav-label"><i class="fa-regular fa-circle fa-2xs"></i> Replace Duty</span>
                </a>
            </div>
            @endif

            @if(config('hrm_modules.modules.leave_maternity.enabled', true) && ($canMenu('leave.view') || $canMenu('movement.manage')))
            <a class="nav-link" data-bs-toggle="collapse" href="#menuLeave" role="button" aria-expanded="{{ request()->routeIs('leave.*', 'maternity.*', 'movement.*') ? 'true' : 'false' }}">
                <span class="nav-label"><i class="fa-solid fa-calendar-check menu-icon"></i> Leave &amp; Movement</span>
                <i class="fa-solid fa-chevron-right nav-chevron"></i>
            </a>
            <div class="collapse treeview-menu {{ request()->routeIs('leave.*', 'maternity.*', 'movement.*') ? 'show' : '' }}" id="menuLeave">
                @menuCan('leave.view')
                <a class="nav-link menu-searchable {{ request()->routeIs('leave.*') ? 'active' : '' }}" href="{{ route('leave.index') }}">
                    <span class="nav-label"><i class="fa-regular fa-circle fa-2xs"></i> Leave Application &amp; Types</span>
                </a>
                @endmenuCan
                @menuCan('maternity.manage')
                <a class="nav-link menu-searchable {{ request()->routeIs('maternity.*') ? 'active' : '' }}" href="{{ route('maternity.index') }}">
                    <span class="nav-label"><i class="fa-regular fa-circle fa-2xs"></i> Maternity Entry</span>
                </a>
                @endmenuCan
                @menuCan('movement.manage')
                <a class="nav-link menu-searchable {{ request()->routeIs('movement.*') ? 'active' : '' }}" href="{{ route('movement.index') }}">
                    <span class="nav-label"><i class="fa-regular fa-circle fa-2xs"></i> Movement &amp; Gate Pass</span>
                </a>
                @endmenuCan
            </div>
            @endif

            @if(config('hrm_modules.modules.payroll.enabled', true) && $canMenu('payroll.view'))
            <div class="nav-section-title">Payroll &amp; Finance</div>
            <a class="nav-link" data-bs-toggle="collapse" href="#menuPayroll" role="button" aria-expanded="{{ request()->routeIs('payroll.*', 'loans.*', 'pf.*') ? 'true' : 'false' }}">
                <span class="nav-label"><i class="fa-solid fa-money-check-dollar menu-icon"></i> Payroll, PF &amp; Loans</span>
                <i class="fa-solid fa-chevron-right nav-chevron"></i>
            </a>
            <div class="collapse treeview-menu {{ request()->routeIs('payroll.*', 'loans.*', 'pf.*') ? 'show' : '' }}" id="menuPayroll">
                <a class="nav-link menu-searchable {{ request()->routeIs('payroll.index') ? 'active' : '' }}" href="{{ route('payroll.index') }}">
                    <span class="nav-label"><i class="fa-regular fa-circle fa-2xs"></i> Salary Sheet &amp; Payslip</span>
                </a>
                @menuCan('payroll.process')
                <a class="nav-link menu-searchable {{ request()->routeIs('payroll.settings') ? 'active' : '' }}" href="{{ route('payroll.settings') }}">
                    <span class="nav-label"><i class="fa-regular fa-circle fa-2xs"></i> Allowance, Bonus &amp; PF Rules</span>
                </a>
                @if($navCompany?->hasFeature('piece_rate_production'))
                <a class="nav-link menu-searchable {{ request()->routeIs('payroll.production') ? 'active' : '' }}" href="{{ route('payroll.production') }}">
                    <span class="nav-label"><i class="fa-regular fa-circle fa-2xs"></i> Piece-Rate Production</span>
                </a>
                @endif
                @endmenuCan
                <a class="nav-link menu-searchable {{ request()->routeIs('payroll.festival-bonus') ? 'active' : '' }}" href="{{ route('payroll.festival-bonus') }}">
                    <span class="nav-label"><i class="fa-regular fa-circle fa-2xs"></i> Festival Bonus</span>
                </a>
                <a class="nav-link menu-searchable {{ request()->routeIs('payroll.earn-leave') ? 'active' : '' }}" href="{{ route('payroll.earn-leave') }}">
                    <span class="nav-label"><i class="fa-regular fa-circle fa-2xs"></i> Earn Leave Process</span>
                </a>
                @menuCan('loans.view')
                <a class="nav-link menu-searchable {{ request()->routeIs('loans.*') ? 'active' : '' }}" href="{{ route('loans.index') }}">
                    <span class="nav-label"><i class="fa-regular fa-circle fa-2xs"></i> Loans &amp; Advance</span>
                </a>
                @endmenuCan
                @menuCan('pf.view')
                <a class="nav-link menu-searchable {{ request()->routeIs('pf.*') ? 'active' : '' }}" href="{{ route('pf.index') }}">
                    <span class="nav-label"><i class="fa-regular fa-circle fa-2xs"></i> PF &amp; Gratuity Ledger</span>
                </a>
                @endmenuCan
            </div>
            @endif

            @if($canMenu('welfare.view') || $canMenu('lunch.manage') || $canMenu('store.view') || $canMenu('assets.manage') || $canMenu('requisition.view') || $canMenu('kpi.manage') || $canMenu('recruitment.manage'))
            <div class="nav-section-title">Operations &amp; Talent</div>
            @endif

            @menuCan('welfare.view')
            <a class="nav-link menu-searchable {{ request()->routeIs('welfare.*') ? 'active' : '' }}" href="{{ route('welfare.index') }}">
                <span class="nav-label"><i class="fa-solid fa-hand-holding-heart menu-icon"></i> Welfare &amp; Discipline</span>
            </a>
            @endmenuCan

            @if($canMenu('store.view') || $canMenu('assets.manage') || $canMenu('requisition.view') || $canMenu('lunch.manage'))
            <a class="nav-link" data-bs-toggle="collapse" href="#menuOps" role="button" aria-expanded="{{ request()->routeIs('ops.store', 'ops.assets', 'ops.requisitions', 'ops.meeting-rooms') ? 'true' : 'false' }}">
                <span class="nav-label"><i class="fa-solid fa-boxes-stacked menu-icon"></i> Store, Assets &amp; Facility</span>
                <i class="fa-solid fa-chevron-right nav-chevron"></i>
            </a>
            <div class="collapse treeview-menu {{ request()->routeIs('ops.store', 'ops.assets', 'ops.requisitions', 'ops.meeting-rooms') ? 'show' : '' }}" id="menuOps">
                @menuCan('store.view')
                <a class="nav-link menu-searchable {{ request()->routeIs('ops.store') ? 'active' : '' }}" href="{{ route('ops.store') }}">
                    <span class="nav-label"><i class="fa-regular fa-circle fa-2xs"></i> Store &amp; Inventory</span>
                </a>
                @endmenuCan
                @menuCan('assets.manage')
                <a class="nav-link menu-searchable {{ request()->routeIs('ops.assets') ? 'active' : '' }}" href="{{ route('ops.assets') }}">
                    <span class="nav-label"><i class="fa-regular fa-circle fa-2xs"></i> Assets &amp; Accessories</span>
                </a>
                @endmenuCan
                @menuCan('requisition.view')
                <a class="nav-link menu-searchable {{ request()->routeIs('ops.requisitions') ? 'active' : '' }}" href="{{ route('ops.requisitions') }}">
                    <span class="nav-label"><i class="fa-regular fa-circle fa-2xs"></i> Bill &amp; Travel Requisitions</span>
                </a>
                @endmenuCan
                @menuCan('lunch.manage')
                <a class="nav-link menu-searchable {{ request()->routeIs('ops.meeting-rooms') ? 'active' : '' }}" href="{{ route('ops.meeting-rooms') }}">
                    <span class="nav-label"><i class="fa-regular fa-circle fa-2xs"></i> Meeting Rooms</span>
                </a>
                @endmenuCan
            </div>
            @endif

            @if($canMenu('lunch.manage') || $canMenu('snacks.manage'))
            <a class="nav-link" data-bs-toggle="collapse" href="#menuLunchSnacks" role="button" aria-expanded="{{ request()->routeIs('ops.lunch', 'ops.snacks') ? 'true' : 'false' }}">
                <span class="nav-label"><i class="fa-solid fa-utensils menu-icon"></i> Lunch &amp; Snacks</span>
                <i class="fa-solid fa-chevron-right nav-chevron"></i>
            </a>
            <div class="collapse treeview-menu {{ request()->routeIs('ops.lunch', 'ops.snacks') ? 'show' : '' }}" id="menuLunchSnacks">
                @menuCan('lunch.manage')
                <a class="nav-link menu-searchable {{ request()->routeIs('ops.lunch') ? 'active' : '' }}" href="{{ route('ops.lunch') }}">
                    <span class="nav-label"><i class="fa-regular fa-circle fa-2xs"></i> Lunch Management</span>
                </a>
                @endmenuCan
                @menuCan('snacks.manage')
                <a class="nav-link menu-searchable {{ request()->routeIs('ops.snacks') ? 'active' : '' }}" href="{{ route('ops.snacks') }}">
                    <span class="nav-label"><i class="fa-regular fa-circle fa-2xs"></i> Snacks &amp; Curd</span>
                </a>
                @endmenuCan
            </div>
            @endif

            @if($canMenu('kpi.manage') || $canMenu('recruitment.manage'))
            <a class="nav-link" data-bs-toggle="collapse" href="#menuTalent" role="button" aria-expanded="{{ request()->routeIs('talent.*') ? 'true' : 'false' }}">
                <span class="nav-label"><i class="fa-solid fa-chart-line menu-icon"></i> KPI &amp; Recruitment</span>
                <i class="fa-solid fa-chevron-right nav-chevron"></i>
            </a>
            <div class="collapse treeview-menu {{ request()->routeIs('talent.*') ? 'show' : '' }}" id="menuTalent">
                @menuCan('kpi.manage')
                <a class="nav-link menu-searchable {{ request()->routeIs('talent.kpi') ? 'active' : '' }}" href="{{ route('talent.kpi') }}">
                    <span class="nav-label"><i class="fa-regular fa-circle fa-2xs"></i> KPI &amp; Appraisal</span>
                </a>
                @endmenuCan
                @menuCan('recruitment.manage')
                <a class="nav-link menu-searchable {{ request()->routeIs('talent.recruitment') ? 'active' : '' }}" href="{{ route('talent.recruitment') }}">
                    <span class="nav-label"><i class="fa-regular fa-circle fa-2xs"></i> Recruitment / ATS</span>
                </a>
                @endmenuCan
            </div>
            @endif

            <div class="nav-section-title">Comms &amp; Reports</div>
            <a class="nav-link" data-bs-toggle="collapse" href="#menuComms" role="button" aria-expanded="{{ request()->routeIs('comms.*') ? 'true' : 'false' }}">
                <span class="nav-label"><i class="fa-solid fa-bullhorn menu-icon"></i> Notices &amp; Calendar</span>
                <i class="fa-solid fa-chevron-right nav-chevron"></i>
            </a>
            <div class="collapse treeview-menu {{ request()->routeIs('comms.*') ? 'show' : '' }}" id="menuComms">
                <a class="nav-link menu-searchable {{ request()->routeIs('comms.notices') ? 'active' : '' }}" href="{{ route('comms.notices') }}">
                    <span class="nav-label"><i class="fa-regular fa-circle fa-2xs"></i> Notices &amp; Policies</span>
                </a>
                <a class="nav-link menu-searchable {{ request()->routeIs('comms.calendar') ? 'active' : '' }}" href="{{ route('comms.calendar') }}">
                    <span class="nav-label"><i class="fa-regular fa-circle fa-2xs"></i> Unified HR Calendar</span>
                </a>
                <a class="nav-link menu-searchable {{ request()->routeIs('comms.tickets') ? 'active' : '' }}" href="{{ route('comms.tickets') }}">
                    <span class="nav-label"><i class="fa-regular fa-circle fa-2xs"></i> Support Tickets</span>
                </a>
            </div>

            @menuCan('reports.view')
            <a class="nav-link menu-searchable {{ request()->routeIs('reports.*') ? 'active' : '' }}" href="{{ route('reports.index') }}">
                <span class="nav-label"><i class="fa-solid fa-file-export menu-icon"></i> Reports &amp; Exports</span>
            </a>
            @endmenuCan

            @if(auth()->user()->hasRole('Super Admin') || $canMenu('roles.manage') || $canMenu('users.manage') || $canMenu('settings.manage'))
            <div class="nav-section-title">System &amp; Access</div>
            @role('Super Admin')
            <a class="nav-link menu-searchable {{ request()->routeIs('companies.*') ? 'active' : '' }}" href="{{ route('companies.index') }}">
                <span class="nav-label"><i class="fa-solid fa-city menu-icon"></i> Companies &amp; Licensing</span>
            </a>
            @endrole

            @if($canMenu('roles.manage') || $canMenu('users.manage') || $canMenu('settings.manage'))
            <a class="nav-link" data-bs-toggle="collapse" href="#menuAccess" role="button" aria-expanded="{{ request()->routeIs('roles.*', 'users.*', 'theme.*', 'audit.*') ? 'true' : 'false' }}">
                <span class="nav-label"><i class="fa-solid fa-user-shield menu-icon"></i> Access &amp; Theme</span>
                <i class="fa-solid fa-chevron-right nav-chevron"></i>
            </a>
            <div class="collapse treeview-menu {{ request()->routeIs('roles.*', 'users.*', 'theme.*', 'audit.*') ? 'show' : '' }}" id="menuAccess">
                @menuCan('roles.manage')
                <a class="nav-link menu-searchable {{ request()->routeIs('roles.*') ? 'active' : '' }}" href="{{ route('roles.index') }}">
                    <span class="nav-label"><i class="fa-regular fa-circle fa-2xs"></i> Roles &amp; Permissions</span>
                </a>
                @endmenuCan
                @menuCan('users.manage')
                <a class="nav-link menu-searchable {{ request()->routeIs('users.*') ? 'active' : '' }}" href="{{ route('users.index') }}">
                    <span class="nav-label"><i class="fa-regular fa-circle fa-2xs"></i> Users &amp; Direct Perms</span>
                </a>
                @endmenuCan
                @menuCan('settings.manage')
                <a class="nav-link menu-searchable {{ request()->routeIs('theme.*') ? 'active' : '' }}" href="{{ route('theme.edit') }}">
                    <span class="nav-label"><i class="fa-regular fa-circle fa-2xs"></i> Theme &amp; Branding</span>
                </a>
                <a class="nav-link menu-searchable {{ request()->routeIs('audit.*') ? 'active' : '' }}" href="{{ route('audit.index') }}">
                    <span class="nav-label"><i class="fa-regular fa-circle fa-2xs"></i> Audit &amp; Login Logs</span>
                </a>
                @endmenuCan
            </div>
            @endif
            @endif
        </nav>
    </aside>

    <!-- Main Area -->
    <div class="hrm-main">
        <header class="hrm-topbar {{ $isLightTopbar ? 'topbar-dark-text' : 'topbar-light-text' }} d-flex align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <button id="sidebarToggle" class="btn btn-sm {{ $isLightTopbar ? 'btn-outline-secondary' : 'btn-topbar-toggle' }}" type="button" title="Toggle Sidebar">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <h5 class="mb-0 fw-semibold">@yield('page-title', 'Dashboard')</h5>
                @if($navCompany)
                    <span class="badge {{ $isLightTopbar ? 'bg-primary' : 'bg-light text-dark' }} text-uppercase">{{ $navCompany->industry_type }}</span>
                @endif
            </div>

            <div class="d-flex align-items-center gap-3">
                @if(auth()->user()->hasRole('Super Admin') && $navCompanies->count() > 0)
                    <form action="{{ route('company.switch') }}" method="POST" class="d-flex align-items-center gap-2">
                        @csrf
                        <select name="company_id" class="form-select form-select-sm topbar-company-select" onchange="this.form.submit()" style="min-width: 210px;">
                            @foreach($navCompanies as $comp)
                                <option value="{{ $comp->id }}" @selected($navCompany?->id === $comp->id)>
                                    {{ $comp->name }} ({{ strtoupper($comp->industry_type) }})
                                </option>
                            @endforeach
                        </select>
                    </form>
                @elseif($navCompany)
                    <span class="small fw-semibold d-none d-md-inline {{ $isLightTopbar ? 'text-muted' : 'text-white-50' }}">{{ $navCompany->name }}</span>
                @endif

                <div class="dropdown">
                    <button class="btn btn-sm {{ $isLightTopbar ? 'btn-outline-dark' : 'btn-topbar-user' }} dropdown-toggle" type="button" data-bs-toggle="dropdown">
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

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fa-solid fa-triangle-exclamation me-1"></i> {{ session('error') }}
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
