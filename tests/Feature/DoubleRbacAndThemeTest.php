<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\ThemeSetting;
use App\Models\User;
use App\Services\CompanyPermissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DoubleRbacAndThemeTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_admin_cannot_assign_unlicensed_permission_to_role(): void
    {
        $company = Company::create([
            'name' => 'Alpha Garments',
            'code' => 'ALP-01',
            'industry_type' => Company::INDUSTRY_GARMENTS,
        ]);

        $rolesPerm = Permission::firstOrCreate(['name' => 'roles.manage', 'guard_name' => 'web']);
        $payrollPerm = Permission::firstOrCreate(['name' => 'payroll.process', 'guard_name' => 'web']);

        // Super Admin only licenses roles.manage, NOT payroll.process
        app(CompanyPermissionService::class)->syncCompanyPermissions($company, [$rolesPerm->id]);

        $adminRole = Role::create(['company_id' => $company->id, 'name' => 'Company Admin', 'guard_name' => 'web']);
        $adminRole->syncPermissions([$rolesPerm->id]);

        $companyAdmin = User::factory()->create(['company_id' => $company->id, 'is_active' => true]);
        $companyAdmin->assignRole($adminRole);

        // Attempting to create a role with unlicensed payroll.process must fail validation
        $this->actingAs($companyAdmin)
            ->post(route('roles.store'), [
                'name' => 'Payroll Officer',
                'permissions' => [$payrollPerm->id],
            ])
            ->assertSessionHasErrors('permissions.0');

        // Creating a role with licensed roles.manage succeeds
        $this->actingAs($companyAdmin)
            ->post(route('roles.store'), [
                'name' => 'HR Lead',
                'permissions' => [$rolesPerm->id],
            ])
            ->assertRedirect(route('roles.index'));

        $this->assertDatabaseHas('roles', ['company_id' => $company->id, 'name' => 'HR Lead']);
    }

    public function test_revoking_company_license_prunes_role_and_blocks_access(): void
    {
        $company = Company::create([
            'name' => 'Beta Bank',
            'code' => 'BET-01',
            'industry_type' => Company::INDUSTRY_BANK,
        ]);

        $settingsPerm = Permission::firstOrCreate(['name' => 'settings.manage', 'guard_name' => 'web']);
        $service = app(CompanyPermissionService::class);
        $service->syncCompanyPermissions($company, [$settingsPerm->id]);

        $role = Role::create(['company_id' => $company->id, 'name' => 'IT Admin', 'guard_name' => 'web']);
        $role->syncPermissions([$settingsPerm->id]);

        $user = User::factory()->create(['company_id' => $company->id, 'is_active' => true]);
        $user->assignRole($role);

        $this->actingAs($user)->get(route('theme.edit'))->assertStatus(200);

        // Super Admin revokes settings.manage from the company
        $service->syncCompanyPermissions($company, []);

        $this->actingAs($user)->get(route('theme.edit'))->assertStatus(403);
    }

    public function test_dynamic_theme_can_be_saved_per_company(): void
    {
        $company = Company::create([
            'name' => 'Gamma Corp',
            'code' => 'GAM-01',
            'industry_type' => Company::INDUSTRY_CORPORATE,
        ]);

        $settingsPerm = Permission::firstOrCreate(['name' => 'settings.manage', 'guard_name' => 'web']);
        app(CompanyPermissionService::class)->syncCompanyPermissions($company, [$settingsPerm->id]);

        $role = Role::create(['company_id' => $company->id, 'name' => 'Admin', 'guard_name' => 'web']);
        $role->syncPermissions([$settingsPerm->id]);

        $user = User::factory()->create(['company_id' => $company->id, 'is_active' => true]);
        $user->assignRole($role);

        $this->actingAs($user)
            ->put(route('theme.update'), [
                'app_title' => 'Gamma HRM',
                'primary_color' => '#0177bc',
                'sidebar_bg' => '#1a2226',
                'sidebar_text' => '#b8c7ce',
                'topbar_bg' => '#ffffff',
                'layout_mode' => 'expanded',
            ])
            ->assertRedirect(route('theme.edit'));

        $resolved = ThemeSetting::resolveFor($company->id);
        $this->assertEquals('Gamma HRM', $resolved->app_title);
        $this->assertEquals('#0177bc', $resolved->primary_color);
    }

    public function test_company_admin_can_grant_single_direct_permission_within_license_only(): void
    {
        $company = Company::create([
            'name' => 'Delta Textiles',
            'code' => 'DEL-01',
            'industry_type' => Company::INDUSTRY_GARMENTS,
        ]);

        $usersPerm = Permission::firstOrCreate(['name' => 'users.manage', 'guard_name' => 'web']);
        $settingsPerm = Permission::firstOrCreate(['name' => 'settings.manage', 'guard_name' => 'web']);
        $payrollPerm = Permission::firstOrCreate(['name' => 'payroll.process', 'guard_name' => 'web']);

        // Company is licensed for users.manage and settings.manage (NOT payroll.process)
        $service = app(CompanyPermissionService::class);
        $service->syncCompanyPermissions($company, [$usersPerm->id, $settingsPerm->id]);

        $adminRole = Role::create(['company_id' => $company->id, 'name' => 'Company Admin', 'guard_name' => 'web']);
        $adminRole->syncPermissions([$usersPerm->id]);

        $employeeRole = Role::create(['company_id' => $company->id, 'name' => 'Employee', 'guard_name' => 'web']);

        $companyAdmin = User::factory()->create(['company_id' => $company->id, 'is_active' => true]);
        $companyAdmin->assignRole($adminRole);

        $staff = User::factory()->create(['company_id' => $company->id, 'is_active' => true]);
        $staff->assignRole($employeeRole);

        // Staff cannot access theme.edit initially
        $this->actingAs($staff)->get(route('theme.edit'))->assertStatus(403);

        // Admin cannot grant unlicensed payroll.process directly
        $this->actingAs($companyAdmin)
            ->post(route('users.permissions.sync', $staff), [
                'permissions' => [$payrollPerm->id],
            ])
            ->assertSessionHasErrors('permissions.0');

        // Admin grants licensed settings.manage as a single direct permission
        $this->actingAs($companyAdmin)
            ->post(route('users.permissions.sync', $staff), [
                'permissions' => [$settingsPerm->id],
            ])
            ->assertRedirect(route('users.index'));

        $this->actingAs($staff->fresh())->get(route('theme.edit'))->assertStatus(200);

        // Revoking from company license also prunes direct user permission
        $service->syncCompanyPermissions($company, [$usersPerm->id]);
        $this->actingAs($staff->fresh())->get(route('theme.edit'))->assertStatus(403);
    }
}
