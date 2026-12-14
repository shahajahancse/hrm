<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\Line;
use App\Models\Operation;
use App\Models\SalaryGrade;
use App\Models\Section;
use App\Models\Shift;
use App\Models\Skill;
use App\Models\Unit;
use App\Models\WorkProcess;
use App\Services\CompanyPermissionService;
use App\Services\EmployeeFormConfigService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function __construct(
        private readonly CompanyPermissionService $permissionService,
        private readonly EmployeeFormConfigService $formConfigService
    ) {}

    public function index(): View
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $employees = Employee::with(['department', 'designation', 'unit', 'branch'])
            ->where('company_id', $company->id)
            ->orderBy('employee_code')
            ->get();

        return view('employees.index', compact('company', 'employees'));
    }

    public function create(): View
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $visibleFields = $this->formConfigService->visibleFieldsForUser($company, auth()->user());

        return view('employees.form', [
            'company' => $company,
            'employee' => null,
            'visibleFields' => $visibleFields,
            ...$this->orgLookups($company),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $rules = $this->formConfigService->validationRules($company, auth()->user());
        $rules['photo'] = ['nullable', 'image', 'max:2048'];
        $validated = $request->validate($rules);

        if ($request->hasFile('photo')) {
            $validated['photo'] = $request->file('photo')->store('employees/photos', 'public');
        }

        $validated['company_id'] = $company->id;
        $employee = Employee::create($validated);

        $this->permissionService->audit('employee.created', "Created employee {$employee->employee_code} ({$employee->full_name})", Employee::class, $employee->id);

        return redirect()->route('employees.show', $employee)->with('success', 'Employee created successfully.');
    }

    public function show(Employee $employee): View
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company || $employee->company_id !== $company->id, 403);

        $employee->load([
            'unit', 'branch', 'department', 'section', 'line', 'designation', 'salaryGrade',
            'operation', 'workProcess', 'skill',
            'educations', 'experiences', 'trainings', 'nominees', 'documents', 'bankAccounts',
            'increments', 'promotions.fromDesignation', 'promotions.toDesignation',
            'transfers.fromDepartment', 'transfers.toDepartment', 'exits',
        ]);

        return view('employees.show', [
            'company' => $company,
            'employee' => $employee,
            ...$this->orgLookups($company),
        ]);
    }

    public function edit(Employee $employee): View
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company || $employee->company_id !== $company->id, 403);

        $visibleFields = $this->formConfigService->visibleFieldsForUser($company, auth()->user());

        return view('employees.form', [
            'company' => $company,
            'employee' => $employee,
            'visibleFields' => $visibleFields,
            ...$this->orgLookups($company),
        ]);
    }

    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company || $employee->company_id !== $company->id, 403);

        $rules = $this->formConfigService->validationRules($company, auth()->user(), $employee);
        $rules['photo'] = ['nullable', 'image', 'max:2048'];
        $validated = $request->validate($rules);

        if ($request->hasFile('photo')) {
            $validated['photo'] = $request->file('photo')->store('employees/photos', 'public');
        }

        $employee->update($validated);
        $this->permissionService->audit('employee.updated', "Updated employee {$employee->employee_code}", Employee::class, $employee->id);

        return redirect()->route('employees.show', $employee)->with('success', 'Employee updated successfully.');
    }

    public function idCard(Employee $employee): View
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company || $employee->company_id !== $company->id, 403);

        $employee->load(['department', 'designation', 'unit', 'branch']);

        return view('employees.id_card', compact('company', 'employee'));
    }

    /**
     * @return array<string, mixed>
     */
    private function orgLookups(Company $company): array
    {
        return [
            'units' => Unit::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(),
            'branches' => Branch::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(),
            'departments' => Department::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(),
            'sections' => Section::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(),
            'lines' => Line::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(),
            'designations' => Designation::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(),
            'salaryGrades' => SalaryGrade::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(),
            'shifts' => Shift::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(),
            'operations' => Operation::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(),
            'workProcesses' => WorkProcess::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(),
            'skills' => Skill::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(),
        ];
    }
}
