<?php

namespace App\Http\Controllers;

use App\Models\DailyAttendance;
use App\Models\EarnLeave;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\LeaveApplication;
use App\Models\LeaveBalance;
use App\Models\LeaveType;
use App\Models\MaternityRecord;
use App\Models\SalarySheet;
use App\Services\CompanyPermissionService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LeaveMaternityController extends Controller
{
    public function __construct(private readonly CompanyPermissionService $permissionService) {}

    public function index(Request $request): View
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $selectedEmployeeId = $request->query('employee_id');
        $employees = Employee::where('company_id', $company->id)->where('status', 'active')->orderBy('employee_code')->limit(25)->get(['id', 'employee_code', 'first_name', 'last_name']);
        if ($selectedEmployeeId && ! $employees->contains('id', (int) $selectedEmployeeId)) {
            $extra = Employee::where('company_id', $company->id)->find($selectedEmployeeId, ['id', 'employee_code', 'first_name', 'last_name']);
            if ($extra) {
                $employees->prepend($extra);
            }
        }

        return view('leave.index', [
            'company' => $company,
            'leaveTypes' => LeaveType::where('company_id', $company->id)->orderBy('name')->get(['id', 'name', 'code', 'annual_days', 'is_paid']),
            'employees' => $employees,
            'selectedEmployeeId' => $selectedEmployeeId,
        ]);
    }

    public function storeType(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:20'],
            'annual_days' => ['required', 'integer', 'min:0'],
            'is_paid' => ['nullable', 'boolean'],
            'is_earn_leave' => ['nullable', 'boolean'],
        ]);

        LeaveType::create([
            'company_id' => $company->id,
            ...$validated,
            'is_paid' => $request->boolean('is_paid', true),
            'is_earn_leave' => $request->boolean('is_earn_leave'),
        ]);

        return redirect()->route('leave.index')->with('success', 'Leave type added.');
    }

    public function updateType(Request $request, LeaveType $leaveType): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company || $leaveType->company_id !== $company->id, 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:20'],
            'annual_days' => ['required', 'integer', 'min:0'],
            'is_paid' => ['nullable', 'boolean'],
            'is_earn_leave' => ['nullable', 'boolean'],
        ]);

        $leaveType->update([
            ...$validated,
            'is_paid' => $request->boolean('is_paid'),
            'is_earn_leave' => $request->boolean('is_earn_leave'),
        ]);

        return redirect()->route('leave.index')->with('success', 'Leave type updated.');
    }

    public function destroyType(LeaveType $leaveType): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company || $leaveType->company_id !== $company->id, 403);

        $leaveType->delete();

        return redirect()->route('leave.index')->with('success', 'Leave type deleted.');
    }

    public function storeApplication(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'employee_id' => ['required', Rule::exists('employees', 'id')->where('company_id', $company->id)],
            'leave_type_id' => ['required', Rule::exists('leave_types', 'id')->where('company_id', $company->id)],
            'from_date' => ['required', 'date'],
            'to_date' => ['required', 'date', 'after_or_equal:from_date'],
            'reason' => ['nullable', 'string'],
            'is_manual_entry' => ['nullable', 'boolean'],
        ]);

        $isManual = $request->boolean('is_manual_entry');
        if ($isManual && ! $this->permissionService->userCan(auth()->user(), 'leave.manual', $company)) {
            abort(403, 'No permission for manual leave entry.');
        }

        $fromCarbon = Carbon::parse($validated['from_date']);
        $toCarbon = Carbon::parse($validated['to_date']);
        $days = $fromCarbon->diffInDays($toCarbon) + 1;

        if ($this->hasOverlappingLeave((int) $validated['employee_id'], $validated['from_date'], $validated['to_date'])) {
            return redirect()->route('leave.index', ['employee_id' => $validated['employee_id']])
                ->with('error', "Duplicate/overlapping leave already exists between {$validated['from_date']} and {$validated['to_date']}.");
        }

        $leaveType = LeaveType::find($validated['leave_type_id']);
        if ($leaveType && $leaveType->is_paid) {
            $emp = Employee::findOrFail($validated['employee_id']);
            foreach ($this->splitDaysByYear($fromCarbon, $toCarbon) as $yr => $yrDays) {
                $bal = collect($this->buildEmployeeLeaveBalances($company->id, $emp, $yr))
                    ->firstWhere('code', $leaveType->code);
                if ($bal && $yrDays > $bal['remaining']) {
                    return redirect()->route('leave.index', ['employee_id' => $validated['employee_id']])
                        ->with('error', "Insufficient {$leaveType->name} balance for {$yr} (Remaining: {$bal['remaining']}d, Requested: {$yrDays}d).");
                }
            }
        }

        $app = LeaveApplication::create([
            'company_id' => $company->id,
            'employee_id' => $validated['employee_id'],
            'leave_type_id' => $validated['leave_type_id'],
            'from_date' => $validated['from_date'],
            'to_date' => $validated['to_date'],
            'total_days' => $days,
            'reason' => $validated['reason'] ?? null,
            'is_manual_entry' => $isManual,
            'status' => $isManual ? 'approved' : 'pending',
            'approved_by' => $isManual ? auth()->id() : null,
            'approved_at' => $isManual ? now() : null,
        ]);

        if ($isManual) {
            $this->syncLeaveBalancesForSpan($company->id, (int) $app->employee_id, (int) $app->leave_type_id, $fromCarbon, $toCarbon);
        }

        $this->permissionService->audit('leave.created', "Leave application #{$app->id} ({$days}d)");

        return redirect()->route('leave.index', ['employee_id' => $validated['employee_id']])->with('success', $isManual ? 'Manual leave recorded & approved.' : 'Leave application submitted (pending approval).');
    }

    public function updateApplication(Request $request, LeaveApplication $application): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company || $application->company_id !== $company->id, 403);

        $validated = $request->validate([
            'leave_type_id' => ['required', Rule::exists('leave_types', 'id')->where('company_id', $company->id)],
            'from_date' => ['required', 'date'],
            'to_date' => ['required', 'date', 'after_or_equal:from_date'],
            'reason' => ['nullable', 'string'],
        ]);

        $newFrom = Carbon::parse($validated['from_date']);
        $newTo = Carbon::parse($validated['to_date']);
        $days = $newFrom->diffInDays($newTo) + 1;

        if ($this->hasOverlappingLeave((int) $application->employee_id, $validated['from_date'], $validated['to_date'], $application->id)) {
            return redirect()->route('leave.index', ['employee_id' => $application->employee_id])
                ->with('error', "Duplicate/overlapping leave already exists between {$validated['from_date']} and {$validated['to_date']}.");
        }

        $oldFrom = $application->from_date->copy();
        $oldTo = $application->to_date->copy();
        $oldTypeId = (int) $application->leave_type_id;
        $wasApproved = $application->status === 'approved';
        $oldYearSplit = $this->splitDaysByYear($oldFrom, $oldTo);

        $newLeaveType = LeaveType::find($validated['leave_type_id']);
        if ($newLeaveType && $newLeaveType->is_paid) {
            $emp = Employee::findOrFail($application->employee_id);
            foreach ($this->splitDaysByYear($newFrom, $newTo) as $yr => $yrDays) {
                $bal = collect($this->buildEmployeeLeaveBalances($company->id, $emp, $yr))
                    ->firstWhere('code', $newLeaveType->code);
                $refunded = ($wasApproved && $oldTypeId === (int) $validated['leave_type_id'])
                    ? (float) ($oldYearSplit[$yr] ?? 0)
                    : 0.0;
                if ($bal && $yrDays > ($bal['remaining'] + $refunded)) {
                    return redirect()->route('leave.index', ['employee_id' => $application->employee_id])
                        ->with('error', "Insufficient {$newLeaveType->name} balance for {$yr} (Available: " . ($bal['remaining'] + $refunded) . "d, Requested: {$yrDays}d).");
                }
            }
        }

        $application->update([
            'leave_type_id' => $validated['leave_type_id'],
            'from_date' => $validated['from_date'],
            'to_date' => $validated['to_date'],
            'total_days' => $days,
            'reason' => $validated['reason'] ?? null,
        ]);

        if ($wasApproved) {
            $this->syncLeaveBalancesForSpan($company->id, (int) $application->employee_id, $oldTypeId, $oldFrom, $oldTo);
            $this->syncLeaveBalancesForSpan($company->id, (int) $application->employee_id, (int) $validated['leave_type_id'], $newFrom, $newTo);
        }

        return redirect()->route('leave.index', ['employee_id' => $application->employee_id])->with('success', 'Leave entry updated & balance adjusted.');
    }

    public function destroyApplication(LeaveApplication $application): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company || $application->company_id !== $company->id, 403);

        $empId = (int) $application->employee_id;
        $typeId = (int) $application->leave_type_id;
        $from = $application->from_date->copy();
        $to = $application->to_date->copy();
        $wasApproved = $application->status === 'approved';

        $application->delete();

        if ($wasApproved) {
            $this->syncLeaveBalancesForSpan($company->id, $empId, $typeId, $from, $to);
        }

        return redirect()->route('leave.index', ['employee_id' => $empId])->with('success', 'Leave entry deleted & balance restored.');
    }

    public function approve(LeaveApplication $application): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company || $application->company_id !== $company->id, 403);

        if ($application->status === 'pending') {
            $application->update([
                'status' => 'approved',
                'approved_by' => auth()->id(),
                'approved_at' => now(),
            ]);
            $this->syncLeaveBalancesForSpan($company->id, (int) $application->employee_id, (int) $application->leave_type_id, $application->from_date, $application->to_date);
        }

        return redirect()->route('leave.index')->with('success', 'Leave approved.');
    }

    public function reject(LeaveApplication $application): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company || $application->company_id !== $company->id, 403);

        if ($application->status === 'pending') {
            $application->update([
                'status' => 'rejected',
                'approved_by' => auth()->id(),
                'approved_at' => now(),
            ]);
        }

        return redirect()->route('leave.index')->with('success', 'Leave rejected.');
    }

    public function earnLeaveIndex(Request $request): View
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $year = (int) $request->query('year', now()->year);
        $earnLeaves = EarnLeave::with(['employee:id,employee_code,first_name,last_name,department_id', 'employee.department:id,name'])
            ->where('company_id', $company->id)
            ->where('year', $year)
            ->orderByDesc('earned_days')
            ->limit(100)
            ->get();

        return view('payroll.earn_leave', compact('company', 'year', 'earnLeaves'));
    }

    public function calculateEarnLeave(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $year = (int) $request->input('year', now()->year);
        $employees = Employee::where('company_id', $company->id)->where('status', 'active')->get(['id']);

        $presentCounts = DailyAttendance::where('company_id', $company->id)
            ->whereYear('attendance_date', $year)
            ->whereIn('status', ['present', 'late'])
            ->selectRaw('employee_id, COUNT(*) as cnt')
            ->groupBy('employee_id')
            ->pluck('cnt', 'employee_id');

        $now = now()->format('Y-m-d H:i:s');
        $rows = [];
        foreach ($employees as $emp) {
            $presentDays = (int) ($presentCounts[$emp->id] ?? 0);
            $rows[] = [
                'company_id' => $company->id,
                'employee_id' => $emp->id,
                'year' => $year,
                'present_days' => $presentDays,
                'earned_days' => round($presentDays / 18, 2),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            EarnLeave::upsert($chunk, ['employee_id', 'year'], ['company_id', 'present_days', 'earned_days', 'updated_at']);
        }

        return redirect()->route('payroll.earn-leave', ['year' => $year])->with('success', "Earn leave calculated for {$year} (" . count($rows) . " employees).");
    }

    public function maternityIndex(): View
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $mlType = LeaveType::where('company_id', $company->id)->where('code', 'ml')->first();
        $employees = Employee::where('company_id', $company->id)
            ->where('status', 'active')
            ->where(fn ($q) => $q->where('gender', 'female')->orWhereNull('gender'))
            ->orderBy('employee_code')
            ->limit(100)
            ->get(['id', 'employee_code', 'first_name', 'last_name', 'gender', 'marital_status', 'gross_salary']);

        return view('leave.maternity', [
            'company' => $company,
            'employees' => $employees,
            'mlDays' => (int) ($mlType?->annual_days ?? 112),
            'records' => MaternityRecord::with(['employee.department:id,name', 'employee.designation:id,name'])
                ->where('company_id', $company->id)
                ->latest()
                ->get(),
        ]);
    }

    public function maternityCalculate(Request $request): JsonResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $empId = (int) $request->query('employee_id');
        $probable = $request->query('expected_delivery_date');
        if (! $empId || ! $probable) {
            return response()->json(['error' => 'Employee and probable delivery date are required.'], 422);
        }

        $employee = Employee::with('shift.schedule')->where('company_id', $company->id)->findOrFail($empId);
        if ($employee->gender && strtolower($employee->gender) !== 'female') {
            return response()->json(['error' => 'Maternity leave is only applicable for female employees.'], 422);
        }
        if ($employee->marital_status && strtolower($employee->marital_status) !== 'married') {
            return response()->json(['error' => 'Employee marital status must be Married for Maternity Benefit.'], 422);
        }

        $mlType = LeaveType::where('company_id', $company->id)->where('code', 'ml')->first();
        $lvMl = (int) ($mlType?->annual_days ?? 112);
        $halfMl = (int) floor($lvMl / 2);
        $probableDate = Carbon::parse($probable);
        $startDate = $probableDate->copy()->subDays(max(0, $halfMl - 1));
        $endDate = $probableDate->copy()->addDays($halfMl);

        $firstPayDate = $this->shiftInstallmentDate($company->id, $employee, $startDate->copy()->subDay(), -1);
        $secondPayDate = $this->shiftInstallmentDate($company->id, $employee, $endDate->copy()->addDay(), 1);

        $prevMonth = $startDate->copy()->subMonth()->format('Y-m');
        $payroll = SalarySheet::where('employee_id', $employee->id)
            ->where('salary_month', $prevMonth)
            ->first()
            ?? SalarySheet::where('employee_id', $employee->id)->latest('id')->first();

        $prevSalary = (float) ($payroll?->gross_salary ?? $employee->gross_salary ?? 0);
        $attnBonus = (float) ($payroll?->attendance_bonus ?? 0);
        $festBonus = 0.0;
        $perDay = ($prevSalary + $attnBonus) > 0 ? (($prevSalary + $attnBonus) / 30) : 0;
        $instAmount = round($perDay * $halfMl, 2);

        return response()->json([
            'lv_ml' => $lvMl,
            'half_ml' => $halfMl,
            'leave_start_date' => $startDate->format('Y-m-d'),
            'leave_end_date' => $endDate->format('Y-m-d'),
            'first_installment_date' => $firstPayDate->format('Y-m-d'),
            'second_installment_date' => $secondPayDate->format('Y-m-d'),
            'prev_month_salary' => $prevSalary,
            'attn_bonus' => $attnBonus,
            'festival_bonus' => $festBonus,
            'first_installment_amount' => $instAmount,
            'second_installment_amount' => $instAmount,
        ]);
    }

    public function storeMaternity(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'employee_id' => ['required', Rule::exists('employees', 'id')->where('company_id', $company->id)],
            'inform_date' => ['nullable', 'date'],
            'expected_delivery_date' => ['nullable', 'date'],
            'leave_start_date' => ['required', 'date'],
            'leave_end_date' => ['required', 'date', 'after_or_equal:leave_start_date'],
            'first_installment_amount' => ['nullable', 'numeric', 'min:0'],
            'first_installment_date' => ['nullable', 'date'],
            'second_installment_amount' => ['nullable', 'numeric', 'min:0'],
            'second_installment_date' => ['nullable', 'date'],
            'pay_day' => ['nullable', 'integer', 'min:0'],
            'total_pay_day' => ['nullable', 'integer', 'min:0'],
            'prev_month_salary' => ['nullable', 'numeric', 'min:0'],
            'attn_bonus' => ['nullable', 'numeric', 'min:0'],
            'festival_bonus' => ['nullable', 'numeric', 'min:0'],
            'other_benefit' => ['nullable', 'numeric', 'min:0'],
            'remarks' => ['nullable', 'string'],
        ]);

        $employee = Employee::findOrFail($validated['employee_id']);
        if ($employee->gender && strtolower($employee->gender) !== 'female') {
            return back()->withInput()->with('error', 'Maternity leave is only applicable for female employees.');
        }
        if ($employee->marital_status && strtolower($employee->marital_status) !== 'married') {
            return back()->withInput()->with('error', 'Employee marital status must be Married for Maternity Benefit.');
        }

        if ($this->hasOverlappingLeave($employee->id, $validated['leave_start_date'], $validated['leave_end_date'])) {
            return back()->withInput()->with('error', "Overlapping leave already exists between {$validated['leave_start_date']} and {$validated['leave_end_date']}.");
        }

        $mlType = LeaveType::firstOrCreate(
            ['company_id' => $company->id, 'code' => 'ml'],
            ['name' => 'Maternity Leave', 'annual_days' => 112, 'is_paid' => true]
        );

        $fromCarbon = Carbon::parse($validated['leave_start_date']);
        $toCarbon = Carbon::parse($validated['leave_end_date']);
        $totalDays = (int) ($validated['total_pay_day'] ?? ($fromCarbon->diffInDays($toCarbon) + 1));

        $leaveApp = LeaveApplication::create([
            'company_id' => $company->id,
            'employee_id' => $employee->id,
            'leave_type_id' => $mlType->id,
            'from_date' => $validated['leave_start_date'],
            'to_date' => $validated['leave_end_date'],
            'total_days' => $totalDays,
            'reason' => 'Maternity Leave' . (! empty($validated['expected_delivery_date']) ? ' (Probable Delivery: ' . $validated['expected_delivery_date'] . ')' : ''),
            'is_manual_entry' => true,
            'status' => 'approved',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        $this->syncLeaveBalancesForSpan($company->id, $employee->id, $mlType->id, $fromCarbon, $toCarbon);

        MaternityRecord::create([
            'company_id' => $company->id,
            'leave_application_id' => $leaveApp->id,
            ...$validated,
        ]);
        $this->permissionService->audit('maternity.created', "Maternity record created for employee #{$employee->id}");

        return redirect()->route('maternity.index')->with('success', 'Maternity entry & leave record saved.');
    }

    public function updateMaternity(Request $request, MaternityRecord $maternity): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company || $maternity->company_id !== $company->id, 403);

        $validated = $request->validate([
            'festival_bonus' => ['nullable', 'numeric', 'min:0'],
            'festival_month' => ['nullable', 'string', 'max:20'],
            'other_benefit' => ['nullable', 'numeric', 'min:0'],
            'benefit_month' => ['nullable', 'string', 'max:20'],
            'first_installment_amount' => ['nullable', 'numeric', 'min:0'],
            'second_installment_amount' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', Rule::in(['active', 'completed'])],
        ]);

        $maternity->update($validated);

        return redirect()->route('maternity.index')->with('success', 'Maternity benefit details updated.');
    }

    public function destroyMaternity(MaternityRecord $maternity): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company || $maternity->company_id !== $company->id, 403);

        if ($maternity->leave_application_id) {
            $app = LeaveApplication::find($maternity->leave_application_id);
            if ($app) {
                $from = $app->from_date->copy();
                $to = $app->to_date->copy();
                $typeId = (int) $app->leave_type_id;
                $empId = (int) $app->employee_id;
                $app->delete();
                $this->syncLeaveBalancesForSpan($company->id, $empId, $typeId, $from, $to);
            }
        }

        $maternity->delete();

        return redirect()->route('maternity.index')->with('success', 'Maternity record & linked leave deleted.');
    }

    public function maternityPrint(MaternityRecord $maternity, int $installment): View
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company || $maternity->company_id !== $company->id || ! in_array($installment, [1, 2], true), 403);

        $maternity->load(['employee.department', 'employee.section', 'employee.line', 'employee.designation']);

        return view('leave.maternity_print', [
            'company' => $company,
            'record' => $maternity,
            'installment' => $installment,
        ]);
    }

    private function shiftInstallmentDate(int $companyId, Employee $employee, Carbon $date, int $step): Carbon
    {
        $offDay = $employee->weekly_off_day ?: 'Fri';
        for ($i = 0; $i < 10; $i++) {
            $isHoliday = Holiday::where('company_id', $companyId)->whereDate('holiday_date', $date->toDateString())->exists();
            $isWeekend = strtolower($date->format('D')) === strtolower($offDay);
            if (! $isHoliday && ! $isWeekend) {
                break;
            }
            $date->addDays($step);
        }

        return $date;
    }

    public function balance(Request $request, Employee $employee): JsonResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company || $employee->company_id !== $company->id, 403);

        $year = (int) $request->query('year', now()->year);
        if ($year < 2000 || $year > 2100) {
            $year = now()->year;
        }

        $apps = LeaveApplication::with('leaveType:id,name,code')
            ->where('employee_id', $employee->id)
            ->whereDate('from_date', '<=', Carbon::create($year, 12, 31)->toDateString())
            ->whereDate('to_date', '>=', Carbon::create($year, 1, 1)->toDateString())
            ->orderByDesc('from_date')
            ->limit(20)
            ->get()
            ->map(fn (LeaveApplication $a) => [
                'id' => $a->id,
                'leave_type_id' => $a->leave_type_id,
                'type_code' => $a->leaveType?->code ?? '-',
                'type_name' => $a->leaveType?->name ?? '-',
                'from_date' => $a->from_date->format('Y-m-d'),
                'to_date' => $a->to_date->format('Y-m-d'),
                'days' => (float) $a->total_days,
                'reason' => $a->reason ?? '',
                'status' => $a->status,
            ]);

        return response()->json([
            'employee' => ['id' => $employee->id, 'code' => $employee->employee_code, 'name' => $employee->full_name],
            'year' => $year,
            'balances' => $this->buildEmployeeLeaveBalances($company->id, $employee, $year),
            'applications' => $apps,
        ]);
    }

    public function applicationForm(Request $request): View
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $empId = $request->query('employee_id');
        $employee = $empId
            ? Employee::with(['department:id,name', 'section:id,name', 'line:id,name', 'designation:id,name'])
                ->where('company_id', $company->id)->findOrFail($empId)
            : Employee::with(['department:id,name', 'section:id,name', 'line:id,name', 'designation:id,name'])
                ->where('company_id', $company->id)->where('status', 'active')->orderBy('employee_code')->firstOrFail();

        $leaveType = $request->query('leave_type_id')
            ? LeaveType::where('company_id', $company->id)->find($request->query('leave_type_id'))
            : LeaveType::where('company_id', $company->id)->first();

        $fromDate = $request->query('from_date') ?: now()->toDateString();
        $toDate = $request->query('to_date') ?: $fromDate;
        $days = Carbon::parse($fromDate)->diffInDays(Carbon::parse($toDate)) + 1;
        $reason = (string) $request->query('reason', '');
        $balances = $this->buildEmployeeLeaveBalances($company->id, $employee, Carbon::parse($fromDate)->year);

        return view('leave.application_form', compact('company', 'employee', 'leaveType', 'fromDate', 'toDate', 'days', 'reason', 'balances'));
    }

    /**
     * @return array<int, array{code: string, name: string, allocated: float, used: float, remaining: float}>
     */
    private function buildEmployeeLeaveBalances(int $companyId, Employee $employee, int $year): array
    {
        $types = LeaveType::where('company_id', $companyId)->orderBy('name')->get()
            ->reject(function (LeaveType $lt) use ($employee) {
                $isMaternity = strtolower($lt->code) === 'ml' || str_contains(strtolower($lt->name), 'matern');

                return $isMaternity && $employee->gender === 'male';
            });
        $stored = LeaveBalance::where('employee_id', $employee->id)->where('year', $year)->get()->keyBy('leave_type_id');

        return $types->map(function (LeaveType $lt) use ($stored) {
            $bal = $stored->get($lt->id);
            $allocated = (float) ($bal?->allocated_days ?? $lt->annual_days);
            $used = (float) ($bal?->used_days ?? 0);

            return [
                'code' => $lt->code,
                'name' => $lt->name,
                'allocated' => $allocated,
                'used' => $used,
                'remaining' => max(0, $allocated - $used),
            ];
        })->values()->all();
    }

    /**
     * Split a leave date range into per-calendar-year day counts.
     *
     * @return array<int, int>
     */
    private function splitDaysByYear(Carbon $from, Carbon $to): array
    {
        $result = [];
        $fromDay = $from->copy()->startOfDay();
        $toDay = $to->copy()->startOfDay();

        foreach (range($fromDay->year, $toDay->year) as $year) {
            $yearStart = Carbon::create($year, 1, 1)->startOfDay();
            $yearEnd = Carbon::create($year, 12, 31)->startOfDay();
            $overlapStart = $fromDay->copy()->max($yearStart);
            $overlapEnd = $toDay->copy()->min($yearEnd);

            if ($overlapStart->lte($overlapEnd)) {
                $result[$year] = $overlapStart->diffInDays($overlapEnd) + 1;
            }
        }

        return $result;
    }

    /**
     * Recalculate exact approved used_days for every calendar year touched by [from, to].
     */
    private function syncLeaveBalancesForSpan(int $companyId, int $employeeId, int $leaveTypeId, Carbon $from, Carbon $to): void
    {
        $leaveType = LeaveType::find($leaveTypeId);

        foreach (range($from->year, $to->year) as $year) {
            $yearStart = Carbon::create($year, 1, 1)->startOfDay();
            $yearEnd = Carbon::create($year, 12, 31)->startOfDay();

            $approvedApps = LeaveApplication::where('employee_id', $employeeId)
                ->where('leave_type_id', $leaveTypeId)
                ->where('status', 'approved')
                ->whereDate('from_date', '<=', $yearEnd->toDateString())
                ->whereDate('to_date', '>=', $yearStart->toDateString())
                ->get(['from_date', 'to_date']);

            $usedInYear = 0;
            foreach ($approvedApps as $app) {
                $overlapStart = $app->from_date->copy()->startOfDay()->max($yearStart);
                $overlapEnd = $app->to_date->copy()->startOfDay()->min($yearEnd);
                if ($overlapStart->lte($overlapEnd)) {
                    $usedInYear += $overlapStart->diffInDays($overlapEnd) + 1;
                }
            }

            $balance = LeaveBalance::firstOrCreate(
                ['employee_id' => $employeeId, 'leave_type_id' => $leaveTypeId, 'year' => $year],
                ['company_id' => $companyId, 'allocated_days' => $leaveType?->annual_days ?? 0, 'used_days' => 0]
            );

            $balance->update(['used_days' => $usedInYear]);
        }
    }

    private function hasOverlappingLeave(int $employeeId, string $fromDate, string $toDate, ?int $ignoreId = null): bool
    {
        return LeaveApplication::where('employee_id', $employeeId)
            ->where('status', '!=', 'rejected')
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->whereDate('from_date', '<=', $toDate)
            ->whereDate('to_date', '>=', $fromDate)
            ->exists();
    }
}
