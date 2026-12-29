<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\GratuityLedger;
use App\Models\Loan;
use App\Models\PfContribution;
use App\Services\CompanyPermissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LoanPfController extends Controller
{
    public function __construct(private readonly CompanyPermissionService $permissionService) {}

    public function loans(): View
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        return view('payroll.loans', [
            'company' => $company,
            'employees' => Employee::where('company_id', $company->id)->where('status', 'active')->orderBy('employee_code')->limit(25)->get(['id', 'employee_code', 'first_name', 'last_name']),
            'loans' => Loan::with('employee')->where('company_id', $company->id)->latest()->get(),
        ]);
    }

    public function storeLoan(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'employee_id' => ['required', Rule::exists('employees', 'id')->where('company_id', $company->id)],
            'loan_type' => ['required', 'in:advance,personal,due,pf_loan'],
            'amount' => ['required', 'numeric', 'min:1'],
            'total_installments' => ['nullable', 'integer', 'min:1', 'max:120'],
            'monthly_installment' => ['nullable', 'numeric', 'min:1'],
            'disbursement_date' => ['required', 'date'],
            'deduct_from_month' => ['nullable', 'date_format:Y-m'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);

        if (empty($validated['monthly_installment'])) {
            $months = (int) ($validated['total_installments'] ?? 1);
            $validated['monthly_installment'] = round((float) $validated['amount'] / max(1, $months), 2);
        }
        $validated['deduct_from_month'] = $validated['deduct_from_month'] ?: substr($validated['disbursement_date'], 0, 7);

        Loan::create(['company_id' => $company->id, ...$validated]);
        $this->permissionService->audit('loan.created', "Created {$validated['loan_type']} loan of {$validated['amount']}");

        return redirect()->route('loans.index')->with('success', 'Loan / Advance recorded.');
    }

    public function updateLoan(Request $request, Loan $loan): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company || $loan->company_id !== $company->id, 403);

        $validated = $request->validate([
            'monthly_installment' => ['required', 'numeric', 'min:1'],
            'total_installments' => ['nullable', 'integer', 'min:1', 'max:120'],
            'disbursement_date' => ['required', 'date'],
            'deduct_from_month' => ['required', 'date_format:Y-m'],
        ]);

        $loan->update($validated);

        return redirect()->route('loans.index')->with('success', 'Loan details updated.');
    }

    public function settleLoan(Loan $loan): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company || $loan->company_id !== $company->id, 403);

        $loan->update(['paid_amount' => $loan->amount, 'remaining_balance' => 0, 'status' => 'settled']);

        return redirect()->route('loans.index')->with('success', 'Loan marked as settled.');
    }

    public function destroyLoan(Loan $loan): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company || $loan->company_id !== $company->id, 403);
        $loan->delete();

        return redirect()->route('loans.index')->with('success', 'Loan record deleted.');
    }

    public function pfAndGratuity(): View
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        return view('payroll.pf_gratuity', [
            'company' => $company,
            'pfContributions' => PfContribution::with('employee')->where('company_id', $company->id)->latest('salary_month')->limit(100)->get(),
            'gratuities' => GratuityLedger::with('employee')->where('company_id', $company->id)->latest('salary_month')->limit(100)->get(),
        ]);
    }
}
