<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\User;
use App\Services\CompanyPermissionService;
use App\Services\EmployeeFormConfigService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class Phase1OrgAndEmployeeTest extends TestCase
{
    use RefreshDatabase;

    public function test_org_hierarchy_and_chart_work_for_licensed_user(): void
    {
        $company = Company::create([
            'name' => 'Apex Garments',
            'code' => 'APX-01',
            'industry_type' => Company::INDUSTRY_GARMENTS,
        ]);

        $perms = collect(['org.view', 'org.manage'])->map(
            fn ($name) => Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web'])
        );

        app(CompanyPermissionService::class)->syncCompanyPermissions($company, $perms->pluck('id')->all());

        $role = Role::create(['company_id' => $company->id, 'name' => 'HR Admin', 'guard_name' => 'web']);
        $role->syncPermissions($perms->pluck('id')->all());

        $user = User::factory()->create(['company_id' => $company->id, 'is_active' => true]);
        $user->assignRole($role);

        $this->actingAs($user)
            ->post(route('org.store', 'departments'), ['name' => 'Sewing', 'code' => 'SEW'])
            ->assertRedirect(route('org.index', ['tab' => 'departments']));

        $this->assertDatabaseHas('departments', ['company_id' => $company->id, 'name' => 'Sewing']);

        $this->actingAs($user)
            ->get(route('org.chart'))
            ->assertStatus(200)
            ->assertSee('Sewing');
    }

    public function test_dynamic_employee_form_validates_only_visible_fields_and_lifecycle_updates_profile(): void
    {
        $company = Company::create([
            'name' => 'Metro Bank',
            'code' => 'MTB-01',
            'industry_type' => Company::INDUSTRY_BANK,
        ]);

        $perms = collect(['employees.view', 'employees.create', 'employees.edit', 'payroll.view'])->map(
            fn ($name) => Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web'])
        );

        app(CompanyPermissionService::class)->syncCompanyPermissions($company, $perms->pluck('id')->all());
        $role = Role::create(['company_id' => $company->id, 'name' => 'HR Officer', 'guard_name' => 'web']);
        $role->syncPermissions($perms->pluck('id')->all());

        $user = User::factory()->create(['company_id' => $company->id, 'is_active' => true]);
        $user->assignRole($role);

        // Ensure field configs are initialized (phone is required by default for bank)
        app(EmployeeFormConfigService::class)->configsForCompany($company);

        $dept = Department::create(['company_id' => $company->id, 'name' => 'Credit']);
        $desig1 = Designation::create(['company_id' => $company->id, 'name' => 'Officer']);
        $desig2 = Designation::create(['company_id' => $company->id, 'name' => 'Senior Officer']);

        // Missing required phone should fail
        $this->actingAs($user)
            ->post(route('employees.store'), [
                'employee_code' => 'EMP-100',
                'first_name' => 'Tariq',
                'department_id' => $dept->id,
                'designation_id' => $desig1->id,
                'join_date' => '2026-01-01',
                'employment_type' => 'permanent',
                'status' => 'active',
            ])
            ->assertSessionHasErrors('phone');

        // With phone, creation succeeds
        $this->actingAs($user)
            ->post(route('employees.store'), [
                'employee_code' => 'EMP-100',
                'first_name' => 'Tariq',
                'phone' => '01700000000',
                'department_id' => $dept->id,
                'designation_id' => $desig1->id,
                'join_date' => '2026-01-01',
                'employment_type' => 'permanent',
                'status' => 'active',
                'gross_salary' => 50000,
            ])
            ->assertRedirect();

        $employee = Employee::where('employee_code', 'EMP-100')->firstOrFail();

        // Increment updates gross_salary
        $this->actingAs($user)
            ->post(route('employees.lifecycle.store', [$employee, 'increment']), [
                'increment_amount' => 5000,
                'effective_date' => '2026-06-01',
            ])
            ->assertRedirect();

        $this->assertEquals(55000.00, (float) $employee->fresh()->gross_salary);

        // Promotion updates designation_id
        $this->actingAs($user)
            ->post(route('employees.lifecycle.store', [$employee, 'promotion']), [
                'to_designation_id' => $desig2->id,
                'effective_date' => '2026-06-01',
            ])
            ->assertRedirect();

        $this->assertEquals($desig2->id, $employee->fresh()->designation_id);

        // ID Card renders
        $this->actingAs($user)
            ->get(route('employees.id-card', $employee))
            ->assertStatus(200)
            ->assertSee('EMP-100');
    }
}
