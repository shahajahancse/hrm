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

        $superAdmin = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        $superAdmin->syncPermissions(Permission::all());

        $hrAdmin = Role::firstOrCreate(['name' => 'HR Admin', 'guard_name' => 'web']);
        $hrAdmin->syncPermissions([
            'org.view', 'org.manage',
            'employees.view', 'employees.create', 'employees.edit',
            'attendance.view', 'attendance.process', 'attendance.import',
            'leave.view', 'leave.approve',
            'reports.view',
        ]);

        $payrollOfficer = Role::firstOrCreate(['name' => 'Payroll Officer', 'guard_name' => 'web']);
        $payrollOfficer->syncPermissions([
            'employees.view', 'attendance.view',
            'payroll.view', 'payroll.process', 'payroll.compliance',
            'loans.view', 'loans.manage',
            'pf.view', 'pf.manage',
            'reports.view',
        ]);

        Role::firstOrCreate(['name' => 'Department Head', 'guard_name' => 'web'])
            ->syncPermissions(['employees.view', 'attendance.view', 'leave.view', 'leave.approve']);

        Role::firstOrCreate(['name' => 'Employee', 'guard_name' => 'web'])
            ->syncPermissions(['attendance.view', 'leave.view', 'leave.apply', 'payroll.view']);
    }
}
