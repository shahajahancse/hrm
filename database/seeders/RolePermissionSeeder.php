<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'companies.view', 'companies.manage',
            'roles.manage', 'users.manage',
            'org.view', 'org.manage',
            'employees.view', 'employees.create', 'employees.edit', 'employees.delete',
            'attendance.view', 'attendance.process', 'attendance.import',
            'leave.view', 'leave.apply', 'leave.approve',
            'payroll.view', 'payroll.process', 'payroll.compliance',
            'loans.view', 'loans.manage', 'loans.approve',
            'pf.view', 'pf.manage',
            'reports.view', 'settings.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $superAdmin = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web', 'company_id' => null]);
        $superAdmin->syncPermissions(Permission::all());
    }
}
