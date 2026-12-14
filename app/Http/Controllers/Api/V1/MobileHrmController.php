<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\DailyAttendance;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\LeaveApplication;
use App\Models\LeaveBalance;
use App\Models\LunchOffRequest;
use App\Models\Movement;
use App\Models\Notice;
use App\Models\RawAttendanceLog;
use App\Models\Requisition;
use App\Models\SalarySheet;
use App\Models\User;
use App\Services\CompanyPermissionService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class MobileHrmController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::with('company')->where('email', $validated['email'])->where('is_active', true)->first();
        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json(['message' => 'Invalid credentials or inactive account.'], 401);
        }

        $token = $user->createToken($validated['device_name'] ?? 'mobile-app')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'employee_code' => $user->employee_code,
                'company' => $user->company?->only(['id', 'name', 'code', 'industry_type']),
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Logged out.']);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load('company');
        $employee = $this->resolveEmployee($user);

        return response()->json([
            'user' => $user->only(['id', 'name', 'email', 'phone', 'employee_code']),
            'company' => $user->company?->only(['id', 'name', 'code', 'industry_type']),
            'employee' => $employee?->load(['department', 'designation', 'unit', 'branch']),
        ]);
    }

    public function remotePunch(Request $request): JsonResponse
    {
        $user = $request->user();
        $employee = $this->resolveEmployee($user);
        if (! $employee) {
            return response()->json(['message' => 'No employee profile linked to this account.'], 422);
        }

        $validated = $request->validate([
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
            'punched_at' => ['nullable', 'date'],
        ]);

        $log = RawAttendanceLog::create([
            'company_id' => $employee->company_id,
            'employee_id' => $employee->id,
            'biometric_id' => $employee->biometric_id ?? $employee->employee_code,
            'punched_at' => ! empty($validated['punched_at']) ? Carbon::parse($validated['punched_at']) : now(),
            'source' => 'remote_gps',
            'latitude' => $validated['latitude'] ?? null,
            'longitude' => $validated['longitude'] ?? null,
        ]);

        return response()->json(['message' => 'Remote punch recorded.', 'data' => $log], 201);
    }

    public function myAttendance(Request $request): JsonResponse
    {
        $employee = $this->resolveEmployee($request->user());
        if (! $employee) {
            return response()->json(['data' => []]);
        }

        $month = $request->query('month', now()->format('Y-m'));
        $rows = DailyAttendance::where('employee_id', $employee->id)
            ->where('attendance_date', 'like', "{$month}%")
            ->orderBy('attendance_date')
            ->get();

        return response()->json(['data' => $rows]);
    }

    public function myLeaves(Request $request): JsonResponse
    {
        $employee = $this->resolveEmployee($request->user());
        if (! $employee) {
            return response()->json(['data' => []]);
        }

        $rows = LeaveApplication::with('leaveType')
            ->where('employee_id', $employee->id)
            ->latest()
            ->get();

        return response()->json(['data' => $rows]);
    }

    public function applyLeave(Request $request): JsonResponse
    {
        $employee = $this->resolveEmployee($request->user());
        if (! $employee) {
            return response()->json(['message' => 'No employee profile linked.'], 422);
        }

        $validated = $request->validate([
            'leave_type_id' => ['required', 'exists:leave_types,id'],
            'from_date' => ['required', 'date'],
            'to_date' => ['required', 'date', 'after_or_equal:from_date'],
            'reason' => ['nullable', 'string'],
        ]);

        $days = Carbon::parse($validated['from_date'])->diffInDays(Carbon::parse($validated['to_date'])) + 1;

        $app = LeaveApplication::create([
            'company_id' => $employee->company_id,
            'employee_id' => $employee->id,
            'leave_type_id' => $validated['leave_type_id'],
            'from_date' => $validated['from_date'],
            'to_date' => $validated['to_date'],
            'total_days' => $days,
            'reason' => $validated['reason'] ?? null,
            'status' => 'pending',
        ]);

        return response()->json(['message' => 'Leave application submitted.', 'data' => $app], 201);
    }

    public function myPayslips(Request $request): JsonResponse
    {
        $employee = $this->resolveEmployee($request->user());
        if (! $employee) {
            return response()->json(['data' => []]);
        }

        $sheets = SalarySheet::where('employee_id', $employee->id)
            ->where('sheet_type', 'actual')
            ->latest('salary_month')
            ->limit(12)
            ->get();

        return response()->json(['data' => $sheets]);
    }

    public function submitMovement(Request $request): JsonResponse
    {
        $employee = $this->resolveEmployee($request->user());
        if (! $employee) {
            return response()->json(['message' => 'No employee profile linked.'], 422);
        }

        $validated = $request->validate([
            'movement_date' => ['required', 'date'],
            'out_time' => ['required'],
            'destination' => ['required', 'string', 'max:255'],
            'purpose' => ['nullable', 'string'],
        ]);

        $movement = Movement::create([
            'company_id' => $employee->company_id,
            'employee_id' => $employee->id,
            ...$validated,
        ]);

        return response()->json(['message' => 'Movement submitted.', 'data' => $movement], 201);
    }

    public function submitRequisition(Request $request): JsonResponse
    {
        $employee = $this->resolveEmployee($request->user());
        if (! $employee) {
            return response()->json(['message' => 'No employee profile linked.'], 422);
        }

        $validated = $request->validate([
            'req_type' => ['required', 'in:bill,mobile_bill,travel,store_purchase'],
            'title' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0'],
            'req_date' => ['required', 'date'],
            'details' => ['nullable', 'string'],
        ]);

        $req = Requisition::create([
            'company_id' => $employee->company_id,
            'employee_id' => $employee->id,
            ...$validated,
        ]);

        return response()->json(['message' => 'Requisition submitted.', 'data' => $req], 201);
    }

    public function dashboard(Request $request): JsonResponse
    {
        $user = $request->user();
        $employee = $this->resolveEmployee($user);
        $companyId = $employee?->company_id ?? $user->company_id;

        return response()->json([
            'today_attendance' => $employee
                ? DailyAttendance::where('employee_id', $employee->id)->whereDate('attendance_date', now()->toDateString())->first()
                : null,
            'leave_balances' => $employee
                ? LeaveBalance::with('leaveType')->where('employee_id', $employee->id)->where('year', now()->year)->get()
                : [],
            'notices' => Notice::where('company_id', $companyId)->where('is_active', true)->latest('publish_date')->limit(5)->get(),
            'upcoming_holidays' => Holiday::where('company_id', $companyId)->whereDate('holiday_date', '>=', now()->toDateString())->orderBy('holiday_date')->limit(5)->get(),
        ]);
    }

    public function myMovements(Request $request): JsonResponse
    {
        $employee = $this->resolveEmployee($request->user());

        return response()->json([
            'data' => $employee ? Movement::where('employee_id', $employee->id)->latest('movement_date')->get() : [],
        ]);
    }

    public function myRequisitions(Request $request): JsonResponse
    {
        $employee = $this->resolveEmployee($request->user());

        return response()->json([
            'data' => $employee ? Requisition::where('employee_id', $employee->id)->latest('req_date')->get() : [],
        ]);
    }

    public function notices(Request $request): JsonResponse
    {
        $companyId = $request->user()->company_id;

        return response()->json([
            'data' => Notice::where('company_id', $companyId)->where('is_active', true)->latest('publish_date')->get(),
        ]);
    }

    public function holidays(Request $request): JsonResponse
    {
        $companyId = $request->user()->company_id;

        return response()->json([
            'data' => Holiday::where('company_id', $companyId)->orderBy('holiday_date')->get(),
        ]);
    }

    public function lunchRequest(Request $request): JsonResponse
    {
        $employee = $this->resolveEmployee($request->user());
        if (! $employee) {
            return response()->json(['message' => 'No employee profile linked.'], 422);
        }

        $validated = $request->validate([
            'request_date' => ['required', 'date'],
            'request_type' => ['required', 'in:off,extra'],
            'extra_qty' => ['nullable', 'integer', 'min:0'],
        ]);

        $req = LunchOffRequest::create([
            'company_id' => $employee->company_id,
            'employee_id' => $employee->id,
            'request_date' => $validated['request_date'],
            'request_type' => $validated['request_type'],
            'extra_qty' => $validated['extra_qty'] ?? 0,
            'status' => 'pending',
        ]);

        return response()->json(['message' => 'Lunch request submitted.', 'data' => $req], 201);
    }

    public function pendingApprovals(Request $request, CompanyPermissionService $permissionService): JsonResponse
    {
        $user = $request->user();
        $company = $user->company;

        $leaves = $permissionService->userCan($user, 'leave.approve', $company)
            ? LeaveApplication::with(['employee', 'leaveType'])->where('company_id', $company?->id)->where('status', 'pending')->latest()->get()
            : collect();

        $movements = $permissionService->userCan($user, 'movement.manage', $company)
            ? Movement::with('employee')->where('company_id', $company?->id)->where('status', 'pending')->latest()->get()
            : collect();

        return response()->json(['leaves' => $leaves, 'movements' => $movements]);
    }

    public function approveLeave(Request $request, LeaveApplication $application, CompanyPermissionService $permissionService): JsonResponse
    {
        $user = $request->user();
        if (! $permissionService->userCan($user, 'leave.approve', $user->company) || $application->company_id !== $user->company_id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $application->update(['status' => 'approved', 'approved_by' => $user->id, 'approved_at' => now()]);

        return response()->json(['message' => 'Leave approved.', 'data' => $application]);
    }

    private function resolveEmployee(User $user): ?Employee
    {
        return Employee::where('user_id', $user->id)
            ->orWhere(function ($q) use ($user) {
                if ($user->company_id && $user->employee_code) {
                    $q->where('company_id', $user->company_id)->where('employee_code', $user->employee_code);
                }
            })
            ->first();
    }
}
