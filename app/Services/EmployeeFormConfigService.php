<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Employee;
use App\Models\EmployeeFieldConfig;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

class EmployeeFormConfigService
{
    public function __construct(private readonly CompanyPermissionService $permissionService) {}

    /**
     * Default configurable fields per industry profile.
     *
     * @return array<int, array<string, mixed>>
     */
    public function defaultFieldDefinitions(string $industryType): array
    {
        $isGarments = in_array($industryType, [Company::INDUSTRY_GARMENTS, Company::INDUSTRY_HYBRID], true);
        $isBank = in_array($industryType, [Company::INDUSTRY_BANK, Company::INDUSTRY_HYBRID], true);

        return [
            ['field_key' => 'last_name', 'label' => 'Last Name', 'tab_key' => 'basic', 'is_visible' => true, 'is_required' => false, 'sort_order' => 1],
            ['field_key' => 'email', 'label' => 'Email Address', 'tab_key' => 'basic', 'is_visible' => true, 'is_required' => false, 'sort_order' => 2],
            ['field_key' => 'phone', 'label' => 'Phone Number', 'tab_key' => 'basic', 'is_visible' => true, 'is_required' => true, 'sort_order' => 3],
            ['field_key' => 'gender', 'label' => 'Gender', 'tab_key' => 'basic', 'is_visible' => true, 'is_required' => false, 'sort_order' => 4],
            ['field_key' => 'date_of_birth', 'label' => 'Date of Birth', 'tab_key' => 'basic', 'is_visible' => true, 'is_required' => false, 'sort_order' => 5],
            ['field_key' => 'blood_group', 'label' => 'Blood Group', 'tab_key' => 'basic', 'is_visible' => true, 'is_required' => false, 'sort_order' => 6],
            ['field_key' => 'nid_no', 'label' => 'NID / National ID', 'tab_key' => 'basic', 'is_visible' => true, 'is_required' => false, 'sort_order' => 7],
            ['field_key' => 'present_address', 'label' => 'Present Address', 'tab_key' => 'basic', 'is_visible' => true, 'is_required' => false, 'sort_order' => 8],
            ['field_key' => 'permanent_address', 'label' => 'Permanent Address', 'tab_key' => 'basic', 'is_visible' => true, 'is_required' => false, 'sort_order' => 9],

            ['field_key' => 'unit_id', 'label' => 'Unit', 'tab_key' => 'org', 'is_visible' => $isGarments, 'is_required' => false, 'sort_order' => 10],
            ['field_key' => 'branch_id', 'label' => 'Branch', 'tab_key' => 'org', 'is_visible' => ! $isGarments || $industryType === Company::INDUSTRY_HYBRID, 'is_required' => false, 'sort_order' => 11],
            ['field_key' => 'section_id', 'label' => 'Section', 'tab_key' => 'org', 'is_visible' => $isGarments, 'is_required' => false, 'sort_order' => 12],
            ['field_key' => 'line_id', 'label' => 'Line', 'tab_key' => 'org', 'is_visible' => $isGarments, 'is_required' => false, 'sort_order' => 13],
            ['field_key' => 'salary_grade_id', 'label' => 'Salary Grade', 'tab_key' => 'org', 'is_visible' => true, 'is_required' => false, 'sort_order' => 14],
            ['field_key' => 'desk_no', 'label' => 'Desk No', 'tab_key' => 'org', 'is_visible' => ! $isGarments, 'is_required' => false, 'sort_order' => 15],

            ['field_key' => 'operation_id', 'label' => 'Operation', 'tab_key' => 'garments', 'is_visible' => $isGarments, 'is_required' => false, 'sort_order' => 20],
            ['field_key' => 'work_process_id', 'label' => 'Work Process', 'tab_key' => 'garments', 'is_visible' => $isGarments, 'is_required' => false, 'sort_order' => 21],
            ['field_key' => 'skill_id', 'label' => 'Skill', 'tab_key' => 'garments', 'is_visible' => $isGarments, 'is_required' => false, 'sort_order' => 22],
            ['field_key' => 'biometric_id', 'label' => 'Biometric / Card ID', 'tab_key' => 'org', 'is_visible' => true, 'is_required' => false, 'sort_order' => 24],

            ['field_key' => 'probation_end_date', 'label' => 'Probation End Date', 'tab_key' => 'basic', 'is_visible' => ! $isGarments, 'is_required' => false, 'sort_order' => 25],
            ['field_key' => 'confirmation_date', 'label' => 'Confirmation Date', 'tab_key' => 'basic', 'is_visible' => ! $isGarments, 'is_required' => false, 'sort_order' => 26],

            ['field_key' => 'basic_salary', 'label' => 'Basic Salary', 'tab_key' => 'payroll', 'is_visible' => true, 'is_required' => false, 'permission_name' => 'payroll.view', 'sort_order' => 30],
            ['field_key' => 'gross_salary', 'label' => 'Gross Salary (Actual)', 'tab_key' => 'payroll', 'is_visible' => true, 'is_required' => false, 'permission_name' => 'payroll.view', 'sort_order' => 31],
            ['field_key' => 'com_gross_salary', 'label' => 'Compliance Gross Salary', 'tab_key' => 'payroll', 'is_visible' => $isGarments, 'is_required' => false, 'permission_name' => 'payroll.compliance', 'sort_order' => 31],
            ['field_key' => 'tin_no', 'label' => 'TIN Number', 'tab_key' => 'payroll', 'is_visible' => ! $isGarments, 'is_required' => false, 'sort_order' => 32],
            ['field_key' => 'ot_eligible', 'label' => 'OT Eligible', 'tab_key' => 'payroll', 'is_visible' => $isGarments, 'is_required' => false, 'sort_order' => 33],
            ['field_key' => 'com_ot_eligible', 'label' => 'Compliance OT Eligible', 'tab_key' => 'payroll', 'is_visible' => $isGarments, 'is_required' => false, 'permission_name' => 'payroll.compliance', 'sort_order' => 34],
            ['field_key' => 'piece_rate_eligible', 'label' => 'Piece-Rate Eligible', 'tab_key' => 'payroll', 'is_visible' => $isGarments, 'is_required' => false, 'sort_order' => 35],
            ['field_key' => 'maternity_eligible', 'label' => 'Maternity Eligible', 'tab_key' => 'payroll', 'is_visible' => $isGarments, 'is_required' => false, 'sort_order' => 36],
            ['field_key' => 'is_pf_member', 'label' => 'Provident Fund Member', 'tab_key' => 'bank', 'is_visible' => true, 'is_required' => false, 'sort_order' => 37],
            ['field_key' => 'welfare_fund_deduction', 'label' => 'Welfare Fund Deduction', 'tab_key' => 'bank', 'is_visible' => $isBank, 'is_required' => false, 'sort_order' => 38],
            ['field_key' => 'ta_applicable', 'label' => 'TA Applicable', 'tab_key' => 'bank', 'is_visible' => $isBank, 'is_required' => false, 'sort_order' => 39],
        ];
    }

    /**
     * Ensure company has field configs seeded, and return them keyed by field_key.
     *
     * @return Collection<string, EmployeeFieldConfig>
     */
    public function configsForCompany(Company $company): Collection
    {
        $existing = EmployeeFieldConfig::where('company_id', $company->id)
            ->orderBy('sort_order')
            ->get();

        if ($existing->isEmpty()) {
            foreach ($this->defaultFieldDefinitions($company->industry_type) as $def) {
                EmployeeFieldConfig::create([
                    'company_id' => $company->id,
                    'field_key' => $def['field_key'],
                    'label' => $def['label'],
                    'tab_key' => $def['tab_key'],
                    'is_visible' => $def['is_visible'],
                    'is_required' => $def['is_required'],
                    'permission_name' => $def['permission_name'] ?? null,
                    'sort_order' => $def['sort_order'],
                ]);
            }

            $existing = EmployeeFieldConfig::where('company_id', $company->id)
                ->orderBy('sort_order')
                ->get();
        }

        return $existing->keyBy('field_key');
    }

    /**
     * Filter configs that are both visible for the company and allowed for the user.
     *
     * @return Collection<string, EmployeeFieldConfig>
     */
    public function visibleFieldsForUser(Company $company, User $user): Collection
    {
        return $this->configsForCompany($company)->filter(function (EmployeeFieldConfig $cfg) use ($company, $user) {
            if (! $cfg->is_visible) {
                return false;
            }

            if ($cfg->permission_name && ! $this->permissionService->userCan($user, $cfg->permission_name, $company)) {
                return false;
            }

            return true;
        });
    }

    /**
     * Build dynamic Laravel validation rules for visible fields only.
     *
     * @return array<string, mixed>
     */
    public function validationRules(Company $company, User $user, ?Employee $employee = null): array
    {
        $companyId = $company->id;

        $rules = [
            'employee_code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('employees', 'employee_code')
                    ->where('company_id', $companyId)
                    ->ignore($employee?->id),
            ],
            'first_name' => ['required', 'string', 'max:100'],
            'department_id' => ['nullable', Rule::exists('departments', 'id')->where('company_id', $companyId)],
            'designation_id' => ['nullable', Rule::exists('designations', 'id')->where('company_id', $companyId)],
            'shift_id' => ['nullable', Rule::exists('shifts', 'id')->where('company_id', $companyId)],
            'weekly_off_day' => ['nullable', 'in:Fri,Sat,Sun,Mon,Tue,Wed,Thu'],
            'join_date' => ['required', 'date'],
            'employment_type' => ['required', 'in:permanent,contractual,probation,daily'],
            'status' => ['required', 'in:active,inactive,resigned,terminated,left'],
        ];

        $visible = $this->visibleFieldsForUser($company, $user);

        $typeRules = [
            'email' => ['email', 'max:255'],
            'date_of_birth' => ['date'],
            'probation_end_date' => ['date'],
            'confirmation_date' => ['date'],
            'basic_salary' => ['numeric', 'min:0'],
            'gross_salary' => ['numeric', 'min:0'],
            'com_gross_salary' => ['numeric', 'min:0'],
            'welfare_fund_deduction' => ['numeric', 'min:0'],
            'ot_eligible' => ['boolean'],
            'com_ot_eligible' => ['boolean'],
            'piece_rate_eligible' => ['boolean'],
            'maternity_eligible' => ['boolean'],
            'is_pf_member' => ['boolean'],
            'ta_applicable' => ['boolean'],
            'unit_id' => [Rule::exists('units', 'id')->where('company_id', $companyId)],
            'branch_id' => [Rule::exists('branches', 'id')->where('company_id', $companyId)],
            'section_id' => [Rule::exists('sections', 'id')->where('company_id', $companyId)],
            'line_id' => [Rule::exists('lines', 'id')->where('company_id', $companyId)],
            'salary_grade_id' => [Rule::exists('salary_grades', 'id')->where('company_id', $companyId)],
            'operation_id' => [Rule::exists('operations', 'id')->where('company_id', $companyId)],
            'work_process_id' => [Rule::exists('work_processes', 'id')->where('company_id', $companyId)],
            'skill_id' => [Rule::exists('skills', 'id')->where('company_id', $companyId)],
        ];

        foreach ($visible as $key => $cfg) {
            $base = $cfg->is_required ? ['required'] : ['nullable'];
            $rules[$key] = array_merge($base, $typeRules[$key] ?? ['string', 'max:255']);
        }

        if ($company->hasFeature('compliance_dual_payroll')) {
            $rules['com_gross_salary'] = ['nullable', 'numeric', 'min:0'];
            $rules['com_ot_eligible'] = ['nullable', 'boolean'];
        }

        $rules['payment_type'] = ['nullable', 'in:cash,bank,bkash,nagad,rocket'];
        $rules['bank_name'] = ['nullable', 'string', 'max:100'];
        $rules['bank_account_no'] = ['nullable', 'string', 'max:60'];

        foreach ([
            'present_division', 'present_district', 'present_thana', 'present_post_office', 'present_village',
            'permanent_division', 'permanent_district', 'permanent_thana', 'permanent_post_office', 'permanent_village',
        ] as $addrCol) {
            $rules[$addrCol] = ['nullable', 'string', 'max:150'];
        }

        return $rules;
    }
}
