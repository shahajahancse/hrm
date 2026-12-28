<?php

namespace App\Http\Controllers;

use App\Models\DailyAttendance;
use App\Models\EarnLeave;
use App\Models\Employee;
use App\Models\LeaveApplication;
use App\Models\LeaveBalance;
use App\Models\LeaveType;
use App\Models\MaternityRecord;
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

        $days = Carbon::parse($validated['from_date'])->diffInDays(Carbon::parse($validated['to_date'])) + 1;

        if ($this->hasOverlappingLeave((int) $validated['employee_id'], $validated['from_date'], $validated['to_date'])) {
            return redirect()->route('leave.index', ['employee_id' => $validated['employee_id']])
                ->with('error', "Duplicate/overlapping leave already exists between {$validated['from_date']} and {$validated['to_date']}.");
        }

        $leaveType = LeaveType::find($validated['leave_type_id']);
        if ($leaveType && $leaveType->is_paid) {
            $emp = Employee::findOrFail($validated['employee_id']);
            $bal = collect($this->buildEmployeeLeaveBalances($company->id, $emp, Carbon::parse($validated['from_date'])->year))
                ->firstWhere('code', $leaveType->code);
            if ($bal && $days > $bal['remaining']) {
                return redirect()->route('leave.index', ['employee_id' => $validated['employee_id']])
                    ->with('error', "Insufficient {$leaveType->name} balance (Remaining: {$bal['remaining']}d, Requested: {$days}d).");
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
            $this->consumeLeaveBalance($app);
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

        $days = Carbon::parse($validated['from_date'])->diffInDays(Carbon::parse($validated['to_date'])) + 1;

        if ($this->hasOverlappingLeave((int) $application->employee_id, $validated['from_date'], $validated['to_date'], $application->id)) {
            return redirect()->route('leave.index', ['employee_id' => $application->employee_id])
                ->with('error', "Duplicate/overlapping leave already exists between {$validated['from_date']} and {$validated['to_date']}.");
        }

        $newLeaveType = LeaveType::find($validated['leave_type_id']);
        if ($newLeaveType && $newLeaveType->is_paid) {
            $emp = Employee::findOrFail($application->employee_id);
            $targetYear = Carbon::parse($validated['from_date'])->year;
            $bal = collect($this->buildEmployeeLeaveBalances($company->id, $emp, $targetYear))
                ->firstWhere('code', $newLeaveType->code);
            $refunded = ($application->status === 'approved' && (int) $application->leave_type_id === (int) $validated['leave_type_id'] && $application->from_date->year === $targetYear)
                ? (float) $application->total_days
                : 0.0;
            if ($bal && $days > ($bal['remaining'] + $refunded)) {
                return redirect()->route('leave.index', ['employee_id' => $application->employee_id])
                    ->with('error', "Insufficient {$newLeaveType->name} balance (Available: " . ($bal['remaining'] + $refunded) . "d, Requested: {$days}d).");
            }
        }

        if ($application->status === 'approved') {
            $this->restoreLeaveBalance($application);
        }

        $application->update([
            'leave_type_id' => $validated['leave_type_id'],
            'from_date' => $validated['from_date'],
            'to_date' => $validated['to_date'],
            'total_days' => $days,
            'reason' => $validated['reason'] ?? null,
        ]);

        if ($application->status === 'approved') {
            $this->consumeLeaveBalance($application->fresh());
        }

        return redirect()->route('leave.index', ['employee_id' => $application->employee_id])->with('success', 'Leave entry updated & balance adjusted.');
    }

    public function destroyApplication(LeaveApplication $application): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company || $application->company_id !== $company->id, 403);

        $empId = $application->employee_id;
        if ($application->status === 'approved') {
            $this->restoreLeaveBalance($application);
        }
        $application->delete();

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
            $this->consumeLeaveBalance($application);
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

        return view('leave.maternity', [
            'company' => $company,
            'employees' => Employee::where('company_id', $company->id)->where('status', 'active')->orderBy('employee_code')->limit(25)->get(['id', 'employee_code', 'first_name', 'last_name']),
            'records' => MaternityRecord::with('employee')->where('company_id', $company->id)->latest()->get(),
        ]);
    }

    public function storeMaternity(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'employee_id' => ['required', Rule::exists('employees', 'id')->where('company_id', $company->id)],
            'expected_delivery_date' => ['nullable', 'date'],
            'leave_start_date' => ['required', 'date'],
            'leave_end_date' => ['required', 'date', 'after_or_equal:leave_start_date'],
            'first_installment_amount' => ['nullable', 'numeric', 'min:0'],
            'first_installment_date' => ['nullable', 'date'],
            'second_installment_amount' => ['nullable', 'numeric', 'min:0'],
            'second_installment_date' => ['nullable', 'date'],
            'remarks' => ['nullable', 'string'],
        ]);

        MaternityRecord::create(['company_id' => $company->id, ...$validated]);
        $this->permissionService->audit('maternity.created', "Maternity record created for employee #{$validated['employee_id']}");

        return redirect()->route('maternity.index')->with('success', 'Maternity entry saved.');
    }

    public function balance(Employee $employee): JsonResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company || $employee->company_id !== $company->id, 403);

        $apps = LeaveApplication::with('leaveType:id,name,code')
            ->where('employee_id', $employee->id)
            ->whereYear('from_date', now()->year)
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
            'year' => now()->year,
            'balances' => $this->buildEmployeeLeaveBalances($company->id, $employee, now()->year),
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

    private function consumeLeaveBalance(LeaveApplication $app): void
    {
        $year = $app->from_date->year;
        $leaveType = LeaveType::find($app->leave_type_id);

        $balance = LeaveBalance::firstOrCreate(
            ['employee_id' => $app->employee_id, 'leave_type_id' => $app->leave_type_id, 'year' => $year],
            ['company_id' => $app->company_id, 'allocated_days' => $leaveType?->annual_days ?? 0, 'used_days' => 0]
        );

        $balance->increment('used_days', (float) $app->total_days);
    }

    private function restoreLeaveBalance(LeaveApplication $app): void
    {
        $balance = LeaveBalance::where('employee_id', $app->employee_id)
            ->where('leave_type_id', $app->leave_type_id)
            ->where('year', $app->from_date->year)
            ->first();

        if ($balance) {
            $newUsed = max(0, (float) $balance->used_days - (float) $app->total_days);
            $balance->update(['used_days' => $newUsed]);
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
