<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use App\Services\CompanyPermissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AccessLayerSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_super_admin_cannot_switch_company_or_access_other_company_records(): void
    {
        $companyA = Company::create(['name' => 'Company A', 'code' => 'CA-1', 'industry_type' => Company::INDUSTRY_CORPORATE]);
        $companyB = Company::create(['name' => 'Company B', 'code' => 'CB-1', 'industry_type' => Company::INDUSTRY_BANK]);

        $perms = collect(['employees.view', 'employees.create'])->map(
            fn ($name) => Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web'])
        );

        $service = app(CompanyPermissionService::class);
        $service->syncCompanyPermissions($companyA, $perms->pluck('id')->all());
        $service->syncCompanyPermissions($companyB, $perms->pluck('id')->all());

        $roleA = Role::create(['company_id' => $companyA->id, 'name' => 'HR A', 'guard_name' => 'web']);
        $roleA->syncPermissions($perms->pluck('id')->all());

        $userA = User::factory()->create(['company_id' => $companyA->id, 'is_active' => true]);
        $userA->assignRole($roleA);

        $deptB = Department::create(['company_id' => $companyB->id, 'name' => 'Dept B']);
        $empB = Employee::create([
            'company_id' => $companyB->id,
            'employee_code' => 'B-001',
            'first_name' => 'Bob',
            'department_id' => $deptB->id,
            'join_date' => '2026-01-01',
            'employment_type' => 'permanent',
            'status' => 'active',
        ]);

        // Non-Super Admin cannot switch company context
        $this->actingAs($userA)
            ->post(route('company.switch'), ['company_id' => $companyB->id])
            ->assertStatus(403);

        // User A cannot view Employee of Company B
        $this->actingAs($userA)
            ->get(route('employees.show', $empB))
            ->assertStatus(403);

        // User A cannot create Employee in Company A using Company B's department_id
        $this->actingAs($userA)
            ->post(route('employees.store'), [
                'employee_code' => 'A-001',
                'first_name' => 'Alice',
                'department_id' => $deptB->id,
                'join_date' => '2026-01-01',
                'employment_type' => 'permanent',
                'status' => 'active',
            ])
            ->assertSessionHasErrors('department_id');
    }
}
