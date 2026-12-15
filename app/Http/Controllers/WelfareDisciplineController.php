<?php

namespace App\Http\Controllers;

use App\Models\DisciplineRecognition;
use App\Models\Employee;
use App\Models\WelfareSupport;
use App\Services\CompanyPermissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WelfareDisciplineController extends Controller
{
    public function __construct(private readonly CompanyPermissionService $permissionService) {}

    public function index(): View
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        return view('welfare.index', [
            'company' => $company,
            'employees' => Employee::where('company_id', $company->id)->where('status', 'active')->orderBy('employee_code')->limit(25)->get(['id', 'employee_code', 'first_name', 'last_name']),
            'welfares' => WelfareSupport::with('employee')->where('company_id', $company->id)->latest()->get(),
            'records' => DisciplineRecognition::with('employee')->where('company_id', $company->id)->latest('incident_date')->get(),
        ]);
    }

    public function storeWelfare(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'employee_id' => ['required', Rule::exists('employees', 'id')->where('company_id', $company->id)],
            'support_type' => ['required', 'in:children_education,funeral,medical'],
            'amount' => ['required', 'numeric', 'min:1'],
            'request_date' => ['required', 'date'],
            'details' => ['nullable', 'string'],
        ]);

        WelfareSupport::create(['company_id' => $company->id, ...$validated]);

        return redirect()->route('welfare.index')->with('success', 'Welfare support request submitted.');
    }

    public function approveWelfare(WelfareSupport $welfare): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company || $welfare->company_id !== $company->id, 403);

        $welfare->update(['status' => 'approved', 'approved_by' => auth()->id()]);

        return redirect()->route('welfare.index')->with('success', 'Welfare support approved.');
    }

    public function storeDiscipline(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'employee_id' => ['required', Rule::exists('employees', 'id')->where('company_id', $company->id)],
            'record_type' => ['required', 'in:rewarding,innovation,penalty,departmental_case,warning,complaint'],
            'title' => ['required', 'string', 'max:255'],
            'incident_date' => ['required', 'date'],
            'description' => ['nullable', 'string'],
            'action_taken' => ['nullable', 'string', 'max:255'],
        ]);

        DisciplineRecognition::create(['company_id' => $company->id, ...$validated]);

        return redirect()->route('welfare.index')->with('success', 'Record saved.');
    }
}
