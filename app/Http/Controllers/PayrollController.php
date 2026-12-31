<?php

namespace App\Http\Controllers;

use App\Models\AllowanceSetting;
use App\Models\AttendanceBonusRule;
use App\Models\Company;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\FestivalBonus;
use App\Models\Operation;
use App\Models\PayrollRun;
use App\Models\PfSetting;
use App\Models\ProductionLog;
use App\Models\SalarySheet;
use App\Models\Unit;
use App\Services\CompanyPermissionService;
use App\Services\Payroll\PayrollCalculatorService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class PayrollController extends Controller
{
    public function __construct(
        private readonly CompanyPermissionService $permissionService,
        private readonly PayrollCalculatorService $calculator
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $month = $request->query('month', now()->format('Y-m'));
        $sheetType = $request->query('sheet_type', 'actual');
        $departmentId = $request->query('department_id');

        if ($sheetType === 'compliance' && ! $this->permissionService->userCan(auth()->user(), 'payroll.compliance', $company)) {
            abort(403, 'No permission for compliance salary sheet.');
        }

        if ($request->ajax()) {
            $canProcess = $this->permissionService->userCan(auth()->user(), 'payroll.process', $company);
            $query = SalarySheet::query()
                ->with(['employee:id,employee_code,first_name,last_name,department_id'])
                ->where('salary_sheets.company_id', $company->id)
                ->where('salary_month', $month)
                ->where('sheet_type', $sheetType)
                ->when($departmentId, fn ($q) => $q->whereHas('employee', fn ($eq) => $eq->where('department_id', $departmentId)))
                ->select('salary_sheets.*');

            return DataTables::eloquent($query)
                ->addIndexColumn()
                ->setRowClass(fn (SalarySheet $s) => $s->is_stopped ? 'table-danger' : '')
                ->addColumn('employee_code', fn (SalarySheet $s) => '<code>' . e($s->employee?->employee_code ?? '-') . '</code>')
                ->addColumn('employee_name', fn (SalarySheet $s) => e($s->employee?->full_name ?? '-'))
                ->filterColumn('employee_name', function ($q, $keyword) {
                    $q->whereHas('employee', function ($eq) use ($keyword) {
                        $eq->where('first_name', 'like', "%{$keyword}%")
                            ->orWhere('last_name', 'like', "%{$keyword}%")
                            ->orWhere('employee_code', 'like', "%{$keyword}%");
                    });
                })
                ->editColumn('basic_salary', fn (SalarySheet $s) => number_format($s->basic_salary, 2))
                ->editColumn('gross_salary', fn (SalarySheet $s) => number_format($s->gross_salary, 2))
                ->addColumn('present_absent', fn (SalarySheet $s) => $s->present_days . ' / ' . $s->absent_days)
                ->addColumn('ot_info', fn (SalarySheet $s) => $s->ot_hours . 'h (' . number_format($s->ot_amount, 2) . ')')
                ->addColumn('bonus_prod', fn (SalarySheet $s) => number_format($s->attendance_bonus + $s->piece_rate_amount, 2))
                ->editColumn('total_deduction', fn (SalarySheet $s) => number_format($s->total_deduction, 2))
                ->editColumn('net_payable', fn (SalarySheet $s) => '<span class="fw-bold">' . number_format($s->net_payable, 2) . '</span>')
                ->addColumn('actions', function (SalarySheet $s) use ($canProcess) {
                    $btn = '<a href="' . route('payroll.payslip', $s) . '" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2" title="Payslip"><i class="fa-solid fa-file-invoice-dollar"></i></a>';
                    if ($canProcess) {
                        $cls = $s->is_stopped ? 'success' : 'danger';
                        $lbl = $s->is_stopped ? 'Release' : 'Stop';
                        $btn .= ' <form action="' . route('payroll.stop', $s) . '" method="POST" class="d-inline">'
                            . csrf_field()
                            . '<button class="btn btn-sm btn-outline-' . $cls . ' py-0 px-2">' . $lbl . '</button></form>';
                    }

                    return $btn;
                })
                ->rawColumns(['employee_code', 'net_payable', 'actions'])
                ->make(true);
        }

        $run = PayrollRun::where('company_id', $company->id)->where('salary_month', $month)->first();
        $totalNet = (float) SalarySheet::where('company_id', $company->id)
            ->where('salary_month', $month)
            ->where('sheet_type', $sheetType)
            ->where('is_stopped', false)
            ->when($departmentId, fn ($q) => $q->whereHas('employee', fn ($eq) => $eq->where('department_id', $departmentId)))
            ->sum('net_payable');
        $departments = Department::where('company_id', $company->id)->orderBy('name')->get(['id', 'name']);

        return view('payroll.index', compact('company', 'month', 'sheetType', 'departmentId', 'departments', 'run', 'totalNet'));
    }

    public function process(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate(['salary_month' => ['required', 'date_format:Y-m']]);
        $this->calculator->processMonth($company, $validated['salary_month'], auth()->id());

        $this->permissionService->audit('payroll.processed', "Processed payroll for {$validated['salary_month']}");

        return redirect()->route('payroll.index', ['month' => $validated['salary_month']])
            ->with('success', "Payroll processed for {$validated['salary_month']}.");
    }

    public function toggleLock(PayrollRun $run): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company || $run->company_id !== $company->id, 403);

        $run->update(['is_locked' => ! $run->is_locked]);

        return back()->with('success', $run->is_locked ? 'Payroll locked (Final Block).' : 'Payroll unlocked.');
    }

    public function toggleStop(SalarySheet $sheet): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company || $sheet->company_id !== $company->id, 403);

        $sheet->update(['is_stopped' => ! $sheet->is_stopped]);

        return back()->with('success', 'Salary stop status updated.');
    }

    public function payslip(SalarySheet $sheet): View
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company || $sheet->company_id !== $company->id, 403);

        $sheet->load(['employee.department', 'employee.designation', 'employee.unit', 'employee.branch']);

        return view('payroll.payslip', compact('company', 'sheet'));
    }

    public function bankAdvice(Request $request): View
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $month = $request->query('month', now()->format('Y-m'));
        $sheetType = $request->query('sheet_type', 'actual');

        $sheets = SalarySheet::with(['employee.bankAccounts'])
            ->where('company_id', $company->id)
            ->where('salary_month', $month)
            ->where('sheet_type', $sheetType)
            ->where('is_stopped', false)
            ->where('net_payable', '>', 0)
            ->get();

        return view('payroll.bank_advice', compact('company', 'month', 'sheetType', 'sheets'));
    }

    public function settings(): View
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        return view('payroll.settings', [
            'company' => $company,
            'allowances' => AllowanceSetting::where('company_id', $company->id)->get(),
            'bonusRules' => AttendanceBonusRule::with('designation:id,name')->where('company_id', $company->id)->get(),
            'designations' => Designation::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'pfSetting' => PfSetting::where('company_id', $company->id)->first(),
        ]);
    }

    public function storeAllowance(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', 'in:percentage,fixed'],
            'value' => ['required', 'numeric', 'min:0'],
            'tax_free_limit' => ['nullable', 'numeric', 'min:0'],
            'city_specific' => ['nullable', 'boolean'],
            'city_name' => ['nullable', 'string', 'max:60'],
            'city_value' => ['nullable', 'numeric', 'min:0'],
        ]);

        AllowanceSetting::create(['company_id' => $company->id, ...$validated, 'city_specific' => $request->boolean('city_specific')]);

        return redirect()->route('payroll.settings')->with('success', 'Allowance setting added.');
    }

    public function destroyAllowance(AllowanceSetting $allowance): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company || $allowance->company_id !== $company->id, 403);
        $allowance->delete();

        return redirect()->route('payroll.settings')->with('success', 'Allowance setting deleted.');
    }

    public function storeOptionalAllowances(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'night_allowance_rate' => ['required', 'numeric', 'min:0'],
            'tiffin_allowance_rate' => ['required', 'numeric', 'min:0'],
            'tiffin_min_ot_minutes' => ['nullable', 'integer', 'min:0'],
            'iftar_allowance_rate' => ['required', 'numeric', 'min:0'],
            'holiday_allowance_rate' => ['required', 'numeric', 'min:0'],
            'include_in_salary_sheet' => ['required', 'in:0,1'],
        ]);
        $validated['tiffin_min_ot_minutes'] = (int) ($validated['tiffin_min_ot_minutes'] ?? 0);
        $validated['include_in_salary_sheet'] = (bool) (int) $validated['include_in_salary_sheet'];

        $settings = $company->settings ?? [];
        $settings['optional_allowances'] = $validated;
        $company->update(['settings' => $settings]);

        $this->permissionService->audit('payroll.optional_allowances_updated', "Updated Night/Tiffin/Iftar/Holiday allowance rates for {$company->name}");

        return redirect()->route('payroll.settings')->with('success', 'Optional shift & attendance allowances saved.');
    }

    public function storeBonusRule(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'designation_id' => ['nullable', Rule::exists('designations', 'id')->where('company_id', $company->id)],
            'name' => ['required', 'string', 'max:100'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'max_absent' => ['required', 'integer', 'min:0'],
            'max_late_days' => ['required', 'integer', 'min:0'],
            'max_leave_days' => ['required', 'integer', 'min:0'],
        ]);
        $validated['amount'] = (float) ($validated['amount'] ?? 0);

        AttendanceBonusRule::create(['company_id' => $company->id, ...$validated]);

        return redirect()->route('payroll.settings')->with('success', 'Attendance bonus rule added.');
    }

    public function destroyBonusRule(AttendanceBonusRule $rule): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company || $rule->company_id !== $company->id, 403);
        $rule->delete();

        return redirect()->route('payroll.settings')->with('success', 'Attendance bonus rule deleted.');
    }

    public function storePfSetting(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'employee_contribution' => ['required', 'numeric', 'min:0', 'max:50'],
            'employer_contribution' => ['required', 'numeric', 'min:0', 'max:50'],
            'bank_interest_rate' => ['required', 'numeric', 'min:0', 'max:50'],
            'salary_basis' => ['required', 'in:basic,gross'],
            'min_service_months' => ['required', 'integer', 'min:0'],
        ]);

        PfSetting::updateOrCreate(['company_id' => $company->id], [...$validated, 'is_active' => true]);

        return redirect()->route('payroll.settings')->with('success', 'Provident Fund settings saved.');
    }

    public function storeTaxTds(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'threshold' => ['required', 'numeric', 'min:0'],
            'lump_sum_amount' => ['required', 'numeric', 'min:0'],
        ]);

        $settings = $company->settings ?? [];
        $settings['tax_tds'] = [
            'threshold' => (float) $validated['threshold'],
            'lump_sum_amount' => (float) $validated['lump_sum_amount'],
        ];
        $company->update(['settings' => $settings]);

        $this->permissionService->audit('payroll.tax_tds_updated', "Updated Monthly Lump-Sum TDS rule for {$company->name}");

        return redirect()->route('payroll.settings')->with('success', 'Monthly Lump-Sum TDS rule saved.');
    }

    public function production(): View
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        return view('payroll.production', [
            'company' => $company,
            'employees' => Employee::where('company_id', $company->id)->where('status', 'active')->get(),
            'operations' => Operation::where('company_id', $company->id)->where('is_active', true)->get(),
            'logs' => ProductionLog::with(['employee', 'operation'])->where('company_id', $company->id)->latest('production_date')->limit(100)->get(),
        ]);
    }

    public function storeProduction(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'employee_id' => ['required', Rule::exists('employees', 'id')->where('company_id', $company->id)],
            'operation_id' => ['required', Rule::exists('operations', 'id')->where('company_id', $company->id)],
            'production_date' => ['required', 'date'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $op = Operation::findOrFail($validated['operation_id']);
        $total = round((float) $op->rate * (int) $validated['quantity'], 2);

        ProductionLog::create([
            'company_id' => $company->id,
            ...$validated,
            'rate' => $op->rate,
            'total_amount' => $total,
        ]);

        return redirect()->route('payroll.production')->with('success', 'Production log recorded.');
    }

    public function storeOperation(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'rate' => ['required', 'numeric', 'min:0.01'],
        ]);

        Operation::create(['company_id' => $company->id, ...$validated, 'is_active' => true]);

        return redirect()->route('payroll.production')->with('success', 'Operation added.');
    }

    public function destroyProduction(ProductionLog $log): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company || $log->company_id !== $company->id, 403);
        $log->delete();

        return redirect()->route('payroll.production')->with('success', 'Production log deleted.');
    }

    public function festivalBonus(Request $request): View
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $selectedFestival = $request->query('festival_name');
        $bonuses = FestivalBonus::with('employee:id,employee_code,first_name,last_name')
            ->where('company_id', $company->id)
            ->when($selectedFestival, fn ($q, $fn) => $q->where('festival_name', $fn))
            ->latest('effective_date')
            ->limit(2000)
            ->get();
        $units = Unit::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $departments = Department::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $festivalNames = FestivalBonus::where('company_id', $company->id)->distinct()->pluck('festival_name');
        $bonusRules = $company->settings['festival_bonus_rules'] ?? [
            ['min_days' => 365, 'percentage' => 100],
            ['min_days' => 270, 'percentage' => 75],
            ['min_days' => 180, 'percentage' => 50],
            ['min_days' => 90, 'percentage' => 25],
        ];

        return view('payroll.festival_bonus', compact('company', 'bonuses', 'units', 'departments', 'festivalNames', 'selectedFestival', 'bonusRules'));
    }

    public function storeFestivalBonusRule(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'min_days' => ['required', 'integer', 'min:0'],
            'percentage' => ['required', 'numeric', 'min:1', 'max:200'],
        ]);

        $settings = $company->settings ?? [];
        $rules = $settings['festival_bonus_rules'] ?? [
            ['min_days' => 365, 'percentage' => 100],
            ['min_days' => 270, 'percentage' => 75],
            ['min_days' => 180, 'percentage' => 50],
            ['min_days' => 90, 'percentage' => 25],
        ];
        $rules[] = ['min_days' => (int) $validated['min_days'], 'percentage' => (float) $validated['percentage']];
        usort($rules, fn ($a, $b) => $b['min_days'] <=> $a['min_days']);
        $settings['festival_bonus_rules'] = array_values($rules);
        $company->update(['settings' => $settings]);

        return redirect()->route('payroll.festival-bonus')->with('success', 'Festival bonus rule added.');
    }

    public function destroyFestivalBonusRule(int $index): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $settings = $company->settings ?? [];
        $rules = $settings['festival_bonus_rules'] ?? [];
        if (isset($rules[$index])) {
            unset($rules[$index]);
            $settings['festival_bonus_rules'] = array_values($rules);
            $company->update(['settings' => $settings]);
        }

        return redirect()->route('payroll.festival-bonus')->with('success', 'Festival bonus rule removed.');
    }

    public function processFestivalBonus(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'unit_id' => ['nullable', 'integer'],
            'department_id' => ['nullable', 'integer'],
            'festival_name' => ['required', 'string', 'max:100'],
            'effective_date' => ['required', 'date'],
            'religion' => ['nullable', 'string', 'max:30'],
            'rule_mode' => ['nullable', 'in:single,slab'],
            'min_service_days' => ['required', 'integer', 'min:0'],
            'bonus_percentage' => ['required', 'numeric', 'min:1', 'max:200'],
            'basis' => ['required', 'in:basic,gross'],
            'round_to' => ['nullable', 'in:none,1,floor_10,floor_100'],
        ]);

        $effective = Carbon::parse($validated['effective_date']);
        $isGarments = $company->industry_type === Company::INDUSTRY_GARMENTS;
        $ruleMode = $validated['rule_mode'] ?? 'single';
        $roundTo = $validated['round_to'] ?? 'none';

        $employees = Employee::where('company_id', $company->id)
            ->where('status', 'active')
            ->whereDate('join_date', '<=', $effective->toDateString())
            ->when($validated['unit_id'] ?? null, fn ($q, $v) => $q->where('unit_id', $v))
            ->when($validated['department_id'] ?? null, fn ($q, $v) => $q->where('department_id', $v))
            ->when($validated['religion'] ?? null, fn ($q, $r) => $q->where('religion', $r))
            ->get();

        $savedRules = $company->settings['festival_bonus_rules'] ?? [
            ['min_days' => 365, 'percentage' => 100],
            ['min_days' => 270, 'percentage' => 75],
            ['min_days' => 180, 'percentage' => 50],
            ['min_days' => 90, 'percentage' => 25],
        ];
        usort($savedRules, fn ($a, $b) => $b['min_days'] <=> $a['min_days']);

        $count = 0;
        foreach ($employees as $emp) {
            $serviceDays = (int) $emp->join_date->diffInDays($effective) + 1;
            $pct = (float) $validated['bonus_percentage'];

            if ($ruleMode === 'slab') {
                $matched = null;
                foreach ($savedRules as $sr) {
                    if ($serviceDays >= (int) $sr['min_days']) {
                        $matched = (float) $sr['percentage'];
                        break;
                    }
                }
                if ($matched === null) {
                    continue;
                }
                $pct = $matched;
            } elseif ($serviceDays < (int) $validated['min_service_days']) {
                continue;
            }

            $gross = (float) $emp->gross_salary;
            $basic = $isGarments ? $this->calculator->garmentsBreakup($gross)['basic'] : (float) ($emp->basic_salary ?: $gross);
            $baseAmount = $validated['basis'] === 'gross' ? $gross : $basic;
            $bonusAmt = round(($baseAmount * $pct) / 100, 2);

            if (str_starts_with($roundTo, 'floor_')) {
                $step = (int) substr($roundTo, 6);
                $bonusAmt = floor($bonusAmt / $step) * $step;
            } elseif ($roundTo === '1') {
                $bonusAmt = round($bonusAmt);
            }

            if ($bonusAmt <= 0) {
                continue;
            }

            FestivalBonus::updateOrCreate(
                [
                    'company_id' => $company->id,
                    'employee_id' => $emp->id,
                    'festival_name' => $validated['festival_name'],
                    'effective_date' => $effective->toDateString(),
                ],
                [
                    'religion' => $emp->religion,
                    'service_days' => $serviceDays,
                    'bonus_percentage' => $pct,
                    'basis' => $validated['basis'],
                    'bonus_amount' => $bonusAmt,
                ]
            );
            $count++;
        }

        return redirect()->route('payroll.festival-bonus')->with('success', "Festival bonus processed for {$count} employees.");
    }

    public function bulkDeleteFestivalBonus(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $festivalName = $request->input('festival_name');
        if (! $festivalName) {
            return back()->with('error', 'Select a festival name to bulk delete.');
        }

        $deleted = FestivalBonus::where('company_id', $company->id)->where('festival_name', $festivalName)->delete();

        return redirect()->route('payroll.festival-bonus')->with('success', "Deleted {$deleted} bonus records for {$festivalName}.");
    }

    public function destroyFestivalBonus(FestivalBonus $bonus): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company || $bonus->company_id !== $company->id, 403);
        $bonus->delete();

        return redirect()->route('payroll.festival-bonus')->with('success', 'Festival bonus record deleted.');
    }
}
