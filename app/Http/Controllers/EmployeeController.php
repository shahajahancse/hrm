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
use App\Services\EmployeeImportService;
use App\Services\Payroll\PayrollCalculatorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Yajra\DataTables\Facades\DataTables;

class EmployeeController extends Controller
{
    public function __construct(
        private readonly CompanyPermissionService $permissionService,
        private readonly EmployeeFormConfigService $formConfigService,
        private readonly PayrollCalculatorService $payrollCalculator
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        if ($request->ajax()) {
            $canEdit = $this->permissionService->userCan(auth()->user(), 'employees.edit', $company);

            $query = Employee::query()
                ->with(['department:id,name', 'designation:id,name', 'unit:id,name', 'branch:id,name'])
                ->where('employees.company_id', $company->id)
                ->select('employees.*');

            return DataTables::eloquent($query)
                ->addIndexColumn()
                ->editColumn('employee_code', fn (Employee $e) => '<code>' . e($e->employee_code) . '</code>')
                ->addColumn('full_name', fn (Employee $e) => '<span class="fw-semibold">' . e($e->full_name) . '</span>')
                ->filterColumn('full_name', function ($q, $keyword) {
                    $q->where(function ($sub) use ($keyword) {
                        $sub->where('first_name', 'like', "%{$keyword}%")
                            ->orWhere('last_name', 'like', "%{$keyword}%")
                            ->orWhere('employee_code', 'like', "%{$keyword}%");
                    });
                })
                ->addColumn('department_name', fn (Employee $e) => e($e->department?->name ?? '-'))
                ->addColumn('designation_name', fn (Employee $e) => e($e->designation?->name ?? '-'))
                ->addColumn('unit_branch', fn (Employee $e) => e($e->unit?->name ?? $e->branch?->name ?? '-'))
                ->editColumn('join_date', fn (Employee $e) => $e->join_date?->format('Y-m-d') ?? '-')
                ->editColumn('status', function (Employee $e) {
                    $cls = $e->status === 'active' ? 'bg-success' : 'bg-secondary';

                    return '<span class="badge ' . $cls . ' text-uppercase">' . e($e->status) . '</span>';
                })
                ->addColumn('actions', function (Employee $e) use ($canEdit) {
                    $show = '<a href="' . route('employees.show', $e) . '" class="btn btn-sm btn-outline-primary py-0 px-2" title="360 Profile"><i class="fa-solid fa-eye"></i></a>';
                    $edit = $canEdit
                        ? ' <a href="' . route('employees.edit', $e) . '" class="btn btn-sm btn-outline-dark py-0 px-2" title="Edit"><i class="fa-solid fa-pen"></i></a>'
                        : '';
                    $card = ' <a href="' . route('employees.id-card', $e) . '" target="_blank" class="btn btn-sm btn-outline-info py-0 px-2" title="ID Card"><i class="fa-solid fa-id-card"></i></a>';

                    return $show . $edit . $card;
                })
                ->rawColumns(['employee_code', 'full_name', 'status', 'actions'])
                ->make(true);
        }

        return view('employees.index', compact('company'));
    }

    public function search(Request $request): JsonResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $q = trim((string) $request->query('q', ''));
        $page = max(1, (int) $request->query('page', 1));
        $perPage = 25;

        $query = Employee::query()
            ->where('company_id', $company->id)
            ->where('status', 'active')
            ->when($q !== '', function ($builder) use ($q) {
                $builder->where(function ($sub) use ($q) {
                    $concatSql = $sub->getConnection()->getDriverName() === 'sqlite'
                        ? "(first_name || ' ' || COALESCE(last_name, '')) like ?"
                        : "CONCAT(first_name, ' ', COALESCE(last_name, '')) like ?";
                    $sub->where('employee_code', 'like', "%{$q}%")
                        ->orWhere('first_name', 'like', "%{$q}%")
                        ->orWhere('last_name', 'like', "%{$q}%")
                        ->orWhereRaw($concatSql, ["%{$q}%"])
                        ->orWhere('email', 'like', "%{$q}%");
                });
            })
            ->orderBy('employee_code');

        $total = $query->count();
        $items = $query->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->get(['id', 'employee_code', 'first_name', 'last_name']);

        return response()->json([
            'results' => $items->map(fn (Employee $e) => [
                'id' => $e->id,
                'text' => "{$e->employee_code} — {$e->full_name}",
            ])->values(),
            'pagination' => [
                'more' => ($page * $perPage) < $total,
            ],
        ]);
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
        $validated = $this->applySalaryBreakup($company, $validated);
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
            'lifecycles.fromDesignation', 'lifecycles.toDesignation',
            'lifecycles.fromDepartment', 'lifecycles.toDepartment',
            'lifecycles.fromSection', 'lifecycles.toSection',
            'lifecycles.fromLine', 'lifecycles.toLine',
            'lifecycles.fromUnit', 'lifecycles.toUnit',
            'lifecycles.fromBranch', 'lifecycles.toBranch',
            'exits',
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

        $old = $employee->only(['unit_id', 'branch_id', 'department_id', 'section_id', 'line_id', 'designation_id', 'gross_salary']);

        $validated = $this->applySalaryBreakup($company, $validated, $employee);
        $employee->update($validated);
        $this->recordProfileLifecycleChanges($employee, $old);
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

    public function serviceBook(Employee $employee): View
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company || $employee->company_id !== $company->id, 403);

        $employee->load([
            'unit', 'branch', 'department', 'section', 'line', 'designation', 'salaryGrade',
            'educations', 'experiences', 'trainings', 'nominees',
            'lifecycles.fromDesignation', 'lifecycles.toDesignation',
            'lifecycles.fromDepartment', 'lifecycles.toDepartment',
            'lifecycles.fromSection', 'lifecycles.toSection',
            'lifecycles.fromLine', 'lifecycles.toLine',
            'lifecycles.fromUnit', 'lifecycles.toUnit',
            'lifecycles.fromBranch', 'lifecycles.toBranch',
            'exits',
        ]);

        return view('employees.service_book', compact('company', 'employee'));
    }

    public function downloadImportTemplate(): StreamedResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $headers = [
            'employee_code', 'first_name', 'last_name', 'phone', 'email', 'gender',
            'nid_no', 'join_date', 'employment_type',
            'unit_or_branch', 'department_name', 'section_name', 'line_name',
            'designation_name', 'salary_grade_name', 'shift_name', 'biometric_id',
            'gross_salary', 'com_gross_salary', 'ot_eligible', 'com_ot_eligible', 'is_pf_member',
            'payment_type', 'bank_name', 'bank_account_no',
            'present_division', 'present_district', 'present_thana', 'present_post_office', 'present_village',
            'permanent_division', 'permanent_district', 'permanent_thana', 'permanent_post_office', 'permanent_village',
        ];

        $isBank = $company->industry_type === Company::INDUSTRY_BANK;
        $sampleRow = [
            'EMP-1001', 'Md. Rafiqul', 'Islam', '01711000001', 'rafiqul@company.test', 'male',
            '1995123456789', now()->toDateString(), 'permanent',
            $isBank ? 'Head Office' : 'Unit 1', $isBank ? 'Retail Banking' : 'Sewing',
            $isBank ? '' : 'Sewing Section A', $isBank ? '' : 'Line 1',
            $isBank ? 'Senior Officer' : 'Senior Operator', 'Grade 1', 'General Shift', '10001',
            $isBank ? '45000' : '14500', $isBank ? '0' : '12500', $isBank ? '0' : '1', $isBank ? '0' : '1', '1',
            'bkash', 'bKash', '01711000001',
            'Dhaka', 'Gazipur', 'Tongi', 'Tongi Bazar', 'House 12, Road 3',
            'Barishal', 'Bhola', 'Bhola Sadar', 'Bhola', 'Charfashion',
        ];

        return response()->streamDownload(function () use ($headers, $sampleRow) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $headers);
            fputcsv($handle, $sampleRow);
            fclose($handle);
        }, 'employee_import_format.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function import(Request $request, EmployeeImportService $importer): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
            'default_employment_type' => ['required', 'string', 'max:40'],
        ]);

        $content = file_get_contents($request->file('file')->getRealPath()) ?: '';
        $result = $importer->importCsv($company, $content, $validated['default_employment_type']);

        $this->permissionService->audit('employees.bulk_imported', "Bulk imported employees: {$result['created']} created, {$result['updated']} updated, {$result['skipped']} skipped");

        $msg = "Bulk Import complete: {$result['created']} created, {$result['updated']} updated" . ($result['skipped'] ? ", {$result['skipped']} skipped." : '.');

        return redirect()->route('employees.index')->with('success', $msg);
    }

    /**
     * Precompute Basic (for Garments) and OT Rate on Employee so reports load with zero runtime calculation delay.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function applySalaryBreakup(Company $company, array $data, ?Employee $existing = null): array
    {
        foreach (['present', 'permanent'] as $prefix) {
            $parts = array_filter([
                $data["{$prefix}_village"] ?? $existing?->{"{$prefix}_village"} ?? null,
                ! empty($data["{$prefix}_post_office"] ?? $existing?->{"{$prefix}_post_office"} ?? null) ? 'PO: '.($data["{$prefix}_post_office"] ?? $existing?->{"{$prefix}_post_office"}) : null,
                ! empty($data["{$prefix}_thana"] ?? $existing?->{"{$prefix}_thana"} ?? null) ? 'PS: '.($data["{$prefix}_thana"] ?? $existing?->{"{$prefix}_thana"}) : null,
                $data["{$prefix}_district"] ?? $existing?->{"{$prefix}_district"} ?? null,
                $data["{$prefix}_division"] ?? $existing?->{"{$prefix}_division"} ?? null,
            ]);
            if (! empty($parts)) {
                $data["{$prefix}_address"] = implode(', ', $parts);
            }
        }

        $gross = (float) ($data['gross_salary'] ?? $existing?->gross_salary ?? 0);
        if ($gross <= 0) {
            return $data;
        }

        $gradeId = $data['salary_grade_id'] ?? $existing?->salary_grade_id;
        $grade = $gradeId ? SalaryGrade::find($gradeId) : null;

        if ($company->industry_type === Company::INDUSTRY_GARMENTS) {
            $breakup = $this->payrollCalculator->garmentsBreakup($gross, $grade);
            $data['basic_salary'] = $breakup['basic'];
            $data['ot_rate'] = $breakup['ot_rate'];
        } else {
            $basic = (float) ($data['basic_salary'] ?? $existing?->basic_salary ?? 0);
            $mult = (float) ($grade?->ot_multiplier ?? 2.0);
            $div = max(1.0, (float) ($grade?->ot_divisor ?? 208.0));
            $data['ot_rate'] = $basic > 0 ? round(($basic * $mult) / $div, 2) : 0.0;
        }

        return $data;
    }

    /**
     * Auto-track career changes (Designation, Dept/Section/Line/Unit/Branch, Gross) when edited directly.
     *
     * @param  array<string, mixed>  $old
     */
    private function recordProfileLifecycleChanges(Employee $employee, array $old): void
    {
        $today = now()->toDateString();
        $desigChanged = (int) ($old['designation_id'] ?? 0) !== (int) ($employee->designation_id ?? 0);
        $orgChanged = (int) ($old['unit_id'] ?? 0) !== (int) ($employee->unit_id ?? 0)
            || (int) ($old['branch_id'] ?? 0) !== (int) ($employee->branch_id ?? 0)
            || (int) ($old['department_id'] ?? 0) !== (int) ($employee->department_id ?? 0)
            || (int) ($old['section_id'] ?? 0) !== (int) ($employee->section_id ?? 0)
            || (int) ($old['line_id'] ?? 0) !== (int) ($employee->line_id ?? 0);
        $grossChanged = round((float) ($old['gross_salary'] ?? 0), 2) !== round((float) $employee->gross_salary, 2);

        if ($desigChanged) {
            $employee->lifecycles()->create([
                'company_id' => $employee->company_id,
                'event_type' => 'promotion',
                'effective_date' => $today,
                'from_designation_id' => $old['designation_id'] ?: null,
                'to_designation_id' => $employee->designation_id,
                'from_department_id' => $old['department_id'] ?: null,
                'to_department_id' => $employee->department_id,
                'from_section_id' => $old['section_id'] ?: null,
                'to_section_id' => $employee->section_id,
                'from_line_id' => $old['line_id'] ?: null,
                'to_line_id' => $employee->line_id,
                'reason' => 'Updated via Edit Profile',
                'approved_by' => auth()->id(),
            ]);
        } elseif ($orgChanged) {
            $employee->lifecycles()->create([
                'company_id' => $employee->company_id,
                'event_type' => 'transfer',
                'transfer_type' => 'department',
                'effective_date' => $today,
                'from_unit_id' => $old['unit_id'] ?: null,
                'to_unit_id' => $employee->unit_id,
                'from_branch_id' => $old['branch_id'] ?: null,
                'to_branch_id' => $employee->branch_id,
                'from_department_id' => $old['department_id'] ?: null,
                'to_department_id' => $employee->department_id,
                'from_section_id' => $old['section_id'] ?: null,
                'to_section_id' => $employee->section_id,
                'from_line_id' => $old['line_id'] ?: null,
                'to_line_id' => $employee->line_id,
                'reason' => 'Updated via Edit Profile',
                'approved_by' => auth()->id(),
            ]);
        }

        if ($grossChanged) {
            $prevGross = (float) ($old['gross_salary'] ?? 0);
            $newGross = (float) $employee->gross_salary;
            $employee->lifecycles()->create([
                'company_id' => $employee->company_id,
                'event_type' => 'increment',
                'effective_date' => $today,
                'previous_gross' => $prevGross,
                'increment_amount' => $newGross - $prevGross,
                'new_gross' => $newGross,
                'to_designation_id' => $employee->designation_id,
                'to_department_id' => $employee->department_id,
                'to_line_id' => $employee->line_id,
                'reason' => 'Updated via Edit Profile',
                'approved_by' => auth()->id(),
            ]);
        }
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
