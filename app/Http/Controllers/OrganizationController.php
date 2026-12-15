<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Department;
use App\Models\Designation;
use App\Models\GroupDesignation;
use App\Models\Line;
use App\Models\Operation;
use App\Models\SalaryGrade;
use App\Models\Section;
use App\Models\Skill;
use App\Models\Unit;
use App\Models\WorkProcess;
use App\Services\CompanyPermissionService;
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

        $activeTab = $request->query('tab', 'departments');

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
            'designations' => Designation::with('salaryGrade')->where('company_id', $company->id)->orderBy('name')->get(),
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
            'salary_grades' => SalaryGrade::create(['company_id' => $companyId] + $request->validate(['name' => ['required', 'string', 'max:255'], 'min_salary' => ['nullable', 'numeric', 'min:0'], 'max_salary' => ['nullable', 'numeric', 'min:0']])),
            'designations' => Designation::create(['company_id' => $companyId] + $request->validate($common + ['salary_grade_id' => ['nullable', Rule::exists('salary_grades', 'id')->where('company_id', $companyId)]])),
            'operations' => Operation::create(['company_id' => $companyId] + $request->validate(['name' => ['required', 'string', 'max:255'], 'rate' => ['nullable', 'numeric', 'min:0']])),
            'group_designations' => GroupDesignation::create(['company_id' => $companyId] + $request->validate(['name' => ['required', 'string', 'max:255']])),
            'work_processes' => WorkProcess::create(['company_id' => $companyId] + $request->validate(['name' => ['required', 'string', 'max:255']])),
            'skills' => Skill::create(['company_id' => $companyId] + $request->validate(['name' => ['required', 'string', 'max:255']])),
            default => abort(404),
        };

        $this->permissionService->audit("org.{$type}_created", "Created {$type} item in {$company->name}");

        return redirect()->route('org.index', ['tab' => $type])->with('success', ucfirst(str_replace('_', ' ', $type)).' added.');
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
