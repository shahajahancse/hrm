<?php

namespace Tests\Feature;

use App\Models\BiometricDevice;
use App\Models\Company;
use App\Models\DailyAttendance;
use App\Models\Employee;
use App\Models\LeaveType;
use App\Models\RamadanSchedule;
use App\Models\RawAttendanceLog;
use App\Models\Shift;
use App\Models\ShiftRoster;
use App\Models\ShiftSchedule;
use App\Models\User;
use App\Services\Attendance\AttendanceProcessorService;
use App\Services\CompanyPermissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class Phase2AttendanceLeaveMaternityTest extends TestCase
{
    use RefreshDatabase;

    public function test_zkteco_adms_ingestion_processing_and_mode_capping(): void
    {
        $company = Company::create(['name' => 'Garments Co', 'code' => 'GC-01', 'industry_type' => Company::INDUSTRY_GARMENTS]);
        Shift::create([
            'company_id' => $company->id,
            'name' => 'Day Shift',
            'start_time' => '08:00:00',
            'end_time' => '17:00:00',
            'grace_minutes' => 15,
            'is_default' => true,
        ]);

        $emp = Employee::create([
            'company_id' => $company->id,
            'employee_code' => 'G-101',
            'first_name' => 'Karim',
            'biometric_id' => '101',
            'join_date' => '2026-01-01',
            'ot_eligible' => true,
            'status' => 'active',
        ]);

        BiometricDevice::create([
            'company_id' => $company->id,
            'name' => 'Gate 1',
            'serial_number' => 'ZK-999',
            'protocol' => 'zkteco_adms',
        ]);

        // Device pushes IN 08:05 and OUT 21:00 (4 hours extra: 2h OT + 2h EOT)
        $this->call('POST', '/iclock/cdata?SN=ZK-999&table=ATTLOG', [], [], [], [], "101\t2026-12-14 08:05:00\t0\t1\n101\t2026-12-14 21:00:00\t1\t1")
            ->assertStatus(200)
            ->assertSee('OK: 2');

        $processor = app(AttendanceProcessorService::class);
        $processor->processDate($company, '2026-12-14');

        $row = DailyAttendance::where('employee_id', $emp->id)->whereDate('attendance_date', '2026-12-14')->firstOrFail();
        $this->assertEquals('present', $row->status);
        $this->assertEquals(120, $row->ot_minutes);
        $this->assertEquals(120, $row->eot_minutes);

        // 7pm compliance mode caps OT at 120 minutes and out_time at 19:00
        $capped7pm = $processor->applyReportModeCap($row, '7pm');
        $this->assertEquals(120, $capped7pm['total_ot_minutes']);
        $this->assertEquals('19:00', $capped7pm['out_time']->format('H:i'));

        // Actual mode returns full 240 minutes
        $actual = $processor->applyReportModeCap($row, 'actual');
        $this->assertEquals(240, $actual['total_ot_minutes']);
    }

    public function test_manual_attendance_manual_leave_maternity_and_movement(): void
    {
        $company = Company::create(['name' => 'Hybrid Co', 'code' => 'HY-01', 'industry_type' => Company::INDUSTRY_HYBRID]);

        $permNames = ['attendance.view', 'attendance.manual', 'leave.view', 'leave.apply', 'leave.manual', 'leave.approve', 'maternity.manage', 'movement.manage'];
        $perms = collect($permNames)->map(fn ($n) => Permission::firstOrCreate(['name' => $n, 'guard_name' => 'web']));

        app(CompanyPermissionService::class)->syncCompanyPermissions($company, $perms->pluck('id')->all());
        $role = Role::create(['company_id' => $company->id, 'name' => 'HR Admin', 'guard_name' => 'web']);
        $role->syncPermissions($perms->pluck('id')->all());

        $user = User::factory()->create(['company_id' => $company->id, 'is_active' => true]);
        $user->assignRole($role);

        $emp = Employee::create([
            'company_id' => $company->id,
            'employee_code' => 'H-01',
            'first_name' => 'Salma',
            'join_date' => '2026-01-01',
            'status' => 'active',
        ]);

        // Manual Present Entry
        $this->actingAs($user)
            ->post(route('attendance.manual'), [
                'employee_id' => $emp->id,
                'attendance_date' => '2026-12-14',
                'status' => 'present',
                'in_time' => '08:00',
                'out_time' => '18:00',
                'ot_minutes' => 60,
                'eot_minutes' => 0,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('daily_attendances', ['employee_id' => $emp->id, 'status' => 'present', 'is_manual' => true]);

        // Manual Leave Entry
        $leaveType = LeaveType::create(['company_id' => $company->id, 'name' => 'Casual Leave', 'code' => 'CL', 'annual_days' => 10]);
        $this->actingAs($user)
            ->post(route('leave.apply'), [
                'employee_id' => $emp->id,
                'leave_type_id' => $leaveType->id,
                'from_date' => '2026-12-15',
                'to_date' => '2026-12-16',
                'is_manual_entry' => 1,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('leave_applications', ['employee_id' => $emp->id, 'status' => 'approved', 'is_manual_entry' => true]);
        $this->assertDatabaseHas('leave_balances', ['employee_id' => $emp->id, 'leave_type_id' => $leaveType->id, 'used_days' => 2.00]);

        // Duplicate / overlapping leave on same dates must be blocked
        $this->actingAs($user)
            ->post(route('leave.apply'), [
                'employee_id' => $emp->id,
                'leave_type_id' => $leaveType->id,
                'from_date' => '2026-12-16',
                'to_date' => '2026-12-17',
                'is_manual_entry' => 1,
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        // Maternity Entry
        $this->actingAs($user)
            ->post(route('maternity.store'), [
                'employee_id' => $emp->id,
                'leave_start_date' => '2026-12-20',
                'leave_end_date' => '2027-04-10',
                'first_installment_amount' => 15000,
                'second_installment_amount' => 15000,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('maternity_records', ['employee_id' => $emp->id, 'first_installment_amount' => 15000]);

        // Movement & Gate Pass
        $this->actingAs($user)
            ->post(route('movement.store'), [
                'employee_id' => $emp->id,
                'movement_date' => '2026-12-14',
                'out_time' => '11:00',
                'destination' => 'Motijheel Bank',
            ])
            ->assertRedirect();

        $this->actingAs($user)
            ->post(route('gatepass.store'), [
                'employee_id' => $emp->id,
                'pass_date' => '2026-12-14',
                'out_time' => '14:00',
                'pass_type' => 'official',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('movements', ['employee_id' => $emp->id, 'destination' => 'Motijheel Bank']);
        $this->assertDatabaseHas('gate_passes', ['employee_id' => $emp->id, 'pass_type' => 'official']);
    }

    public function test_shift_schedule_punch_windows_and_bulk_roster_assignment(): void
    {
        $company = Company::create(['name' => 'Shift Corp', 'code' => 'SC-01', 'industry_type' => Company::INDUSTRY_CORPORATE]);
        $perms = collect(['org.manage', 'attendance.view'])->map(fn ($n) => Permission::firstOrCreate(['name' => $n, 'guard_name' => 'web']));

        app(CompanyPermissionService::class)->syncCompanyPermissions($company, $perms->pluck('id')->all());
        $role = Role::create(['company_id' => $company->id, 'name' => 'Admin', 'guard_name' => 'web']);
        $role->syncPermissions($perms->pluck('id')->all());

        $user = User::factory()->create(['company_id' => $company->id, 'is_active' => true]);
        $user->assignRole($role);

        $emp = Employee::create([
            'company_id' => $company->id,
            'employee_code' => 'S-01',
            'first_name' => 'Nabil',
            'join_date' => '2026-01-01',
            'status' => 'active',
        ]);

        // Create Shift Schedule with full Corporate/Garments punch windows
        $this->actingAs($user)
            ->post(route('shifts.store'), [
                'name' => 'General Shift',
                'in_start' => '07:00',
                'start_time' => '09:00',
                'late_start' => '09:15',
                'in_end' => '12:00',
                'lunch_time' => '13:00',
                'lunch_minute' => 60,
                'out_start' => '17:00',
                'end_time' => '18:00',
                'out_end' => '23:59',
                'is_default' => 1,
            ])
            ->assertRedirect(route('shifts.index'));

        $shift = Shift::where('company_id', $company->id)->where('name', 'General Shift')->firstOrFail();

        // Bulk assign roster for 3 days (Thu-Sat, with Friday = 5 as off day)
        $this->actingAs($user)
            ->post(route('rosters.store'), [
                'shift_id' => $shift->id,
                'from_date' => '2026-12-10',
                'to_date' => '2026-12-12',
                'employee_id' => $emp->id,
                'off_weekday' => 5,
                'set_as_default_shift' => 1,
            ])
            ->assertRedirect(route('shifts.index', ['tab' => 'tabRoster']));

        $fridayRoster = ShiftRoster::where('employee_id', $emp->id)
            ->whereDate('roster_date', '2026-12-11')
            ->firstOrFail();
        $this->assertTrue($fridayRoster->is_off_day);
        $this->assertEquals($shift->id, $emp->fresh()->shift_id);
    }

    public function test_rotating_roster_and_auto_shift_detection(): void
    {
        $company = Company::create(['name' => 'Rotate Factory', 'code' => 'RF-01', 'industry_type' => Company::INDUSTRY_GARMENTS]);
        $perms = collect(['org.manage', 'attendance.view'])->map(fn ($n) => Permission::firstOrCreate(['name' => $n, 'guard_name' => 'web']));

        app(CompanyPermissionService::class)->syncCompanyPermissions($company, $perms->pluck('id')->all());
        $role = Role::create(['company_id' => $company->id, 'name' => 'Admin', 'guard_name' => 'web']);
        $role->syncPermissions($perms->pluck('id')->all());

        $user = User::factory()->create(['company_id' => $company->id, 'is_active' => true]);
        $user->assignRole($role);

        $morning = Shift::create(['company_id' => $company->id, 'name' => 'Morning', 'in_start' => '05:00', 'start_time' => '06:00', 'late_start' => '06:15', 'in_end' => '08:30', 'out_start' => '13:30', 'end_time' => '14:00', 'out_end' => '17:00']);
        $evening = Shift::create(['company_id' => $company->id, 'name' => 'Evening', 'in_start' => '13:00', 'start_time' => '14:00', 'late_start' => '14:15', 'in_end' => '16:30', 'out_start' => '21:30', 'end_time' => '22:00', 'out_end' => '23:59']);

        $emp = Employee::create([
            'company_id' => $company->id,
            'employee_code' => 'R-01',
            'first_name' => 'Hasan',
            'biometric_id' => '501',
            'join_date' => '2026-01-01',
            'status' => 'active',
        ]);

        // Rotate every 2 days: Dec 1-2 Morning, Dec 3-4 Evening
        $this->actingAs($user)
            ->post(route('rosters.store'), [
                'shift_id' => $morning->id,
                'rotation_shift_ids' => [$morning->id, $evening->id],
                'rotate_every_days' => 2,
                'from_date' => '2026-12-01',
                'to_date' => '2026-12-04',
                'employee_id' => $emp->id,
            ])
            ->assertRedirect(route('shifts.index', ['tab' => 'tabRoster']));

        $day1 = ShiftRoster::where('employee_id', $emp->id)->whereDate('roster_date', '2026-12-01')->firstOrFail();
        $day3 = ShiftRoster::where('employee_id', $emp->id)->whereDate('roster_date', '2026-12-03')->firstOrFail();

        $this->assertEquals($morning->id, $day1->shift_id);
        $this->assertEquals($evening->id, $day3->shift_id);
    }

    public function test_ramadan_schedule_overrides_during_ramadan_and_reverts_after(): void
    {
        $company = Company::create(['name' => 'Ramadan Co', 'code' => 'RC-01', 'industry_type' => Company::INDUSTRY_BANK]);

        $normalShift = Shift::create(['company_id' => $company->id, 'name' => 'Normal', 'in_start' => '08:00', 'start_time' => '10:00', 'late_start' => '10:15', 'in_end' => '12:00', 'out_start' => '17:00', 'end_time' => '18:00', 'out_end' => '21:00', 'is_default' => true]);
        $ramadanShift = Shift::create(['company_id' => $company->id, 'name' => 'Ramadan', 'in_start' => '07:30', 'start_time' => '09:30', 'late_start' => '09:45', 'in_end' => '11:30', 'out_start' => '15:00', 'end_time' => '15:30', 'out_end' => '18:00']);

        RamadanSchedule::create([
            'company_id' => $company->id,
            'shift_id' => $ramadanShift->id,
            'title' => 'Ramadan Test',
            'from_date' => '2026-03-01',
            'to_date' => '2026-03-30',
            'override_roster' => true,
            'is_active' => true,
        ]);

        $emp = Employee::create([
            'company_id' => $company->id,
            'employee_code' => 'RM-1',
            'first_name' => 'Amina',
            'biometric_id' => '701',
            'shift_id' => $normalShift->id,
            'join_date' => '2026-01-01',
            'status' => 'active',
        ]);

        // During Ramadan: punches at 09:20 -> On time for Ramadan (09:30), NOT normal (10:00)
        RawAttendanceLog::create(['company_id' => $company->id, 'employee_id' => $emp->id, 'biometric_id' => '701', 'punched_at' => '2026-03-15 09:20:00', 'source' => 'device']);
        // After Ramadan: punches at 09:50 -> On time for Normal (10:00)
        RawAttendanceLog::create(['company_id' => $company->id, 'employee_id' => $emp->id, 'biometric_id' => '701', 'punched_at' => '2026-04-02 09:50:00', 'source' => 'device']);

        $processor = app(AttendanceProcessorService::class);
        $processor->processDate($company, '2026-03-15');
        $processor->processDate($company, '2026-04-02');

        $during = DailyAttendance::where('employee_id', $emp->id)->whereDate('attendance_date', '2026-03-15')->firstOrFail();
        $after = DailyAttendance::where('employee_id', $emp->id)->whereDate('attendance_date', '2026-04-02')->firstOrFail();

        $this->assertEquals($ramadanShift->id, $during->shift_id);
        $this->assertEquals($normalShift->id, $after->shift_id);
    }

    public function test_shift_schedule_and_shift_group_sync(): void
    {
        $company = Company::create(['name' => 'Garments Schedule Co', 'code' => 'GS-01', 'industry_type' => Company::INDUSTRY_GARMENTS]);
        $perms = collect(['org.manage', 'attendance.view'])->map(fn ($n) => Permission::firstOrCreate(['name' => $n, 'guard_name' => 'web']));
        app(CompanyPermissionService::class)->syncCompanyPermissions($company, $perms->pluck('id')->all());
        $role = Role::create(['company_id' => $company->id, 'name' => 'Admin', 'guard_name' => 'web']);
        $role->syncPermissions($perms->pluck('id')->all());
        $user = User::factory()->create(['company_id' => $company->id, 'is_active' => true]);
        $user->assignRole($role);

        // 1. Create a Shift Schedule with Garments OT & Off Days
        $this->actingAs($user)
            ->post(route('shift-schedules.store'), [
                'name' => 'General Schedule',
                'in_start' => '07:00',
                'in_time' => '08:00',
                'late_start' => '08:15',
                'in_end' => '11:00',
                'out_start' => '16:30',
                'out_time' => '17:00',
                'out_end' => '23:59',
                'ot_start' => '17:00',
                'ot_minute' => 30,
                'lunch_start' => '13:00',
                'lunch_minute' => 60,
                'off_days' => ['Fri'],
            ])
            ->assertRedirect(route('shifts.index', ['tab' => 'tabSchedules']));

        $schedule = ShiftSchedule::where('company_id', $company->id)->firstOrFail();

        // 2. Create a Shift Group linked to that Schedule
        $this->actingAs($user)
            ->post(route('shifts.store'), [
                'name' => 'General Shift',
                'shift_schedule_id' => $schedule->id,
                'is_default' => 1,
            ])
            ->assertRedirect(route('shifts.index'));

        $shift = Shift::where('company_id', $company->id)->where('name', 'General Shift')->firstOrFail();
        $this->assertEquals($schedule->id, $shift->shift_schedule_id);
        $this->assertEquals('08:00', substr($shift->start_time, 0, 5));
        $this->assertEquals(['Fri'], $shift->off_days);

        // 3. Updating Schedule automatically syncs to linked Shift Group
        $this->actingAs($user)
            ->put(route('shift-schedules.update', $schedule), [
                'name' => 'Ramadan Schedule',
                'in_start' => '07:00',
                'in_time' => '08:30',
                'late_start' => '08:45',
                'in_end' => '11:00',
                'out_start' => '15:30',
                'out_time' => '16:00',
                'out_end' => '23:59',
                'off_days' => ['Fri'],
            ])
            ->assertRedirect(route('shifts.index', ['tab' => 'tabSchedules']));

        $shift->refresh();
        $this->assertEquals('08:30', substr($shift->start_time, 0, 5));
        $this->assertEquals('16:00', substr($shift->end_time, 0, 5));

        // 4. Shifts page renders cleanly with all tabs
        $this->actingAs($user)
            ->get(route('shifts.index'))
            ->assertOk()
            ->assertSee('Shift Management')
            ->assertSee('Shift Schedule')
            ->assertSee('Shift Change')
            ->assertSee('Roster Shift');

        // 5. Employee-level weekly_off_day controls weekend during attendance processing
        $monOffEmp = Employee::create([
            'company_id' => $company->id,
            'employee_code' => 'OFF-MON',
            'first_name' => 'Rahim',
            'shift_id' => $shift->id,
            'weekly_off_day' => 'Mon',
            'join_date' => '2026-01-01',
            'status' => 'active',
        ]);
        $friOffEmp = Employee::create([
            'company_id' => $company->id,
            'employee_code' => 'OFF-FRI',
            'first_name' => 'Karim',
            'shift_id' => $shift->id,
            'weekly_off_day' => 'Fri',
            'join_date' => '2026-01-01',
            'status' => 'active',
        ]);

        // 2026-12-14 is Monday
        app(AttendanceProcessorService::class)->processDate($company, '2026-12-14');
        $this->assertEquals('weekend', DailyAttendance::where('employee_id', $monOffEmp->id)->whereDate('attendance_date', '2026-12-14')->firstOrFail()->status);
        $this->assertEquals('absent', DailyAttendance::where('employee_id', $friOffEmp->id)->whereDate('attendance_date', '2026-12-14')->firstOrFail()->status);

        // 6. Single Employee Shift Change via POST /rosters (without date range)
        $newShift = Shift::create(['company_id' => $company->id, 'name' => 'Morning Shift', 'shift_schedule_id' => $schedule->id, 'start_time' => '06:00', 'end_time' => '14:00']);
        $this->actingAs($user)
            ->post(route('rosters.store'), [
                'shift_id' => $newShift->id,
                'employee_id' => $friOffEmp->id,
                'weekly_off_day' => 'Sun',
                'set_as_default_shift' => 1,
            ])
            ->assertRedirect(route('shifts.index', ['tab' => 'tabRoster']))
            ->assertSessionHas('success');

        $friOffEmp->refresh();
        $this->assertEquals($newShift->id, $friOffEmp->shift_id);
        $this->assertEquals('Sun', $friOffEmp->weekly_off_day);

        // 7. Day Replace (General Duty): Friday 2026-12-18 worked as General Duty in exchange for Wednesday 2026-12-23 off
        \App\Models\DayReplacement::create([
            'company_id' => $company->id,
            'working_date' => '2026-12-18', // Friday
            'off_date' => '2026-12-23',     // Wednesday
            'reason' => 'Eid General Duty',
        ]);
        app(AttendanceProcessorService::class)->processDate($company, '2026-12-18');
        app(AttendanceProcessorService::class)->processDate($company, '2026-12-23');
        $this->assertEquals('absent', DailyAttendance::where('employee_id', $monOffEmp->id)->whereDate('attendance_date', '2026-12-18')->firstOrFail()->status);
        $this->assertEquals('holiday', DailyAttendance::where('employee_id', $monOffEmp->id)->whereDate('attendance_date', '2026-12-23')->firstOrFail()->status);
    }

    public function test_cross_year_leave_splits_balance_by_calendar_year(): void
    {
        $company = Company::create(['name' => 'Cross Year Co', 'code' => 'CY-01', 'industry_type' => Company::INDUSTRY_GARMENTS]);
        $perms = collect(['leave.view', 'leave.apply', 'leave.manual', 'leave.approve'])->map(fn ($n) => Permission::firstOrCreate(['name' => $n, 'guard_name' => 'web']));
        app(CompanyPermissionService::class)->syncCompanyPermissions($company, $perms->pluck('id')->all());
        $role = Role::create(['company_id' => $company->id, 'name' => 'Admin', 'guard_name' => 'web']);
        $role->syncPermissions($perms->pluck('id')->all());
        $user = User::factory()->create(['company_id' => $company->id, 'is_active' => true]);
        $user->assignRole($role);

        $emp = Employee::create([
            'company_id' => $company->id,
            'employee_code' => 'CY-EMP-1',
            'first_name' => 'Farhana',
            'join_date' => '2025-01-01',
            'status' => 'active',
        ]);

        $cl = \App\Models\LeaveType::create([
            'company_id' => $company->id,
            'name' => 'Casual',
            'code' => 'cl',
            'annual_days' => 10,
            'is_paid' => true,
        ]);

        // 2026-12-31 to 2027-01-04 = 5 days total (1 day in 2026, 4 days in 2027)
        $this->actingAs($user)
            ->post(route('leave.apply'), [
                'employee_id' => $emp->id,
                'leave_type_id' => $cl->id,
                'from_date' => '2026-12-31',
                'to_date' => '2027-01-04',
                'is_manual_entry' => 1,
            ])
            ->assertRedirect(route('leave.index', ['employee_id' => $emp->id]))
            ->assertSessionHas('success');

        $bal2026 = \App\Models\LeaveBalance::where('employee_id', $emp->id)->where('leave_type_id', $cl->id)->where('year', 2026)->firstOrFail();
        $bal2027 = \App\Models\LeaveBalance::where('employee_id', $emp->id)->where('leave_type_id', $cl->id)->where('year', 2027)->firstOrFail();

        $this->assertEquals(1.0, (float) $bal2026->used_days);
        $this->assertEquals(4.0, (float) $bal2027->used_days);

        // Deleting the cross-year entry restores both 2026 and 2027 balances to 0
        $app = \App\Models\LeaveApplication::where('employee_id', $emp->id)->firstOrFail();
        $this->actingAs($user)
            ->delete(route('leave.destroy', $app))
            ->assertRedirect(route('leave.index', ['employee_id' => $emp->id]));

        $this->assertEquals(0.0, (float) $bal2026->fresh()->used_days);
        $this->assertEquals(0.0, (float) $bal2027->fresh()->used_days);
    }

    public function test_garments_maternity_calculation_leave_sync_and_print(): void
    {
        $company = Company::create(['name' => 'Garments Mat Co', 'code' => 'GM-01', 'industry_type' => Company::INDUSTRY_GARMENTS]);
        $perms = collect(['maternity.manage', 'leave.view'])->map(fn ($n) => Permission::firstOrCreate(['name' => $n, 'guard_name' => 'web']));
        app(CompanyPermissionService::class)->syncCompanyPermissions($company, $perms->pluck('id')->all());
        $role = Role::create(['company_id' => $company->id, 'name' => 'Admin', 'guard_name' => 'web']);
        $role->syncPermissions($perms->pluck('id')->all());
        $user = User::factory()->create(['company_id' => $company->id, 'is_active' => true]);
        $user->assignRole($role);

        $emp = Employee::create([
            'company_id' => $company->id,
            'employee_code' => 'MAT-01',
            'first_name' => 'Farhana',
            'gender' => 'female',
            'marital_status' => 'married',
            'gross_salary' => 15000,
            'weekly_off_day' => 'Fri',
            'join_date' => '2025-01-01',
            'status' => 'active',
        ]);

        $ml = \App\Models\LeaveType::create([
            'company_id' => $company->id,
            'name' => 'Maternity Leave',
            'code' => 'ml',
            'annual_days' => 112,
            'is_paid' => true,
        ]);

        // 1. Auto-calculate from probable delivery date 2026-07-01
        $calc = $this->actingAs($user)
            ->getJson(route('maternity.calculate', [
                'employee_id' => $emp->id,
                'expected_delivery_date' => '2026-07-01',
            ]))
            ->assertOk()
            ->json();

        $this->assertEquals(112, $calc['lv_ml']);
        $this->assertEquals(56, $calc['half_ml']);
        $this->assertEquals('2026-05-07', $calc['leave_start_date']);
        $this->assertEquals('2026-08-26', $calc['leave_end_date']);
        $this->assertEquals(28000.0, (float) $calc['first_installment_amount']);

        // 2. Save maternity entry -> auto-creates approved ML LeaveApplication & updates LeaveBalance
        $this->actingAs($user)
            ->post(route('maternity.store'), [
                'employee_id' => $emp->id,
                'inform_date' => '2026-05-01',
                'expected_delivery_date' => '2026-07-01',
                'leave_start_date' => $calc['leave_start_date'],
                'leave_end_date' => $calc['leave_end_date'],
                'first_installment_date' => $calc['first_installment_date'],
                'second_installment_date' => $calc['second_installment_date'],
                'pay_day' => $calc['half_ml'],
                'total_pay_day' => $calc['lv_ml'],
                'prev_month_salary' => 15000,
                'attn_bonus' => 0,
                'first_installment_amount' => $calc['first_installment_amount'],
                'second_installment_amount' => $calc['second_installment_amount'],
            ])
            ->assertRedirect(route('maternity.index'))
            ->assertSessionHas('success');

        $mat = \App\Models\MaternityRecord::where('employee_id', $emp->id)->firstOrFail();
        $this->assertNotNull($mat->leave_application_id);
        $bal = \App\Models\LeaveBalance::where('employee_id', $emp->id)->where('leave_type_id', $ml->id)->where('year', 2026)->firstOrFail();
        $this->assertEquals(112.0, (float) $bal->used_days);

        // 3. Printable 1st & 2nd Installment vouchers
        $this->actingAs($user)->get(route('maternity.print', [$mat, 1]))->assertOk()->assertSee('1ST INSTALLMENT');
        $this->actingAs($user)->get(route('maternity.print', [$mat, 2]))->assertOk()->assertSee('2ND INSTALLMENT');

        // 4. Delete maternity record -> deletes linked ML leave & restores balance
        $this->actingAs($user)
            ->delete(route('maternity.destroy', $mat))
            ->assertRedirect(route('maternity.index'));

        $this->assertEquals(0.0, (float) $bal->fresh()->used_days);
        $this->assertDatabaseMissing('leave_applications', ['id' => $mat->leave_application_id]);
    }
}
