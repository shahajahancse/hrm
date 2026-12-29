<?php

namespace App\Services;

use App\Models\Company;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleTemplateService
{
    public function __construct(private readonly CompanyPermissionService $permissionService) {}

    /**
     * All platform permissions grouped by domain.
     *
     * @return array<int, string>
     */
    public static function allPermissions(): array
    {
        return [
            // Platform (Super Admin only)
            'companies.view', 'companies.manage',

            // Access & Settings
            'roles.manage', 'users.manage', 'settings.manage',

            // Organization & Employee
            'org.view', 'org.manage',
            'employees.view', 'employees.create', 'employees.edit', 'employees.delete',
            'docs.submission',

            // Attendance, Leave & Modes
            'attendance.view', 'attendance.process', 'attendance.import', 'attendance.manual',
            'leave.view', 'leave.apply', 'leave.approve', 'leave.manual',
            'maternity.manage', 'movement.manage',

            // Garments OT / Compliance Report Modes
            'mode.actual', 'mode.7pm', 'mode.9pm', 'mode.10pm', 'mode.12am', 'mode.all',

            // Payroll, Accounts, Loans & PF
            'payroll.view', 'payroll.process', 'payroll.compliance',
            'accounts.view', 'accounts.manage',
            'loans.view', 'loans.manage', 'loans.bulk_advance', 'loans.approve',
            'pf.view', 'pf.manage',

            // Bank Welfare & Discipline
            'welfare.view', 'welfare.manage', 'discipline.manage',

            // Corporate Facility, Store, Assets, Requisitions & Talent
            'lunch.manage', 'snacks.manage', 'store.view', 'store.manage', 'assets.manage',
            'requisition.view', 'requisition.approve',
            'kpi.manage', 'recruitment.manage', 'reports.view',
        ];
    }

    /**
     * Seed default licensed permissions and industry-specific role templates for a company.
     */
    public function seedForCompany(Company $company): void
    {
        $clientPermNames = $this->defaultPermissionsForIndustry($company->industry_type);

        $permMap = Permission::whereIn('name', $clientPermNames)->pluck('id', 'name');
        $this->permissionService->syncCompanyPermissions($company, $permMap->values()->all());

        $templates = $this->templatesForIndustry($company->industry_type, $clientPermNames);

        foreach ($templates as $roleName => $permNames) {
            $role = Role::firstOrCreate([
                'company_id' => $company->id,
                'name' => $roleName,
                'guard_name' => 'web',
            ]);

            $ids = collect($permNames)->map(fn ($n) => $permMap[$n] ?? null)->filter()->values()->all();
            $role->syncPermissions($ids);
        }
    }

    /**
     * Clean, non-cluttered default permissions per industry (Super Admin can still toggle any permission).
     *
     * @return array<int, string>
     */
    public function defaultPermissionsForIndustry(string $industryType): array
    {
        $core = [
            'roles.manage', 'users.manage', 'settings.manage',
            'org.view', 'org.manage',
            'employees.view', 'employees.create', 'employees.edit', 'employees.delete', 'docs.submission',
            'attendance.view', 'attendance.process', 'attendance.import', 'attendance.manual',
            'leave.view', 'leave.apply', 'leave.approve', 'leave.manual', 'movement.manage',
            'payroll.view', 'payroll.process', 'loans.view', 'loans.manage', 'loans.approve',
            'pf.view', 'pf.manage', 'store.view', 'store.manage', 'reports.view',
        ];

        return match ($industryType) {
            Company::INDUSTRY_GARMENTS => array_values(array_unique(array_merge($core, [
                'maternity.manage', 'payroll.compliance', 'loans.bulk_advance',
                'mode.actual', 'mode.7pm', 'mode.9pm', 'mode.10pm', 'mode.12am', 'mode.all',
                'lunch.manage', 'snacks.manage',
            ]))),
            Company::INDUSTRY_BANK => array_values(array_unique(array_merge($core, [
                'accounts.view', 'accounts.manage',
                'welfare.view', 'welfare.manage', 'discipline.manage',
                'kpi.manage', 'recruitment.manage',
            ]))),
            Company::INDUSTRY_CORPORATE => array_values(array_unique(array_merge($core, [
                'accounts.view', 'accounts.manage',
                'lunch.manage', 'snacks.manage', 'assets.manage', 'requisition.view', 'requisition.approve',
                'kpi.manage', 'recruitment.manage',
            ]))),
            default => array_values(array_diff(
                self::allPermissions(),
                ['companies.view', 'companies.manage']
            )),
        };
    }

    /**
     * @param  array<int, string>  $allClientPerms
     * @return array<string, array<int, string>>
     */
    private function templatesForIndustry(string $industryType, array $allClientPerms): array
    {
        $commonEmployee = ['attendance.view', 'leave.view', 'leave.apply', 'payroll.view', 'requisition.view'];

        return match ($industryType) {
            Company::INDUSTRY_GARMENTS => [
                'Company Admin' => $allClientPerms,
                'HR Officer' => ['org.view', 'employees.view', 'employees.create', 'employees.edit', 'docs.submission', 'attendance.view', 'attendance.manual', 'leave.view', 'leave.manual', 'leave.approve', 'maternity.manage', 'reports.view'],
                'Payroll Officer' => ['employees.view', 'attendance.view', 'payroll.view', 'payroll.process', 'payroll.compliance', 'loans.view', 'loans.manage', 'loans.bulk_advance', 'pf.view', 'pf.manage', 'mode.all', 'reports.view'],
                'All Mode User' => ['employees.view', 'attendance.view', 'payroll.view', 'payroll.compliance', 'mode.all', 'mode.actual', 'mode.7pm', 'mode.9pm', 'mode.10pm', 'mode.12am', 'reports.view'],
                'Actual Mode User' => ['employees.view', 'attendance.view', 'payroll.view', 'mode.actual', 'reports.view'],
                '7PM Compliance User' => ['employees.view', 'attendance.view', 'payroll.compliance', 'mode.7pm', 'reports.view'],
                '9PM Mode User' => ['employees.view', 'attendance.view', 'payroll.compliance', 'mode.9pm', 'reports.view'],
                '10PM Mode User' => ['employees.view', 'attendance.view', 'payroll.compliance', 'mode.10pm', 'reports.view'],
                '12AM Mode User' => ['employees.view', 'attendance.view', 'payroll.compliance', 'mode.12am', 'reports.view'],
                'Store Keeper' => ['store.view', 'store.manage', 'assets.manage', 'requisition.view', 'reports.view'],
                'Employee' => $commonEmployee,
            ],
            Company::INDUSTRY_BANK => [
                'Company Admin' => $allClientPerms,
                'HR' => ['org.view', 'org.manage', 'employees.view', 'employees.create', 'employees.edit', 'docs.submission', 'attendance.view', 'leave.view', 'leave.approve', 'welfare.view', 'welfare.manage', 'discipline.manage', 'kpi.manage', 'recruitment.manage', 'reports.view'],
                'Accounts' => ['employees.view', 'payroll.view', 'payroll.process', 'accounts.view', 'accounts.manage', 'loans.view', 'loans.manage', 'pf.view', 'pf.manage', 'reports.view'],
                'Finance' => ['employees.view', 'payroll.view', 'accounts.view', 'accounts.manage', 'loans.view', 'loans.approve', 'pf.view', 'reports.view'],
                'DG / Executive' => ['org.view', 'employees.view', 'attendance.view', 'leave.view', 'leave.approve', 'payroll.view', 'accounts.view', 'welfare.view', 'loans.approve', 'kpi.manage', 'reports.view'],
                'Store Keeper' => ['store.view', 'store.manage', 'assets.manage', 'requisition.view', 'reports.view'],
                'Employee' => $commonEmployee,
            ],
            default => [
                'Company Admin' => $allClientPerms,
                'Admin' => ['org.view', 'org.manage', 'users.manage', 'employees.view', 'lunch.manage', 'store.view', 'store.manage', 'assets.manage', 'requisition.approve', 'reports.view'],
                'HR' => ['org.view', 'employees.view', 'employees.create', 'employees.edit', 'docs.submission', 'attendance.view', 'attendance.manual', 'leave.view', 'leave.approve', 'kpi.manage', 'recruitment.manage', 'reports.view'],
                'Accounts' => ['employees.view', 'payroll.view', 'payroll.process', 'accounts.view', 'accounts.manage', 'loans.view', 'loans.manage', 'pf.view', 'requisition.approve', 'reports.view'],
                'Store Keeper' => ['store.view', 'store.manage', 'assets.manage', 'requisition.view', 'reports.view'],
                'Doc Submission' => ['employees.view', 'docs.submission', 'reports.view'],
                'Employee' => $commonEmployee,
            ],
        };
    }
}
