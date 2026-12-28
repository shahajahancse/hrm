<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SmokeAllRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_core_and_module_get_routes_render_without_errors(): void
    {
        $company = Company::create([
            'name' => 'Smoke Garments Ltd.',
            'code' => 'SMK-01',
            'industry_type' => Company::INDUSTRY_GARMENTS,
            'is_active' => true,
        ]);

        $role = Role::create(['company_id' => $company->id, 'name' => 'Super Admin', 'guard_name' => 'web']);
        $user = User::factory()->create(['company_id' => $company->id, 'is_active' => true]);
        $user->assignRole($role);

        $emp = Employee::create([
            'company_id' => $company->id,
            'employee_code' => 'EMP-001',
            'first_name' => 'Test',
            'last_name' => 'User',
            'join_date' => '2026-01-01',
            'status' => 'active',
        ]);

        $routes = [
            '/dashboard',
            '/organization',
            '/organization/chart',
            '/employees',
            '/employees/create',
            "/employees/{$emp->id}",
            "/employees/{$emp->id}/edit",
            "/employees/{$emp->id}/id-card",
            "/employees/{$emp->id}/service-book",
            '/employees/search',
            '/employee-form-config',
            '/shifts',
            '/shifts/filter-employees',
            '/attendance',
            '/attendance/job-card',
            '/attendance/replace-duty',
            '/leave',
            '/leave/application-form',
            '/maternity',
            '/movement',
            '/payroll',
            '/payroll/bank-advice',
            '/payroll/festival-bonus',
            '/payroll/earn-leave',
            '/payroll/production',
            '/payroll/settings',
            '/loans',
            '/pf-gratuity',
            '/ops/store-assets',
            '/ops/requisitions',
            '/ops/lunch',
            '/ops/snacks',
            '/ops/meeting-rooms',
            '/welfare-discipline',
            '/talent',
            '/comms-calendar',
            '/reports',
            '/reports/view?report=daily_present_absent',
            '/reports/view?report=daily_attendance_summary',
            '/reports/view?report=daily_ot_costing',
            '/reports/view?report=ot_acknowledgement',
            '/users',
            '/roles',
            '/companies',
            '/theme',
            '/audit-logs',
            '/profile',
        ];

        $this->actingAs($user);
        foreach ($routes as $uri) {
            $res = $this->get($uri);
            $this->assertLessThan(400, $res->getStatusCode(), "Route failed: {$uri} with status {$res->getStatusCode()}");
        }
    }
}
