<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\GatePass;
use App\Models\Movement;
use App\Services\CompanyPermissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MovementGatePassController extends Controller
{
    public function __construct(private readonly CompanyPermissionService $permissionService) {}

    public function index(): View
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        return view('movement.index', [
            'company' => $company,
            'employees' => Employee::where('company_id', $company->id)->where('status', 'active')->orderBy('employee_code')->limit(25)->get(['id', 'employee_code', 'first_name', 'last_name']),
            'movements' => Movement::with('employee')->where('company_id', $company->id)->latest('movement_date')->limit(50)->get(),
            'gatePasses' => GatePass::with('employee')->where('company_id', $company->id)->latest('pass_date')->limit(50)->get(),
        ]);
    }

    public function storeMovement(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'employee_id' => ['required', Rule::exists('employees', 'id')->where('company_id', $company->id)],
            'movement_date' => ['required', 'date'],
            'out_time' => ['required'],
            'in_time' => ['nullable'],
            'destination' => ['required', 'string', 'max:255'],
            'purpose' => ['nullable', 'string'],
        ]);

        $autoApprove = $request->boolean('auto_approve');

        Movement::create([
            'company_id' => $company->id,
            'status' => $autoApprove ? 'approved' : 'pending',
            'approved_by' => $autoApprove ? auth()->id() : null,
            ...$validated,
        ]);

        return redirect()->route('movement.index')->with('success', $autoApprove ? 'Official movement recorded & approved.' : 'Official movement recorded (pending approval).');
    }

    public function approveMovement(Movement $movement): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company || $movement->company_id !== $company->id, 403);

        $movement->update(['status' => 'approved', 'approved_by' => auth()->id()]);

        return redirect()->route('movement.index')->with('success', 'Movement approved.');
    }

    public function storeGatePass(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'employee_id' => ['required', Rule::exists('employees', 'id')->where('company_id', $company->id)],
            'pass_date' => ['required', 'date'],
            'out_time' => ['required'],
            'return_time' => ['nullable'],
            'pass_type' => ['required', 'in:official,personal,medical'],
            'reason' => ['nullable', 'string'],
        ]);

        GatePass::create([
            'company_id' => $company->id,
            'pass_number' => 'GP-'.strtoupper(substr(uniqid(), -6)),
            'issued_by' => auth()->id(),
            ...$validated,
        ]);

        return redirect()->route('movement.index')->with('success', 'Gate pass issued.');
    }

    public function printGatePass(GatePass $gatePass): View
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company || $gatePass->company_id !== $company->id, 403);

        $gatePass->load(['employee.department', 'employee.section', 'employee.line', 'employee.designation']);

        return view('movement.gatepass_print', compact('company', 'gatePass'));
    }
}
