<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\GroupDesignation;
use App\Models\Line;
use App\Models\Operation;
use App\Models\SalaryGrade;
use App\Models\Section;
use App\Models\Skill;
use App\Models\Unit;
use App\Models\WorkProcess;
use App\Services\CompanyPermissionService;
use App\Services\Payroll\PayrollCalculatorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrganizationController extends Controller
{
    public function __construct(private readonly CompanyPermissionService $permissionService) {}

    public function index(Request $request): View
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $defaultTab = $company->industry_type === \App\Models\Company::INDUSTRY_BANK ? 'branches' : 'units';
        $activeTab = $request->query('tab', $defaultTab);

        $data = [
            'company' => $company,
            'activeTab' => $activeTab,
            'units' => Unit::where('company_id', $company->id)->orderBy('name')->get(),
            'branches' => Branch::where('company_id', $company->id)->orderBy('name')->get(),
            'departments' => Department::where('company_id', $company->id)->orderBy('name')->get(),
            'sections' => Section::with('department')->where('company_id', $company->id)->orderBy('name')->get(),
            'lines' => Line::with('section')->where('company_id', $company->id)->orderBy('name')->get(),
            'salaryGrades' => SalaryGrade::where('company_id', $company->id)->orderBy('name')->get(),
            'groupDesignations' => GroupDesignation::where('company_id', $company->id)->orderBy('name')->get(),
            'designations' => Designation::with(['salaryGrade', 'department', 'section'])->where('company_id', $company->id)->orderBy('name')->get(),
            'operations' => Operation::where('company_id', $company->id)->orderBy('name')->get(),
            'workProcesses' => WorkProcess::where('company_id', $company->id)->orderBy('name')->get(),
            'skills' => Skill::where('company_id', $company->id)->orderBy('name')->get(),
        ];

        return view('org.index', $data);
    }

    public function store(Request $request, string $type): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $common = ['name' => ['required', 'string', 'max:255'], 'code' => ['nullable', 'string', 'max:40']];
        $companyId = $company->id;

        match ($type) {
            'units' => Unit::create(['company_id' => $companyId] + $request->validate($common + ['address' => ['nullable', 'string']])),
            'branches' => Branch::create(['company_id' => $companyId] + $request->validate($common + ['address' => ['nullable', 'string'], 'ta_rate_per_km' => ['nullable', 'numeric', 'min:0']])),
            'departments' => Department::create(['company_id' => $companyId] + $request->validate($common)),
            'sections' => Section::create(['company_id' => $companyId] + $request->validate($common + ['department_id' => ['nullable', Rule::exists('departments', 'id')->where('company_id', $companyId)]])),
            'lines' => Line::create(['company_id' => $companyId] + $request->validate($common + ['section_id' => ['nullable', Rule::exists('sections', 'id')->where('company_id', $companyId)]])),
            'salary_grades' => SalaryGrade::create(['company_id' => $companyId] + $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'min_salary' => ['nullable', 'numeric', 'min:0'],
                'max_salary' => ['nullable', 'numeric', 'min:0'],
                'basic_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
                'house_rent_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
                'medical_allowance' => ['nullable', 'numeric', 'min:0'],
                'food_allowance' => ['nullable', 'numeric', 'min:0'],
                'transport_allowance' => ['nullable', 'numeric', 'min:0'],
                'ot_multiplier' => ['nullable', 'numeric', 'min:0'],
                'ot_divisor' => ['nullable', 'numeric', 'min:1'],
            ])),
            'designations' => Designation::create(['company_id' => $companyId] + $request->validate($common + [
                'department_id' => ['nullable', Rule::exists('departments', 'id')->where('company_id', $companyId)],
                'section_id' => ['nullable', Rule::exists('sections', 'id')->where('company_id', $companyId)],
                'salary_grade_id' => ['nullable', Rule::exists('salary_grades', 'id')->where('company_id', $companyId)],
                'attendance_bonus' => ['nullable', 'numeric', 'min:0'],
            ])),
            'operations' => Operation::create(['company_id' => $companyId] + $request->validate(['name' => ['required', 'string', 'max:255'], 'rate' => ['nullable', 'numeric', 'min:0']])),
            'group_designations' => GroupDesignation::create(['company_id' => $companyId] + $request->validate(['name' => ['required', 'string', 'max:255']])),
            'work_processes' => WorkProcess::create(['company_id' => $companyId] + $request->validate(['name' => ['required', 'string', 'max:255']])),
            'skills' => Skill::create(['company_id' => $companyId] + $request->validate(['name' => ['required', 'string', 'max:255']])),
            default => abort(404),
        };

        $this->permissionService->audit("org.{$type}_created", "Created {$type} item in {$company->name}");
        $tab = in_array($type, ['skills', 'work_processes'], true) ? 'operations' : $type;

        return redirect()->route('org.index', ['tab' => $tab])->with('success', ucfirst(str_replace('_', ' ', $type)).' added.');
    }

    public function update(Request $request, string $type, int $id): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $common = ['name' => ['required', 'string', 'max:255'], 'code' => ['nullable', 'string', 'max:40']];
        $companyId = $company->id;
        $model = $this->resolveModel($type, $companyId, $id);

        $data = match ($type) {
            'units' => $request->validate($common + ['address' => ['nullable', 'string']]),
            'branches' => $request->validate($common + ['address' => ['nullable', 'string'], 'ta_rate_per_km' => ['nullable', 'numeric', 'min:0']]),
            'departments' => $request->validate($common),
            'sections' => $request->validate($common + ['department_id' => ['nullable', Rule::exists('departments', 'id')->where('company_id', $companyId)]]),
            'lines' => $request->validate($common + ['section_id' => ['nullable', Rule::exists('sections', 'id')->where('company_id', $companyId)]]),
            'salary_grades' => $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'min_salary' => ['nullable', 'numeric', 'min:0'],
                'max_salary' => ['nullable', 'numeric', 'min:0'],
                'basic_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
                'house_rent_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
                'medical_allowance' => ['nullable', 'numeric', 'min:0'],
                'food_allowance' => ['nullable', 'numeric', 'min:0'],
                'transport_allowance' => ['nullable', 'numeric', 'min:0'],
                'ot_multiplier' => ['nullable', 'numeric', 'min:0'],
                'ot_divisor' => ['nullable', 'numeric', 'min:1'],
            ]),
            'designations' => $request->validate($common + [
                'department_id' => ['nullable', Rule::exists('departments', 'id')->where('company_id', $companyId)],
                'section_id' => ['nullable', Rule::exists('sections', 'id')->where('company_id', $companyId)],
                'salary_grade_id' => ['nullable', Rule::exists('salary_grades', 'id')->where('company_id', $companyId)],
                'attendance_bonus' => ['nullable', 'numeric', 'min:0'],
            ]),
            'operations' => $request->validate(['name' => ['required', 'string', 'max:255'], 'rate' => ['nullable', 'numeric', 'min:0']]),
            'group_designations', 'work_processes', 'skills' => $request->validate(['name' => ['required', 'string', 'max:255']]),
            default => abort(404),
        };

        $model->update($data);

        // If a Salary Grade formula changed, sync precomputed Basic & OT Rate on its employees
        if ($type === 'salary_grades' && $model instanceof SalaryGrade) {
            $calc = app(PayrollCalculatorService::class);
            $isGarments = $company->industry_type === Company::INDUSTRY_GARMENTS;
            Employee::where('company_id', $companyId)
                ->where('salary_grade_id', $model->id)
                ->chunkById(200, function ($emps) use ($calc, $model, $isGarments) {
                    foreach ($emps as $emp) {
                        if ($isGarments && (float) $emp->gross_salary > 0) {
                            $b = $calc->garmentsBreakup((float) $emp->gross_salary, $model);
                            $emp->update(['basic_salary' => $b['basic'], 'ot_rate' => $b['ot_rate']]);
                        } elseif ((float) $emp->basic_salary > 0) {
                            $otRate = round(((float) $emp->basic_salary * (float) $model->ot_multiplier) / max(1.0, (float) $model->ot_divisor), 2);
                            $emp->update(['ot_rate' => $otRate]);
                        }
                    }
                });
        }

        $this->permissionService->audit("org.{$type}_updated", "Updated {$type} #{$id} in {$company->name}");

        $tab = in_array($type, ['skills', 'work_processes'], true) ? 'operations' : $type;

        return redirect()->route('org.index', ['tab' => $tab])->with('success', ucfirst(str_replace('_', ' ', $type)).' updated.');
    }

    public function destroy(string $type, int $id): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $model = $this->resolveModel($type, $company->id, $id);

        try {
            $model->delete();
        } catch (\Throwable $e) {
            return back()->with('error', 'Cannot delete this item because it is already linked to employees or child records.');
        }

        $this->permissionService->audit("org.{$type}_deleted", "Deleted {$type} #{$id} in {$company->name}");
        $tab = in_array($type, ['skills', 'work_processes'], true) ? 'operations' : $type;

        return redirect()->route('org.index', ['tab' => $tab])->with('success', ucfirst(str_replace('_', ' ', $type)).' deleted.');
    }

    private function resolveModel(string $type, int $companyId, int $id): \Illuminate\Database\Eloquent\Model
    {
        $modelClass = match ($type) {
            'units' => Unit::class,
            'branches' => Branch::class,
            'departments' => Department::class,
            'sections' => Section::class,
            'lines' => Line::class,
            'salary_grades' => SalaryGrade::class,
            'designations' => Designation::class,
            'operations' => Operation::class,
            'group_designations' => GroupDesignation::class,
            'work_processes' => WorkProcess::class,
            'skills' => Skill::class,
            default => abort(404),
        };

        return $modelClass::where('company_id', $companyId)->findOrFail($id);
    }

    public function chart(): View
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $units = Unit::where('company_id', $company->id)->where('is_active', true)->get();
        $branches = Branch::where('company_id', $company->id)->where('is_active', true)->get();
        $departments = Department::with(['sections.lines'])
            ->where('company_id', $company->id)
            ->where('is_active', true)
            ->get();

        return view('org.chart', compact('company', 'units', 'branches', 'departments'));
    }
}
