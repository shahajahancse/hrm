<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Employee;
use App\Models\LeaveType;
use App\Models\User;
use App\Services\CompanyPermissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class Phase5ApiAndReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_mobile_sanctum_api_login_gps_punch_leave_and_reports_export(): void
    {
        $company = Company::create(['name' => 'Mobile Corp', 'code' => 'MC-01', 'industry_type' => Company::INDUSTRY_CORPORATE]);
        $perm = Permission::firstOrCreate(['name' => 'reports.view', 'guard_name' => 'web']);
        app(CompanyPermissionService::class)->syncCompanyPermissions($company, [$perm->id]);

        $role = Role::create(['company_id' => $company->id, 'name' => 'Staff', 'guard_name' => 'web']);
        $role->syncPermissions([$perm->id]);

        $user = User::factory()->create([
            'company_id' => $company->id,
            'employee_code' => 'M-101',
            'email' => 'mobile@test.com',
            'password' => Hash::make('secret123'),
            'is_active' => true,
        ]);
        $user->assignRole($role);

        $emp = Employee::create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'employee_code' => 'M-101',
            'first_name' => 'Farhan',
            'join_date' => '2026-01-01',
            'status' => 'active',
        ]);

        // 1. Mobile API Login
        $loginRes = $this->postJson('/api/v1/login', [
            'email' => 'mobile@test.com',
            'password' => 'secret123',
        ])->assertStatus(200)->assertJsonStructure(['token', 'user']);

        $token = $loginRes->json('token');

        // 2. Remote GPS Punch
        $this->withToken($token)->postJson('/api/v1/attendance/punch', [
            'latitude' => 23.8103,
            'longitude' => 90.4125,
        ])->assertStatus(201);

        $this->assertDatabaseHas('raw_attendance_logs', [
            'employee_id' => $emp->id,
            'source' => 'remote_gps',
        ]);

        // 3. Apply Leave via API
        $lt = LeaveType::create(['company_id' => $company->id, 'name' => 'Casual', 'code' => 'CL', 'annual_days' => 10]);
        $this->withToken($token)->postJson('/api/v1/leave/apply', [
            'leave_type_id' => $lt->id,
            'from_date' => '2026-12-20',
            'to_date' => '2026-12-21',
            'reason' => 'Family work',
        ])->assertStatus(201);

        // 4. Mobile Dashboard, Notices, Holidays & Lunch Request
        $this->withToken($token)->getJson('/api/v1/dashboard')->assertStatus(200)->assertJsonStructure(['notices', 'upcoming_holidays']);
        $this->withToken($token)->postJson('/api/v1/lunch/request', [
            'request_date' => '2026-12-22',
            'request_type' => 'off',
        ])->assertStatus(201);

        // 5. Dynamic Report Export
        $this->actingAs($user)
            ->get(route('reports.attendance', ['date' => '2026-12-14']))
            ->assertStatus(200)
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }
}
