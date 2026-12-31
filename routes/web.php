<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\EmployeeFormConfigController;
use App\Http\Controllers\EmployeeLifecycleController;
use App\Http\Controllers\FacilityOpsController;
use App\Http\Controllers\LeaveMaternityController;
use App\Http\Controllers\LoanPfController;
use App\Http\Controllers\LunchController;
use App\Http\Controllers\MovementGatePassController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\ShiftHolidayController;
use App\Http\Controllers\SnackCurdController;
use App\Http\Controllers\TalentCommsController;
use App\Http\Controllers\ThemeSettingController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WelfareDisciplineController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

// ZKTeco ADMS Biometric Device Push Endpoint
Route::match(['get', 'post'], '/iclock/cdata', [AttendanceController::class, 'iclockCdata'])->name('iclock.cdata');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/company/switch', [DashboardController::class, 'switchCompany'])->name('company.switch');
    Route::get('/employees/search', [EmployeeController::class, 'search'])->name('employees.search');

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
        Route::put('/organization/{type}/{id}', [OrganizationController::class, 'update'])->name('org.update');
        Route::delete('/organization/{type}/{id}', [OrganizationController::class, 'destroy'])->name('org.destroy');
    });

    // Phase 1: Dynamic Employee 360, Sub-modules, ID Card & Lifecycle
    Route::middleware('company.can:employees.view')->group(function () {
        Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
        Route::get('/employees/{employee}/id-card', [EmployeeController::class, 'idCard'])->name('employees.id-card');
        Route::get('/employees/{employee}/service-book', [EmployeeController::class, 'serviceBook'])->name('employees.service-book');
    });
    Route::middleware('company.can:employees.create')->group(function () {
        Route::get('/employees/create', [EmployeeController::class, 'create'])->name('employees.create');
        Route::get('/employees/import/template', [EmployeeController::class, 'downloadImportTemplate'])->name('employees.import.template');
        Route::post('/employees/import', [EmployeeController::class, 'import'])->name('employees.import');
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

    // Phase 2: Shifts, Holidays, Biometric & Attendance
    Route::middleware('company.can:attendance.view')->group(function () {
        Route::get('/shifts', [ShiftHolidayController::class, 'index'])->name('shifts.index');
        Route::get('/shifts/filter-employees', [ShiftHolidayController::class, 'filterEmployees'])->name('shifts.filter-employees');
        Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::get('/attendance/job-card', [AttendanceController::class, 'jobCard'])->name('attendance.job-card');
        Route::get('/attendance/replace-duty', [AttendanceController::class, 'replaceDuty'])->name('attendance.replace-duty');
    });
    Route::middleware('company.can:org.manage')->group(function () {
        Route::post('/shifts', [ShiftHolidayController::class, 'storeShift'])->name('shifts.store');
        Route::put('/shifts/{shift}', [ShiftHolidayController::class, 'updateShift'])->name('shifts.update');
        Route::delete('/shifts/{shift}', [ShiftHolidayController::class, 'destroyShift'])->name('shifts.destroy');
        Route::post('/shift-schedules', [ShiftHolidayController::class, 'storeSchedule'])->name('shift-schedules.store');
        Route::put('/shift-schedules/{shiftSchedule}', [ShiftHolidayController::class, 'updateSchedule'])->name('shift-schedules.update');
        Route::delete('/shift-schedules/{shiftSchedule}', [ShiftHolidayController::class, 'destroySchedule'])->name('shift-schedules.destroy');
        Route::post('/holidays', [ShiftHolidayController::class, 'storeHoliday'])->name('holidays.store');
        Route::delete('/holidays/{holiday}', [ShiftHolidayController::class, 'destroyHoliday'])->name('holidays.destroy');
        Route::post('/rosters', [ShiftHolidayController::class, 'storeRoster'])->name('rosters.store');
        Route::delete('/rosters/group', [ShiftHolidayController::class, 'destroyRosterGroup'])->name('rosters.destroy-group');
        Route::post('/biometric-devices', [ShiftHolidayController::class, 'storeDevice'])->name('devices.store');
        Route::delete('/biometric-devices/{device}', [ShiftHolidayController::class, 'destroyDevice'])->name('devices.destroy');
        Route::post('/leave-settings', [ShiftHolidayController::class, 'storeLeaveSetting'])->name('leave-settings.store');
    });
    Route::middleware('company.can:attendance.import')->group(function () {
        Route::post('/attendance/upload', [AttendanceController::class, 'uploadFile'])->name('attendance.upload');
    });
    Route::middleware('company.can:attendance.process')->group(function () {
        Route::post('/attendance/process', [AttendanceController::class, 'process'])->name('attendance.process');
        Route::post('/attendance/replace-duty', [AttendanceController::class, 'storeReplaceDuty'])->name('attendance.replace-duty.store');
        Route::delete('/attendance/replace-duty/{dutyReplacement}', [AttendanceController::class, 'destroyReplaceDuty'])->name('attendance.replace-duty.destroy');
        Route::post('/attendance/day-replace', [AttendanceController::class, 'storeDayReplace'])->name('attendance.day-replace.store');
        Route::delete('/attendance/day-replace/{dayReplacement}', [AttendanceController::class, 'destroyDayReplace'])->name('attendance.day-replace.destroy');
    });
    Route::middleware('company.can:attendance.manual')->group(function () {
        Route::post('/attendance/manual', [AttendanceController::class, 'manualStore'])->name('attendance.manual');
    });

    // Phase 2: Leave, Earn Leave & Maternity
    Route::middleware('company.can:leave.view')->group(function () {
        Route::get('/leave', [LeaveMaternityController::class, 'index'])->name('leave.index');
        Route::get('/leave/balance/{employee}', [LeaveMaternityController::class, 'balance'])->name('leave.balance');
        Route::get('/leave/application-form', [LeaveMaternityController::class, 'applicationForm'])->name('leave.application-form');
        Route::get('/payroll/earn-leave', [LeaveMaternityController::class, 'earnLeaveIndex'])->name('payroll.earn-leave');
    });
    Route::middleware('company.can:leave.apply')->group(function () {
        Route::post('/leave/apply', [LeaveMaternityController::class, 'storeApplication'])->name('leave.apply');
        Route::put('/leave/{application}', [LeaveMaternityController::class, 'updateApplication'])->name('leave.update');
        Route::delete('/leave/{application}', [LeaveMaternityController::class, 'destroyApplication'])->name('leave.destroy');
    });
    Route::middleware('company.can:leave.approve')->group(function () {
        Route::post('/leave/{application}/approve', [LeaveMaternityController::class, 'approve'])->name('leave.approve');
        Route::post('/leave/{application}/reject', [LeaveMaternityController::class, 'reject'])->name('leave.reject');
        Route::post('/leave/types', [LeaveMaternityController::class, 'storeType'])->name('leave.types.store');
        Route::put('/leave/types/{leaveType}', [LeaveMaternityController::class, 'updateType'])->name('leave.types.update');
        Route::delete('/leave/types/{leaveType}', [LeaveMaternityController::class, 'destroyType'])->name('leave.types.destroy');
        Route::post('/leave/earn-calculate', [LeaveMaternityController::class, 'calculateEarnLeave'])->name('leave.earn.calculate');
    });
    Route::middleware('company.can:maternity.manage')->group(function () {
        Route::get('/maternity', [LeaveMaternityController::class, 'maternityIndex'])->name('maternity.index');
        Route::get('/maternity/calculate', [LeaveMaternityController::class, 'maternityCalculate'])->name('maternity.calculate');
        Route::post('/maternity', [LeaveMaternityController::class, 'storeMaternity'])->name('maternity.store');
        Route::put('/maternity/{maternity}', [LeaveMaternityController::class, 'updateMaternity'])->name('maternity.update');
        Route::delete('/maternity/{maternity}', [LeaveMaternityController::class, 'destroyMaternity'])->name('maternity.destroy');
        Route::get('/maternity/{maternity}/print/{installment}', [LeaveMaternityController::class, 'maternityPrint'])->name('maternity.print');
    });

    // Phase 2: Movement & Gate Pass
    Route::middleware('company.can:movement.manage')->group(function () {
        Route::get('/movement', [MovementGatePassController::class, 'index'])->name('movement.index');
        Route::post('/movement', [MovementGatePassController::class, 'storeMovement'])->name('movement.store');
        Route::post('/movement/{movement}/approve', [MovementGatePassController::class, 'approveMovement'])->name('movement.approve');
        Route::post('/gate-pass', [MovementGatePassController::class, 'storeGatePass'])->name('gatepass.store');
        Route::get('/gate-pass/{gatePass}/print', [MovementGatePassController::class, 'printGatePass'])->name('gatepass.print');
    });

    // Phase 3: Unified Payroll, Compliance Dual Sheet, PF, Gratuity, Loans & Bonus
    Route::middleware('company.can:payroll.view')->group(function () {
        Route::get('/payroll', [PayrollController::class, 'index'])->name('payroll.index');
        Route::get('/payroll/payslip/{sheet}', [PayrollController::class, 'payslip'])->name('payroll.payslip');
        Route::get('/payroll/bank-advice', [PayrollController::class, 'bankAdvice'])->name('payroll.bank-advice');
        Route::get('/payroll/festival-bonus', [PayrollController::class, 'festivalBonus'])->name('payroll.festival-bonus');
    });
    Route::middleware('company.can:payroll.process')->group(function () {
        Route::post('/payroll/process', [PayrollController::class, 'process'])->name('payroll.process');
        Route::post('/payroll/{run}/lock', [PayrollController::class, 'toggleLock'])->name('payroll.lock');
        Route::post('/payroll/sheet/{sheet}/stop', [PayrollController::class, 'toggleStop'])->name('payroll.stop');
        Route::get('/payroll/settings', [PayrollController::class, 'settings'])->name('payroll.settings');
        Route::post('/payroll/settings/allowance', [PayrollController::class, 'storeAllowance'])->name('payroll.settings.allowance');
        Route::delete('/payroll/settings/allowance/{allowance}', [PayrollController::class, 'destroyAllowance'])->name('payroll.settings.allowance.destroy');
        Route::post('/payroll/settings/optional-allowances', [PayrollController::class, 'storeOptionalAllowances'])->name('payroll.settings.optional-allowances');
        Route::post('/payroll/settings/bonus-rule', [PayrollController::class, 'storeBonusRule'])->name('payroll.settings.bonus-rule');
        Route::delete('/payroll/settings/bonus-rule/{rule}', [PayrollController::class, 'destroyBonusRule'])->name('payroll.settings.bonus-rule.destroy');
        Route::post('/payroll/settings/pf', [PayrollController::class, 'storePfSetting'])->name('payroll.settings.pf');
        Route::post('/payroll/settings/tax-tds', [PayrollController::class, 'storeTaxTds'])->name('payroll.settings.tax-tds');
        Route::get('/payroll/production', [PayrollController::class, 'production'])->name('payroll.production');
        Route::post('/payroll/operations', [PayrollController::class, 'storeOperation'])->name('payroll.operations.store');
        Route::post('/payroll/production', [PayrollController::class, 'storeProduction'])->name('payroll.production.store');
        Route::delete('/payroll/production/{log}', [PayrollController::class, 'destroyProduction'])->name('payroll.production.destroy');
        Route::post('/payroll/festival-bonus/rules', [PayrollController::class, 'storeFestivalBonusRule'])->name('payroll.festival-bonus.rules.store');
        Route::delete('/payroll/festival-bonus/rules/{index}', [PayrollController::class, 'destroyFestivalBonusRule'])->name('payroll.festival-bonus.rules.destroy');
        Route::post('/payroll/festival-bonus', [PayrollController::class, 'processFestivalBonus'])->name('payroll.festival-bonus.process');
        Route::delete('/payroll/festival-bonus/bulk-delete', [PayrollController::class, 'bulkDeleteFestivalBonus'])->name('payroll.festival-bonus.bulk-delete');
        Route::delete('/payroll/festival-bonus/{bonus}', [PayrollController::class, 'destroyFestivalBonus'])->name('payroll.festival-bonus.destroy');
    });
    Route::middleware('company.can:loans.view')->group(function () {
        Route::get('/loans', [LoanPfController::class, 'loans'])->name('loans.index');
    });
    Route::middleware('company.can:loans.bulk_advance')->group(function () {
        Route::post('/loans/bulk-advance', [LoanPfController::class, 'storeBulkAdvance'])->name('loans.bulk-advance');
        Route::delete('/loans/bulk-delete', [LoanPfController::class, 'bulkDelete'])->name('loans.bulk-delete');
    });
    Route::middleware('company.can:loans.manage')->group(function () {
        Route::post('/loans', [LoanPfController::class, 'storeLoan'])->name('loans.store');
        Route::put('/loans/{loan}', [LoanPfController::class, 'updateLoan'])->name('loans.update');
        Route::post('/loans/{loan}/settle', [LoanPfController::class, 'settleLoan'])->name('loans.settle');
        Route::delete('/loans/{loan}', [LoanPfController::class, 'destroyLoan'])->name('loans.destroy');
    });
    Route::middleware('company.can:pf.view')->group(function () {
        Route::get('/pf-gratuity', [LoanPfController::class, 'pfAndGratuity'])->name('pf.index');
        Route::get('/pf-gratuity/slip/{employee}', [LoanPfController::class, 'printPfGratuitySlip'])->name('pf.slip');
    });
    Route::middleware('company.can:pf.manage')->group(function () {
        Route::post('/pf-gratuity/disburse/{employee}', [LoanPfController::class, 'disbursePfGratuity'])->name('pf.disburse');
    });

    // Phase 4: Bank Welfare & Discipline
    Route::middleware('company.can:welfare.view')->group(function () {
        Route::get('/welfare-discipline', [WelfareDisciplineController::class, 'index'])->name('welfare.index');
        Route::post('/welfare-discipline/welfare', [WelfareDisciplineController::class, 'storeWelfare'])->name('welfare.store');
    });
    Route::middleware('company.can:welfare.manage')->group(function () {
        Route::post('/welfare-discipline/welfare/{welfare}/approve', [WelfareDisciplineController::class, 'approveWelfare'])->name('welfare.approve');
    });
    Route::middleware('company.can:discipline.manage')->group(function () {
        Route::post('/welfare-discipline/discipline', [WelfareDisciplineController::class, 'storeDiscipline'])->name('discipline.store');
    });

    // Phase 4: Lunch Management (Separate Module from smart_hrm)
    Route::middleware('company.can:lunch.manage')->group(function () {
        Route::get('/ops/lunch', [LunchController::class, 'index'])->name('ops.lunch');
        Route::post('/ops/lunch/generate', [LunchController::class, 'generateToday'])->name('lunch.generate');
        Route::post('/ops/lunch/manual', [LunchController::class, 'storeManualEntry'])->name('lunch.manual');
        Route::patch('/ops/lunch/subscribe/{employee}', [LunchController::class, 'toggleSubscription'])->name('lunch.subscribe');
        Route::post('/ops/lunch/packages', [LunchController::class, 'storePackage'])->name('lunch.packages.store');
        Route::post('/ops/lunch/vendors', [LunchController::class, 'storeVendor'])->name('lunch.vendors.store');
        Route::post('/ops/lunch/payments', [LunchController::class, 'storeVendorPayment'])->name('lunch.payments.store');
        Route::post('/ops/lunch/off-requests', [LunchController::class, 'storeOffRequest'])->name('lunch.off-requests.store');

        Route::get('/ops/meeting-rooms', [FacilityOpsController::class, 'meetingRooms'])->name('ops.meeting-rooms');
        Route::post('/ops/rooms', [FacilityOpsController::class, 'storeMeetingRoom'])->name('ops.rooms.store');
        Route::post('/ops/bookings', [FacilityOpsController::class, 'storeBooking'])->name('ops.bookings.store');
    });

    // Phase 4: Snacks & Curd Management (Separate Module from smart_hrm)
    Route::middleware('company.can:snacks.manage')->group(function () {
        Route::get('/ops/snacks', [SnackCurdController::class, 'index'])->name('ops.snacks');
        Route::post('/ops/snacks/items', [SnackCurdController::class, 'storeItem'])->name('snacks.items.store');
        Route::post('/ops/snacks/distribute', [SnackCurdController::class, 'distribute'])->name('snacks.distribute');
        Route::post('/ops/snacks/vendors', [SnackCurdController::class, 'storeVendor'])->name('snacks.vendors.store');
        Route::post('/ops/snacks/payments', [SnackCurdController::class, 'storePayment'])->name('snacks.payments.store');
    });
    Route::middleware('company.can:store.view')->group(function () {
        Route::get('/ops/store', [FacilityOpsController::class, 'store'])->name('ops.store');
        Route::get('/ops/store-assets', [FacilityOpsController::class, 'storeAndAssets'])->name('ops.store-assets');
    });
    Route::middleware('company.can:assets.manage')->group(function () {
        Route::get('/ops/assets', [FacilityOpsController::class, 'assets'])->name('ops.assets');
        Route::post('/ops/assets', [FacilityOpsController::class, 'storeAsset'])->name('ops.assets.store');
    });
    Route::middleware('company.can:requisition.view')->group(function () {
        Route::get('/ops/requisitions', [FacilityOpsController::class, 'requisitions'])->name('ops.requisitions');
        Route::post('/ops/requisitions', [FacilityOpsController::class, 'storeRequisition'])->name('ops.req.store');
    });
    Route::middleware('company.can:store.manage')->group(function () {
        Route::post('/ops/store/items', [FacilityOpsController::class, 'storeItem'])->name('ops.store.item');
        Route::post('/ops/store/transactions', [FacilityOpsController::class, 'storeTransaction'])->name('ops.store.txn');
    });
    Route::middleware('company.can:requisition.approve')->group(function () {
        Route::post('/ops/requisitions/{requisition}/approve', [FacilityOpsController::class, 'approveRequisition'])->name('ops.req.approve');
    });

    // Phase 4: KPI, Appraisal, Recruitment, Notices, Calendar & Tickets
    Route::middleware('company.can:kpi.manage')->group(function () {
        Route::get('/talent', [TalentCommsController::class, 'talent'])->name('talent.index');
        Route::get('/talent/kpi', [TalentCommsController::class, 'kpi'])->name('talent.kpi');
        Route::post('/talent/kpi', [TalentCommsController::class, 'storeKpi'])->name('talent.kpi.store');
    });
    Route::middleware('company.can:recruitment.manage')->group(function () {
        Route::get('/talent/recruitment', [TalentCommsController::class, 'recruitment'])->name('talent.recruitment');
        Route::post('/talent/jobs', [TalentCommsController::class, 'storeJob'])->name('talent.jobs.store');
        Route::post('/talent/applications', [TalentCommsController::class, 'storeApplication'])->name('talent.apps.store');
        Route::patch('/talent/applications/{application}/stage', [TalentCommsController::class, 'updateApplicationStage'])->name('talent.apps.stage');
    });
    Route::get('/comms-calendar', [TalentCommsController::class, 'commsAndCalendar'])->name('comms.index');
    Route::get('/comms/notices', [TalentCommsController::class, 'notices'])->name('comms.notices');
    Route::get('/comms/calendar', [TalentCommsController::class, 'calendar'])->name('comms.calendar');
    Route::get('/comms/tickets', [TalentCommsController::class, 'tickets'])->name('comms.tickets');
    Route::post('/comms-calendar/notices', [TalentCommsController::class, 'storeNotice'])->name('comms.notices.store');
    Route::post('/comms-calendar/tickets', [TalentCommsController::class, 'storeTicket'])->name('comms.tickets.store');
    Route::patch('/comms-calendar/tickets/{ticket}/status', [TalentCommsController::class, 'updateTicketStatus'])->name('comms.tickets.status');

    // Phase 5: Dynamic Report Center & Exports
    Route::middleware('company.can:reports.view')->group(function () {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/view', [ReportController::class, 'view'])->name('reports.view');
        Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');
        Route::get('/reports/attendance', [ReportController::class, 'exportAttendance'])->name('reports.attendance');
        Route::get('/reports/payroll', [ReportController::class, 'exportPayroll'])->name('reports.payroll');
        Route::get('/reports/pf', [ReportController::class, 'exportPf'])->name('reports.pf');
        Route::get('/reports/store-welfare', [ReportController::class, 'exportStoreWelfare'])->name('reports.store-welfare');
    });
});
