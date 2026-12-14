<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use App\Services\CompanyPermissionService;
use App\Services\RoleTemplateService;
use Database\Seeders\RolePermissionSeeder;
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

    public function test_industry_role_templates_seed_mode_and_domain_roles(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $garments = Company::create(['name' => 'Garments Co', 'code' => 'GC-1', 'industry_type' => Company::INDUSTRY_GARMENTS]);
        $bank = Company::create(['name' => 'Bank Co', 'code' => 'BC-1', 'industry_type' => Company::INDUSTRY_BANK]);
        $corp = Company::create(['name' => 'Corp Co', 'code' => 'CC-1', 'industry_type' => Company::INDUSTRY_CORPORATE]);

        $service = app(RoleTemplateService::class);
        $service->seedForCompany($garments);
        $service->seedForCompany($bank);
        $service->seedForCompany($corp);

        foreach (['Actual Mode User', '7PM Compliance User', '9PM Mode User', '10PM Mode User', '12AM Mode User', 'All Mode User', 'Store Keeper'] as $r) {
            $this->assertDatabaseHas('roles', ['company_id' => $garments->id, 'name' => $r]);
        }

        foreach (['HR', 'Accounts', 'Finance', 'DG / Executive', 'Store Keeper'] as $r) {
            $this->assertDatabaseHas('roles', ['company_id' => $bank->id, 'name' => $r]);
        }

        foreach (['Admin', 'HR', 'Accounts', 'Store Keeper', 'Doc Submission'] as $r) {
            $this->assertDatabaseHas('roles', ['company_id' => $corp->id, 'name' => $r]);
        }
    }
}
