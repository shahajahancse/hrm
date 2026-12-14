<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\EmployeeFormConfigController;
use App\Http\Controllers\EmployeeLifecycleController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\ThemeSettingController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/company/switch', [DashboardController::class, 'switchCompany'])->name('company.switch');

    // User Profile & Password
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // Super Admin: Companies & Permission Licensing
    Route::middleware('company.can:companies.manage')->group(function () {
        Route::get('/companies', [CompanyController::class, 'index'])->name('companies.index');
        Route::post('/companies', [CompanyController::class, 'store'])->name('companies.store');
        Route::put('/companies/{company}', [CompanyController::class, 'update'])->name('companies.update');
        Route::get('/companies/{company}/permissions', [CompanyController::class, 'editPermissions'])->name('companies.permissions');
        Route::post('/companies/{company}/permissions', [CompanyController::class, 'syncPermissions'])->name('companies.permissions.sync');
    });

    // Double-RBAC Gated: Scoped Roles & Users
    Route::middleware('company.can:roles.manage')->group(function () {
        Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
        Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
        Route::put('/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
    });

    Route::middleware('company.can:users.manage')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::patch('/users/{user}/toggle', [UserController::class, 'toggleStatus'])->name('users.toggle');
        Route::get('/users/{user}/permissions', [UserController::class, 'editPermissions'])->name('users.permissions');
        Route::post('/users/{user}/permissions', [UserController::class, 'syncPermissions'])->name('users.permissions.sync');
    });

    // Dynamic Theme & Audit Logs
    Route::middleware('company.can:settings.manage')->group(function () {
        Route::get('/theme', [ThemeSettingController::class, 'edit'])->name('theme.edit');
        Route::put('/theme', [ThemeSettingController::class, 'update'])->name('theme.update');
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit.index');
        Route::get('/employee-form-config', [EmployeeFormConfigController::class, 'index'])->name('employee-form-config.index');
        Route::put('/employee-form-config', [EmployeeFormConfigController::class, 'update'])->name('employee-form-config.update');
    });

    // Phase 1: Organization Structure & Visual Org Chart
    Route::middleware('company.can:org.view')->group(function () {
        Route::get('/organization', [OrganizationController::class, 'index'])->name('org.index');
        Route::get('/organization/chart', [OrganizationController::class, 'chart'])->name('org.chart');
    });
    Route::middleware('company.can:org.manage')->group(function () {
        Route::post('/organization/{type}', [OrganizationController::class, 'store'])->name('org.store');
    });

    // Phase 1: Dynamic Employee 360, Sub-modules, ID Card & Lifecycle
    Route::middleware('company.can:employees.view')->group(function () {
        Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
        Route::get('/employees/{employee}/id-card', [EmployeeController::class, 'idCard'])->name('employees.id-card');
    });
    Route::middleware('company.can:employees.create')->group(function () {
        Route::get('/employees/create', [EmployeeController::class, 'create'])->name('employees.create');
        Route::post('/employees', [EmployeeController::class, 'store'])->name('employees.store');
    });
    Route::middleware('company.can:employees.view')->group(function () {
        Route::get('/employees/{employee}', [EmployeeController::class, 'show'])->name('employees.show');
    });
    Route::middleware('company.can:employees.edit')->group(function () {
        Route::get('/employees/{employee}/edit', [EmployeeController::class, 'edit'])->name('employees.edit');
        Route::put('/employees/{employee}', [EmployeeController::class, 'update'])->name('employees.update');
        Route::post('/employees/{employee}/submodules/{type}', [EmployeeLifecycleController::class, 'storeSubmodule'])->name('employees.submodules.store');
        Route::post('/employees/{employee}/lifecycle/{type}', [EmployeeLifecycleController::class, 'storeLifecycle'])->name('employees.lifecycle.store');
    });
});
