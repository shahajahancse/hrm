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

    public function index(): View
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        return view('leave.index', [
            'company' => $company,
            'leaveTypes' => LeaveType::where('company_id', $company->id)->orderBy('name')->get(['id', 'name', 'code', 'annual_days', 'is_paid']),
            'employees' => Employee::where('company_id', $company->id)->where('status', 'active')->orderBy('employee_code')->limit(25)->get(['id', 'employee_code', 'first_name', 'last_name']),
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

        return redirect()->route('leave.index')->with('success', $isManual ? 'Manual leave recorded & approved.' : 'Leave application submitted.');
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

    public function calculateEarnLeave(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $year = (int) $request->input('year', now()->year);
        $employees = Employee::where('company_id', $company->id)->where('status', 'active')->get();

        foreach ($employees as $emp) {
            $presentDays = DailyAttendance::where('employee_id', $emp->id)
                ->whereYear('attendance_date', $year)
                ->whereIn('status', ['present', 'late'])
                ->count();

            // Standard 18 working days = 1 earn leave day
            $earned = round($presentDays / 18, 2);

            EarnLeave::updateOrCreate(
                ['employee_id' => $emp->id, 'year' => $year],
                [
                    'company_id' => $company->id,
                    'present_days' => $presentDays,
                    'earned_days' => $earned,
                ]
            );
        }

        return redirect()->route('leave.index')->with('success', "Earn leave calculated for {$year}.");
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

        return response()->json([
            'employee' => ['id' => $employee->id, 'code' => $employee->employee_code, 'name' => $employee->full_name],
            'year' => now()->year,
            'balances' => $this->buildEmployeeLeaveBalances($company->id, $employee->id, now()->year),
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
        $balances = $this->buildEmployeeLeaveBalances($company->id, $employee->id, Carbon::parse($fromDate)->year);

        return view('leave.application_form', compact('company', 'employee', 'leaveType', 'fromDate', 'toDate', 'days', 'reason', 'balances'));
    }

    /**
     * @return array<int, array{code: string, name: string, allocated: float, used: float, remaining: float}>
     */
    private function buildEmployeeLeaveBalances(int $companyId, int $employeeId, int $year): array
    {
        $types = LeaveType::where('company_id', $companyId)->orderBy('name')->get();
        $stored = LeaveBalance::where('employee_id', $employeeId)->where('year', $year)->get()->keyBy('leave_type_id');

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
}
