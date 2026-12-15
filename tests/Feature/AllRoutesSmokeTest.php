<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use Database\Seeders\CompanySeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AllRoutesSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_web_pages_render_without_errors_across_all_industries(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->seed(CompanySeeder::class);

        $admin = User::where('email', 'admin@hrm.test')->firstOrFail();
        $garments = Company::where('code', 'GAR-01')->firstOrFail();

        $employee = Employee::create([
            'company_id' => $garments->id,
            'employee_code' => 'SMK-01',
            'first_name' => 'Smoke',
            'last_name' => 'Tester',
            'join_date' => '2026-01-01',
            'gross_salary' => 15000,
            'status' => 'active',
        ]);

        $routes = [
            route('dashboard'),
            route('profile.edit'),
            route('companies.index'),
            route('companies.permissions', $garments),
            route('roles.index'),
            route('users.index'),
            route('theme.edit'),
            route('audit.index'),
            route('employee-form-config.index'),
            route('org.index'),
            route('org.chart'),
            route('employees.index'),
            route('employees.create'),
            route('employees.show', $employee),
            route('employees.edit', $employee),
            route('employees.id-card', $employee),
            route('shifts.index'),
            route('attendance.index'),
            route('attendance.job-card'),
            route('leave.index'),
            route('maternity.index'),
            route('movement.index'),
            route('payroll.index'),
            route('payroll.settings'),
            route('payroll.production'),
            route('payroll.festival-bonus'),
            route('payroll.bank-advice'),
            route('loans.index'),
            route('pf.index'),
            route('welfare.index'),
            route('ops.lunch'),
            route('ops.snacks'),
            route('ops.meeting-rooms'),
            route('ops.store'),
            route('ops.assets'),
            route('ops.requisitions'),
            route('talent.kpi'),
            route('talent.recruitment'),
            route('comms.notices'),
            route('comms.calendar'),
            route('comms.tickets'),
            route('reports.index'),
        ];

        foreach ($routes as $url) {
            $this->actingAs($admin)
                ->get($url)
                ->assertStatus(200);
        }
    }
}
