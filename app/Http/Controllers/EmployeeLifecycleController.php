<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Employee;
use App\Services\CompanyPermissionService;
use App\Services\Payroll\PayrollCalculatorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EmployeeLifecycleController extends Controller
{
    public function __construct(
        private readonly CompanyPermissionService $permissionService,
        private readonly PayrollCalculatorService $payrollCalculator
    ) {}

    public function storeSubmodule(Request $request, Employee $employee, string $type): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company || $employee->company_id !== $company->id, 403);

        match ($type) {
            'education' => $employee->educations()->create($request->validate([
                'degree' => ['required', 'string', 'max:120'],
                'institution' => ['required', 'string', 'max:255'],
                'passing_year' => ['nullable', 'string', 'max:10'],
                'result' => ['nullable', 'string', 'max:50'],
            ])),
            'experience' => $employee->experiences()->create($request->validate([
                'company_name' => ['required', 'string', 'max:255'],
                'designation' => ['required', 'string', 'max:120'],
                'from_date' => ['nullable', 'date'],
                'to_date' => ['nullable', 'date'],
                'responsibilities' => ['nullable', 'string'],
            ])),
            'training' => $employee->trainings()->create($request->validate([
                'title' => ['required', 'string', 'max:255'],
                'provider' => ['nullable', 'string', 'max:255'],
                'completion_date' => ['nullable', 'date'],
                'duration' => ['nullable', 'string', 'max:50'],
            ])),
            'nominee' => $employee->nominees()->create($request->validate([
                'name' => ['required', 'string', 'max:255'],
                'relation' => ['required', 'string', 'max:60'],
                'phone' => ['nullable', 'string', 'max:30'],
                'nid_no' => ['nullable', 'string', 'max:50'],
                'share_percentage' => ['required', 'numeric', 'min:1', 'max:100'],
            ])),
            'document' => $this->storeDocument($request, $employee),
            'bank' => $employee->bankAccounts()->create($request->validate([
                'bank_name' => ['required', 'string', 'max:255'],
                'branch_name' => ['nullable', 'string', 'max:255'],
                'account_name' => ['required', 'string', 'max:255'],
                'account_number' => ['required', 'string', 'max:60'],
                'routing_number' => ['nullable', 'string', 'max:30'],
            ])),
            default => abort(404),
        };

        $tab = match ($type) {
            'education', 'experience', 'training' => 'tabQualifications',
            'nominee', 'document', 'bank' => 'tabDocsNominee',
            default => 'tabOverview',
        };

        return redirect()->route('employees.show', ['employee' => $employee, 'tab' => $tab])->with('success', ucfirst($type).' record added.');
    }

    public function storeLifecycle(Request $request, Employee $employee, string $type): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company || $employee->company_id !== $company->id, 403);

        match ($type) {
            'increment' => $this->handleIncrement($request, $employee),
            'promotion' => $this->handlePromotion($request, $employee),
            'transfer' => $this->handleTransfer($request, $employee),
            'confirmation' => $this->handleConfirmation($request, $employee),
            'exit' => $this->handleExit($request, $employee),
            default => abort(404),
        };

        $this->permissionService->audit("employee.{$type}", "Recorded {$type} for {$employee->employee_code}", Employee::class, $employee->id);

        return redirect()->route('employees.show', ['employee' => $employee, 'tab' => 'tabLifecycle'])->with('success', ucfirst($type).' recorded & profile updated.');
    }

    private function storeDocument(Request $request, Employee $employee): void
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'document_type' => ['nullable', 'string', 'max:60'],
            'file' => ['required', 'file', 'max:5120'],
        ]);

        $path = $request->file('file')->store('employees/documents', 'public');

        $employee->documents()->create([
            'title' => $validated['title'],
            'document_type' => $validated['document_type'] ?? null,
            'file_path' => $path,
        ]);
    }

    private function handleIncrement(Request $request, Employee $employee): void
    {
        $validated = $request->validate([
            'increment_amount' => ['required', 'numeric', 'min:1'],
            'effective_date' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $previous = (float) $employee->gross_salary;
        $newGross = $previous + (float) $validated['increment_amount'];

        $employee->lifecycles()->create([
            'company_id' => $employee->company_id,
            'event_type' => 'increment',
            'previous_gross' => $previous,
            'increment_amount' => $validated['increment_amount'],
            'new_gross' => $newGross,
            'effective_date' => $validated['effective_date'],
            'reason' => $validated['reason'] ?? null,
            'approved_by' => auth()->id(),
        ]);

        $updateData = ['gross_salary' => $newGross];
        $company = $employee->company;
        if ($company && $company->industry_type === Company::INDUSTRY_GARMENTS) {
            $b = $this->payrollCalculator->garmentsBreakup($newGross, $employee->salaryGrade);
            $updateData['basic_salary'] = $b['basic'];
            $updateData['ot_rate'] = $b['ot_rate'];
        }

        $employee->update($updateData);
    }

    private function handlePromotion(Request $request, Employee $employee): void
    {
        $companyId = $employee->company_id;
        $validated = $request->validate([
            'to_designation_id' => ['required', Rule::exists('designations', 'id')->where('company_id', $companyId)],
            'to_department_id' => ['nullable', Rule::exists('departments', 'id')->where('company_id', $companyId)],
            'to_section_id' => ['nullable', Rule::exists('sections', 'id')->where('company_id', $companyId)],
            'to_line_id' => ['nullable', Rule::exists('lines', 'id')->where('company_id', $companyId)],
            'effective_date' => ['required', 'date'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);

        $toDept = $validated['to_department_id'] ?? $employee->department_id;
        $toSec = $validated['to_section_id'] ?? $employee->section_id;
        $toLine = $validated['to_line_id'] ?? $employee->line_id;

        $employee->lifecycles()->create([
            'company_id' => $companyId,
            'event_type' => 'promotion',
            'from_designation_id' => $employee->designation_id,
            'to_designation_id' => $validated['to_designation_id'],
            'from_department_id' => $employee->department_id,
            'to_department_id' => $toDept,
            'from_section_id' => $employee->section_id,
            'to_section_id' => $toSec,
            'from_line_id' => $employee->line_id,
            'to_line_id' => $toLine,
            'effective_date' => $validated['effective_date'],
            'reason' => $validated['remarks'] ?? null,
            'approved_by' => auth()->id(),
        ]);

        $employee->update([
            'designation_id' => $validated['to_designation_id'],
            'department_id' => $toDept,
            'section_id' => $toSec,
            'line_id' => $toLine,
        ]);
    }

    private function handleTransfer(Request $request, Employee $employee): void
    {
        $companyId = $employee->company_id;
        $validated = $request->validate([
            'transfer_type' => ['required', 'in:unit,branch,department'],
            'to_unit_id' => ['nullable', Rule::exists('units', 'id')->where('company_id', $companyId)],
            'to_branch_id' => ['nullable', Rule::exists('branches', 'id')->where('company_id', $companyId)],
            'to_department_id' => ['nullable', Rule::exists('departments', 'id')->where('company_id', $companyId)],
            'effective_date' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $employee->lifecycles()->create([
            'company_id' => $employee->company_id,
            'event_type' => 'transfer',
            'transfer_type' => $validated['transfer_type'],
            'from_unit_id' => $employee->unit_id,
            'to_unit_id' => $validated['to_unit_id'] ?? $employee->unit_id,
            'from_branch_id' => $employee->branch_id,
            'to_branch_id' => $validated['to_branch_id'] ?? $employee->branch_id,
            'from_department_id' => $employee->department_id,
            'to_department_id' => $validated['to_department_id'] ?? $employee->department_id,
            'effective_date' => $validated['effective_date'],
            'reason' => $validated['reason'] ?? null,
            'approved_by' => auth()->id(),
        ]);

        $employee->update(array_filter([
            'unit_id' => $validated['to_unit_id'] ?? null,
            'branch_id' => $validated['to_branch_id'] ?? null,
            'department_id' => $validated['to_department_id'] ?? null,
        ], fn ($v) => ! is_null($v)));
    }

    private function handleConfirmation(Request $request, Employee $employee): void
    {
        $validated = $request->validate([
            'effective_date' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $employee->lifecycles()->create([
            'company_id' => $employee->company_id,
            'event_type' => 'confirmation',
            'effective_date' => $validated['effective_date'],
            'reason' => $validated['reason'] ?? 'Confirmed as Permanent',
            'approved_by' => auth()->id(),
        ]);

        $employee->update([
            'employment_type' => 'permanent',
            'confirmation_date' => $validated['effective_date'],
        ]);
    }

    private function handleExit(Request $request, Employee $employee): void
    {
        $validated = $request->validate([
            'exit_type' => ['required', 'in:resigned,terminated,left,retired'],
            'exit_date' => ['required', 'date'],
            'reason' => ['nullable', 'string'],
        ]);

        $employee->exits()->create([
            'company_id' => $employee->company_id,
            'exit_type' => $validated['exit_type'],
            'exit_date' => $validated['exit_date'],
            'reason' => $validated['reason'] ?? null,
        ]);

        $employee->update(['status' => $validated['exit_type'] === 'retired' ? 'inactive' : $validated['exit_type']]);
    }
}
