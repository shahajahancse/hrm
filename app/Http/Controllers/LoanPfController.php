<?php

namespace App\Http\Controllers;

use App\Models\AttendanceBonusRule;
use App\Models\DailyAttendance;
use App\Models\Department;
use App\Models\Employee;
use App\Models\GratuityLedger;
use App\Models\Line;
use App\Models\Loan;
use App\Models\PfContribution;
use App\Models\Section;
use App\Models\Unit;
use App\Services\CompanyPermissionService;
use App\Services\Payroll\PayrollCalculatorService;
use Carbon\Carbon;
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
            'units' => Unit::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'departments' => Department::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'sections' => Section::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'lines' => Line::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(['id', 'name']),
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

    public function storeBulkAdvance(Request $request, PayrollCalculatorService $calculator): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'unit_id' => ['nullable', 'integer'],
            'department_id' => ['nullable', 'integer'],
            'section_id' => ['nullable', 'integer'],
            'line_id' => ['nullable', 'integer'],
            'pay_month' => ['required', 'date_format:Y-m'],
            'from_date' => ['required', 'date'],
            'to_date' => ['required', 'date', 'after_or_equal:from_date'],
            'salary_type' => ['required', 'in:gross,basic'],
            'include_ot' => ['required', 'in:0,1'],
            'include_attn_bonus' => ['required', 'in:0,1'],
            'round_to' => ['nullable', 'in:none,1,floor_10,floor_100'],
            'total_installments' => ['required', 'integer', 'min:1', 'max:24'],
            'disbursement_date' => ['required', 'date'],
            'deduct_from_month' => ['required', 'date_format:Y-m'],
        ]);

        $daysInMonth = Carbon::createFromFormat('Y-m', $validated['pay_month'])->daysInMonth;
        $from = $validated['from_date'];
        $to = $validated['to_date'];
        $includeOt = (bool) (int) $validated['include_ot'];
        $includeBonus = (bool) (int) $validated['include_attn_bonus'];
        $months = (int) $validated['total_installments'];
        $bonusRules = $includeBonus ? AttendanceBonusRule::where('company_id', $company->id)->where('is_active', true)->get() : collect();

        $employees = Employee::where('company_id', $company->id)
            ->where('status', 'active')
            ->when($validated['unit_id'] ?? null, fn ($q, $v) => $q->where('unit_id', $v))
            ->when($validated['department_id'] ?? null, fn ($q, $v) => $q->where('department_id', $v))
            ->when($validated['section_id'] ?? null, fn ($q, $v) => $q->where('section_id', $v))
            ->when($validated['line_id'] ?? null, fn ($q, $v) => $q->where('line_id', $v))
            ->get();

        $attByEmp = DailyAttendance::where('company_id', $company->id)
            ->whereBetween('attendance_date', [$from, $to])
            ->get()
            ->groupBy('employee_id');

        $count = 0;
        foreach ($employees as $emp) {
            $gross = (float) $emp->gross_salary;
            if ($gross <= 0) {
                continue;
            }
            $breakup = $calculator->garmentsBreakup($gross);
            $basic = $breakup['basic'];
            $otRate = (float) ($emp->ot_rate ?: $breakup['ot_rate']);
            $baseSalary = $validated['salary_type'] === 'basic' ? $basic : $gross;

            $logs = $attByEmp->get($emp->id, collect());
            $payDays = $logs->whereIn('status', ['present', 'late', 'weekend', 'holiday', 'leave'])->count();
            if ($payDays <= 0) {
                continue;
            }

            $otAmount = 0.0;
            if ($includeOt && $emp->ot_eligible) {
                $otHours = (float) $logs->sum('ot_hours');
                $otAmount = round($otHours * $otRate, 2);
            }

            $attnBonus = 0.0;
            $empBonusRule = $includeBonus
                ? ($bonusRules->firstWhere('designation_id', $emp->designation_id) ?? $bonusRules->firstWhere('designation_id', null))
                : null;
            if ($empBonusRule) {
                $absents = $logs->where('status', 'absent')->count();
                $lates = $logs->where('status', 'late')->count();
                if ($absents <= (int) $empBonusRule->max_absent && $lates <= (int) $empBonusRule->max_late_days) {
                    $desigBonus = (float) ($emp->designation?->attendance_bonus ?? 0);
                    $attnBonus = $desigBonus > 0 ? $desigBonus : (float) $empBonusRule->amount;
                }
            }

            $amount = round((($baseSalary / $daysInMonth) * $payDays) + $otAmount + $attnBonus, 2);
            $roundTo = $validated['round_to'] ?? 'none';
            if (str_starts_with($roundTo, 'floor_')) {
                $step = (int) substr($roundTo, 6);
                $amount = floor($amount / $step) * $step;
            } elseif ($roundTo !== 'none') {
                $step = (int) $roundTo;
                $amount = $step <= 1 ? round($amount) : (round($amount / $step) * $step);
            }
            if ($amount <= 0) {
                continue;
            }

            $existing = Loan::where('company_id', $company->id)
                ->where('employee_id', $emp->id)
                ->where('loan_type', 'advance')
                ->where('deduct_from_month', $validated['deduct_from_month'])
                ->where('status', 'active')
                ->first();

            $payload = [
                'amount' => $amount,
                'monthly_installment' => round($amount / $months, 2),
                'total_installments' => $months,
                'disbursement_date' => $validated['disbursement_date'],
                'deduct_from_month' => $validated['deduct_from_month'],
                'remarks' => "Bulk Advance ({$from} to {$to}, {$payDays}d, " . strtoupper($validated['salary_type']) . ($includeOt ? '+OT' : '') . ')',
            ];

            if ($existing) {
                if ((float) $existing->paid_amount > 0) {
                    continue;
                }
                $existing->update($payload);
            } else {
                Loan::create([
                    'company_id' => $company->id,
                    'employee_id' => $emp->id,
                    'loan_type' => 'advance',
                    ...$payload,
                ]);
            }
            $count++;
        }

        $this->permissionService->audit('loan.bulk_advance', "Generated bulk advance salary for {$count} employees ({$from} to {$to})");

        return redirect()->route('loans.index')->with('success', "Bulk Advance Salary generated for {$count} employees.");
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

    public function bulkDelete(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'filter_by' => ['required', 'in:deduct_month,paid_date'],
            'deduct_from_month' => ['nullable', 'date_format:Y-m'],
            'disbursement_date' => ['nullable', 'date'],
        ]);

        $query = Loan::where('company_id', $company->id)->where('paid_amount', '<=', 0);

        if ($validated['filter_by'] === 'deduct_month') {
            if (empty($validated['deduct_from_month'])) {
                return back()->with('error', 'Please select a Deduct From month to bulk delete.');
            }
            $query->where('deduct_from_month', $validated['deduct_from_month']);
        } else {
            if (empty($validated['disbursement_date'])) {
                return back()->with('error', 'Please select a Paid Date to bulk delete.');
            }
            $query->whereDate('disbursement_date', $validated['disbursement_date']);
        }

        $deleted = $query->delete();
        $this->permissionService->audit('loan.bulk_delete', "Bulk deleted {$deleted} unpaid loan/advance records");

        return redirect()->route('loans.index')->with('success', "Bulk deleted {$deleted} unpaid loan/advance record(s).");
    }

    public function pfAndGratuity(): View
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $pfContributions = PfContribution::with('employee:id,employee_code,first_name,last_name')->where('company_id', $company->id)->latest('salary_month')->limit(200)->get();
        $gratuities = GratuityLedger::with('employee:id,employee_code,first_name,last_name')->where('company_id', $company->id)->latest('salary_month')->limit(200)->get();

        $summary = [];
        foreach ($pfContributions->groupBy('employee_id') as $empId => $items) {
            $emp = $items->first()->employee;
            $unpaid = $items->where('is_disbursed', false);
            $summary[$empId] = [
                'employee' => $emp,
                'emp_cont' => (float) $items->sum('employee_amount'),
                'co_cont' => (float) $items->sum('employer_amount'),
                'interest' => (float) $items->sum('interest_amount'),
                'pf_total' => (float) $items->sum('total_added'),
                'pf_unpaid' => (float) $unpaid->sum('total_added'),
                'gratuity_total' => 0.0,
                'gratuity_unpaid' => 0.0,
                'has_unpaid' => $unpaid->isNotEmpty(),
                'disbursed_at' => $items->where('is_disbursed', true)->max('disbursed_at'),
            ];
        }
        foreach ($gratuities->groupBy('employee_id') as $empId => $items) {
            $emp = $items->first()->employee;
            $unpaid = $items->where('is_disbursed', false);
            if (! isset($summary[$empId])) {
                $summary[$empId] = [
                    'employee' => $emp,
                    'emp_cont' => 0.0,
                    'co_cont' => 0.0,
                    'interest' => 0.0,
                    'pf_total' => 0.0,
                    'pf_unpaid' => 0.0,
                    'gratuity_total' => 0.0,
                    'gratuity_unpaid' => 0.0,
                    'has_unpaid' => false,
                    'disbursed_at' => null,
                ];
            }
            $summary[$empId]['gratuity_total'] = (float) $items->sum('accrued_amount');
            $summary[$empId]['gratuity_unpaid'] = (float) $unpaid->sum('accrued_amount');
            $summary[$empId]['has_unpaid'] = $summary[$empId]['has_unpaid'] || $unpaid->isNotEmpty();
            $summary[$empId]['disbursed_at'] = $summary[$empId]['disbursed_at'] ?: $items->where('is_disbursed', true)->max('disbursed_at');
        }

        return view('payroll.pf_gratuity', [
            'company' => $company,
            'summary' => array_values($summary),
            'pfContributions' => $pfContributions,
            'gratuities' => $gratuities,
        ]);
    }

    public function disbursePfGratuity(Employee $employee): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company || $employee->company_id !== $company->id, 403);

        $today = now()->toDateString();
        PfContribution::where('company_id', $company->id)
            ->where('employee_id', $employee->id)
            ->where('is_disbursed', false)
            ->update(['is_disbursed' => true, 'disbursed_at' => $today]);

        GratuityLedger::where('company_id', $company->id)
            ->where('employee_id', $employee->id)
            ->where('is_disbursed', false)
            ->update(['is_disbursed' => true, 'disbursed_at' => $today]);

        $this->permissionService->audit('pf.disbursed', "Disbursed PF & Gratuity for employee #{$employee->employee_code}");

        return redirect()->route('pf.index')->with('success', "PF & Gratuity marked as disbursed for {$employee->full_name}.");
    }

    public function printPfGratuitySlip(Employee $employee): View
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company || $employee->company_id !== $company->id, 403);

        $employee->load(['department:id,name', 'designation:id,name']);
        $pfRows = PfContribution::where('company_id', $company->id)->where('employee_id', $employee->id)->orderBy('salary_month')->get();
        $gratRows = GratuityLedger::where('company_id', $company->id)->where('employee_id', $employee->id)->orderBy('salary_month')->get();

        return view('payroll.pf_gratuity_slip', compact('company', 'employee', 'pfRows', 'gratRows'));
    }
}
