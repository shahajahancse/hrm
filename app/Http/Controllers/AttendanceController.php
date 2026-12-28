<?php

namespace App\Http\Controllers;

use App\Models\BiometricDevice;
use App\Models\Branch;
use App\Models\Company;
use App\Models\DailyAttendance;
use App\Models\DayReplacement;
use App\Models\Department;
use App\Models\DutyReplacement;
use App\Models\Employee;
use App\Models\Line;
use App\Models\Section;
use App\Models\Shift;
use App\Models\Unit;
use App\Services\Attendance\AttendanceProcessorService;
use App\Services\Attendance\TextFileAttendanceAdapter;
use App\Services\Attendance\ZKTecoAdmsAdapter;
use App\Services\CompanyPermissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class AttendanceController extends Controller
{
    public function __construct(
        private readonly CompanyPermissionService $permissionService,
        private readonly AttendanceProcessorService $processor
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $date = $request->query('date', now()->toDateString());

        if ($request->ajax()) {
            $query = DailyAttendance::query()
                ->with(['employee:id,employee_code,first_name,last_name,department_id', 'employee.department:id,name', 'shift:id,name'])
                ->where('daily_attendances.company_id', $company->id)
                ->whereDate('attendance_date', $date)
                ->select('daily_attendances.*');

            return DataTables::eloquent($query)
                ->addIndexColumn()
                ->addColumn('employee_code', fn (DailyAttendance $r) => '<code>' . e($r->employee?->employee_code ?? '-') . '</code>')
                ->addColumn('employee_name', fn (DailyAttendance $r) => e($r->employee?->full_name ?? '-'))
                ->filterColumn('employee_name', function ($q, $keyword) {
                    $q->whereHas('employee', function ($eq) use ($keyword) {
                        $eq->where('first_name', 'like', "%{$keyword}%")
                            ->orWhere('last_name', 'like', "%{$keyword}%")
                            ->orWhere('employee_code', 'like', "%{$keyword}%");
                    });
                })
                ->addColumn('department_name', fn (DailyAttendance $r) => $r->employee?->department?->name ?? '-')
                ->addColumn('shift_name', fn (DailyAttendance $r) => $r->shift?->name ?? '-')
                ->editColumn('in_time', fn (DailyAttendance $r) => $r->in_time?->format('H:i:s') ?? '-')
                ->editColumn('out_time', fn (DailyAttendance $r) => $r->out_time?->format('H:i:s') ?? '-')
                ->editColumn('status', function (DailyAttendance $r) {
                    $color = $r->status === 'present' ? 'success' : ($r->status === 'absent' ? 'danger' : 'warning text-dark');

                    return '<span class="badge bg-' . $color . ' text-uppercase">' . e($r->status) . '</span>';
                })
                ->addColumn('ot_eot', fn (DailyAttendance $r) => round($r->ot_minutes / 60, 2) . 'h / ' . round($r->eot_minutes / 60, 2) . 'h')
                ->addColumn('source_badge', fn (DailyAttendance $r) => '<span class="badge bg-light text-dark border">' . ($r->is_manual ? 'Manual' : 'Auto') . '</span>')
                ->addColumn('action', function (DailyAttendance $r) {
                    $payload = e(json_encode([
                        'employee_id' => $r->employee_id,
                        'employee_text' => ($r->employee?->employee_code ?? '') . ' - ' . ($r->employee?->full_name ?? ''),
                        'date' => $r->attendance_date?->format('Y-m-d'),
                        'status' => $r->status,
                        'in_time' => $r->in_time?->format('H:i') ?? '',
                        'out_time' => $r->out_time?->format('H:i') ?? '',
                        'ot_hours' => round($r->ot_minutes / 60, 2),
                        'eot_hours' => round($r->eot_minutes / 60, 2),
                    ]));

                    return '<button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 btn-edit-attn" data-attn="' . $payload . '"><i class="fa-solid fa-pen"></i></button>';
                })
                ->rawColumns(['employee_code', 'status', 'source_badge', 'action'])
                ->make(true);
        }

        $employees = Employee::where('company_id', $company->id)
            ->where('status', 'active')
            ->orderBy('employee_code')
            ->limit(25)
            ->get(['id', 'employee_code', 'first_name', 'last_name']);
        $shifts = Shift::where('company_id', $company->id)->where('is_active', true)->get(['id', 'name']);
        $units = Unit::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $branches = Branch::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $departments = Department::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $sections = Section::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(['id', 'name', 'department_id']);
        $lines = Line::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(['id', 'name', 'section_id']);

        return view('attendance.index', compact('company', 'date', 'employees', 'shifts', 'units', 'branches', 'departments', 'sections', 'lines'));
    }

    public function uploadFile(Request $request, TextFileAttendanceAdapter $adapter): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $request->validate(['file' => ['required', 'file', 'max:10240']]);
        $count = $adapter->ingest($company, file_get_contents($request->file('file')->getRealPath()));

        $this->permissionService->audit('attendance.file_imported', "Imported {$count} raw punches");

        return back()->with('success', "Imported {$count} attendance punch records.");
    }

    public function process(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'date' => ['nullable', 'date'],
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
            'employee_ids' => ['nullable', 'array'],
            'employee_ids.*' => ['integer', Rule::exists('employees', 'id')->where('company_id', $company->id)],
            'unit_id' => ['nullable', Rule::exists('units', 'id')->where('company_id', $company->id)],
            'branch_id' => ['nullable', Rule::exists('branches', 'id')->where('company_id', $company->id)],
            'department_id' => ['nullable', Rule::exists('departments', 'id')->where('company_id', $company->id)],
            'section_id' => ['nullable', Rule::exists('sections', 'id')->where('company_id', $company->id)],
            'line_id' => ['nullable', Rule::exists('lines', 'id')->where('company_id', $company->id)],
        ]);

        $fromDate = $validated['from_date'] ?? $validated['date'] ?? now()->toDateString();
        $toDate = $validated['to_date'] ?? $fromDate;
        $filters = array_filter([
            'employee_ids' => $validated['employee_ids'] ?? null,
            'unit_id' => $validated['unit_id'] ?? null,
            'branch_id' => $validated['branch_id'] ?? null,
            'department_id' => $validated['department_id'] ?? null,
            'section_id' => $validated['section_id'] ?? null,
            'line_id' => $validated['line_id'] ?? null,
        ]);

        $period = \Carbon\CarbonPeriod::create($fromDate, $toDate);
        $days = 0;
        $totalProcessed = 0;
        foreach ($period as $d) {
            $totalProcessed += $this->processor->processDate($company, $d->toDateString(), $filters);
            $days++;
        }

        $counts = DailyAttendance::where('company_id', $company->id)
            ->whereDate('attendance_date', $toDate)
            ->selectRaw('status, count(*) as cnt')
            ->groupBy('status')
            ->pluck('cnt', 'status');

        $rangeLabel = $fromDate === $toDate ? $fromDate : "{$fromDate} to {$toDate} ({$days} days)";
        $this->permissionService->audit('attendance.processed', "Processed attendance for {$rangeLabel} ({$totalProcessed} records)");

        return redirect()->route('attendance.index', ['date' => $toDate])
            ->with('success', "Processed {$rangeLabel} — {$toDate} summary: Present: " . ($counts['present'] ?? 0) . ", Late: " . ($counts['late'] ?? 0) . ", Weekend: " . ($counts['weekend'] ?? 0) . ", Leave: " . ($counts['leave'] ?? 0) . ", Absent: " . ($counts['absent'] ?? 0) . ".");
    }

    public function manualStore(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'employee_id' => ['required', Rule::exists('employees', 'id')->where('company_id', $company->id)],
            'attendance_date' => ['required', 'date'],
            'status' => ['required', 'in:present,late,half_day,absent,leave,holiday,weekend'],
            'in_time' => ['nullable', 'date_format:H:i'],
            'out_time' => ['nullable', 'date_format:H:i'],
            'ot_hours' => ['nullable', 'numeric', 'min:0'],
            'eot_hours' => ['nullable', 'numeric', 'min:0'],
            'ot_minutes' => ['nullable', 'integer', 'min:0'],
            'eot_minutes' => ['nullable', 'integer', 'min:0'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);

        $date = $validated['attendance_date'];
        $inDt = ! empty($validated['in_time']) ? "{$date} {$validated['in_time']}:00" : null;
        $outDt = ! empty($validated['out_time']) ? "{$date} {$validated['out_time']}:00" : null;
        $otMinutes = isset($validated['ot_hours'])
            ? (int) round((float) $validated['ot_hours'] * 60)
            : (int) ($validated['ot_minutes'] ?? 0);
        $eotMinutes = isset($validated['eot_hours'])
            ? (int) round((float) $validated['eot_hours'] * 60)
            : (int) ($validated['eot_minutes'] ?? 0);

        DailyAttendance::updateOrCreate(
            ['employee_id' => $validated['employee_id'], 'attendance_date' => $date],
            [
                'company_id' => $company->id,
                'status' => $validated['status'],
                'in_time' => $inDt,
                'out_time' => $outDt,
                'ot_minutes' => $otMinutes,
                'eot_minutes' => $eotMinutes,
                'is_manual' => true,
                'remarks' => $validated['remarks'] ?? 'Manual entry',
                'updated_by' => auth()->id(),
            ]
        );

        $this->permissionService->audit('attendance.manual_entry', "Manual {$validated['status']} entry for employee #{$validated['employee_id']} on {$date}");

        return redirect()->route('attendance.index', ['date' => $date])->with('success', 'Manual attendance saved.');
    }

    public function jobCard(Request $request): View
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $allowedModes = $this->allowedReportModes();
        $mode = $request->query('mode', $allowedModes[0] ?? 'actual');
        if (! in_array($mode, $allowedModes, true)) {
            abort(403, "You do not have permission for {$mode} report mode.");
        }

        $month = $request->query('month', now()->format('Y-m'));
        $fromDate = $request->query('from_date');
        $toDate = $request->query('to_date');
        $useDateRange = ! empty($fromDate) && ! empty($toDate);
        $employeeIds = array_values(array_filter((array) $request->query('employee_ids', [])));
        $singleId = $request->query('employee_id');
        if ($singleId && empty($employeeIds)) {
            $employeeIds = [(int) $singleId];
        }

        $unitId = $request->query('unit_id');
        $branchId = $request->query('branch_id');
        $deptId = $request->query('department_id');
        $secId = $request->query('section_id');
        $lineId = $request->query('line_id');

        $hasFilter = ! empty($employeeIds) || $unitId || $branchId || $deptId || $secId || $lineId;

        $targetEmployees = collect();
        if ($hasFilter) {
            $targetEmployees = Employee::with(['department:id,name', 'section:id,name', 'line:id,name', 'designation:id,name', 'shift:id,name'])
                ->where('company_id', $company->id)
                ->when(! empty($employeeIds), fn ($q) => $q->whereIn('id', $employeeIds))
                ->when(empty($employeeIds) && $unitId, fn ($q) => $q->where('unit_id', $unitId))
                ->when(empty($employeeIds) && $branchId, fn ($q) => $q->where('branch_id', $branchId))
                ->when(empty($employeeIds) && $deptId, fn ($q) => $q->where('department_id', $deptId))
                ->when(empty($employeeIds) && $secId, fn ($q) => $q->where('section_id', $secId))
                ->when(empty($employeeIds) && $lineId, fn ($q) => $q->where('line_id', $lineId))
                ->orderBy('employee_code')
                ->limit(100)
                ->get();
        } else {
            $firstEmp = Employee::with(['department:id,name', 'section:id,name', 'line:id,name', 'designation:id,name', 'shift:id,name'])
                ->where('company_id', $company->id)
                ->where('status', 'active')
                ->orderBy('employee_code')
                ->first();
            if ($firstEmp) {
                $targetEmployees = collect([$firstEmp]);
            }
        }

        $attendanceByEmp = collect();
        if ($targetEmployees->isNotEmpty()) {
            $attendanceByEmp = DailyAttendance::with('shift')
                ->whereIn('employee_id', $targetEmployees->pluck('id'))
                ->when($useDateRange, fn ($q) => $q->whereDate('attendance_date', '>=', $fromDate)->whereDate('attendance_date', '<=', $toDate))
                ->when(! $useDateRange, fn ($q) => $q->where('attendance_date', 'like', "{$month}%"))
                ->orderBy('attendance_date')
                ->get()
                ->groupBy('employee_id');
        }

        $cards = $targetEmployees->map(function (Employee $emp) use ($attendanceByEmp, $mode) {
            $empRows = $attendanceByEmp->get($emp->id, collect())->map(function (DailyAttendance $row) use ($mode) {
                $capped = $this->processor->applyReportModeCap($row, $mode);
                $row->setAttribute('display_out_time', $capped['out_time']);
                $row->setAttribute('display_ot_minutes', $capped['total_ot_minutes']);

                return $row;
            });

            $totalOtMin = (int) $empRows->sum('display_ot_minutes');

            return [
                'employee' => $emp,
                'rows' => $empRows,
                'summary' => [
                    'present' => $empRows->where('status', 'present')->count(),
                    'late' => $empRows->where('status', 'late')->count(),
                    'absent' => $empRows->where('status', 'absent')->count(),
                    'weekend' => $empRows->where('status', 'weekend')->count(),
                    'holiday' => $empRows->where('status', 'holiday')->count(),
                    'leave' => $empRows->where('status', 'leave')->count(),
                    'ot_hours' => round($totalOtMin / 60, 2),
                ],
            ];
        });

        $units = Unit::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $branches = Branch::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $departments = Department::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $sections = Section::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(['id', 'name', 'department_id']);
        $lines = Line::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(['id', 'name', 'section_id']);

        return view('attendance.job_card', compact(
            'company', 'cards', 'month', 'fromDate', 'toDate', 'useDateRange', 'mode', 'allowedModes',
            'units', 'branches', 'departments', 'sections', 'lines',
            'unitId', 'branchId', 'deptId', 'secId', 'lineId'
        ));
    }

    public function replaceDuty(): View
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $replacements = DutyReplacement::with([
            'originalEmployee:id,employee_code,first_name,last_name',
            'replacementEmployee:id,employee_code,first_name,last_name',
            'shift:id,name,start_time,end_time',
        ])
            ->where('company_id', $company->id)
            ->orderByDesc('duty_date')
            ->limit(100)
            ->get();

        $shifts = Shift::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(['id', 'name', 'start_time', 'end_time']);
        $dayReplacements = DayReplacement::with(['unit:id,name', 'branch:id,name', 'department:id,name', 'section:id,name', 'line:id,name'])
            ->where('company_id', $company->id)
            ->orderByDesc('working_date')
            ->limit(100)
            ->get();
        $units = Unit::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $branches = Branch::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $departments = Department::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $sections = Section::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(['id', 'name', 'department_id']);
        $lines = Line::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(['id', 'name', 'section_id']);

        return view('attendance.replace_duty', compact(
            'company', 'replacements', 'shifts', 'dayReplacements',
            'units', 'branches', 'departments', 'sections', 'lines'
        ));
    }

    public function storeDayReplace(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'working_date' => ['required', 'date'],
            'off_date' => ['required', 'date', 'different:working_date'],
            'unit_id' => ['nullable', Rule::exists('units', 'id')->where('company_id', $company->id)],
            'branch_id' => ['nullable', Rule::exists('branches', 'id')->where('company_id', $company->id)],
            'department_id' => ['nullable', Rule::exists('departments', 'id')->where('company_id', $company->id)],
            'section_id' => ['nullable', Rule::exists('sections', 'id')->where('company_id', $company->id)],
            'line_id' => ['nullable', Rule::exists('lines', 'id')->where('company_id', $company->id)],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        DayReplacement::create([
            'company_id' => $company->id,
            ...$validated,
            'created_by' => auth()->id(),
        ]);

        $this->permissionService->audit('attendance.day_replace', "General Duty {$validated['working_date']} <-> Off {$validated['off_date']}");

        return redirect()->route('attendance.replace-duty', ['tab' => 'tabDayReplace'])->with('success', 'Day Replace (General Duty) saved.');
    }

    public function destroyDayReplace(DayReplacement $dayReplacement): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company || $dayReplacement->company_id !== $company->id, 403);

        $dayReplacement->delete();

        return redirect()->route('attendance.replace-duty', ['tab' => 'tabDayReplace'])->with('success', 'Day Replace removed.');
    }

    public function storeReplaceDuty(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'duty_date' => ['required', 'date'],
            'original_employee_id' => ['required', Rule::exists('employees', 'id')->where('company_id', $company->id)],
            'replacement_employee_id' => ['required', 'different:original_employee_id', Rule::exists('employees', 'id')->where('company_id', $company->id)],
            'shift_id' => ['nullable', Rule::exists('shifts', 'id')->where('company_id', $company->id)],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $shiftId = $validated['shift_id'] ?? Employee::where('id', $validated['original_employee_id'])->value('shift_id');

        DutyReplacement::create([
            'company_id' => $company->id,
            'duty_date' => $validated['duty_date'],
            'original_employee_id' => $validated['original_employee_id'],
            'replacement_employee_id' => $validated['replacement_employee_id'],
            'shift_id' => $shiftId,
            'reason' => $validated['reason'] ?? null,
            'created_by' => auth()->id(),
        ]);

        $this->permissionService->audit('attendance.replace_duty', "Duty replacement on {$validated['duty_date']}: #{$validated['replacement_employee_id']} covering #{$validated['original_employee_id']}");

        return redirect()->route('attendance.replace-duty')->with('success', 'Duty replacement saved.');
    }

    public function destroyReplaceDuty(DutyReplacement $dutyReplacement): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company || $dutyReplacement->company_id !== $company->id, 403);

        $dutyReplacement->delete();

        return redirect()->route('attendance.replace-duty')->with('success', 'Duty replacement removed.');
    }

    /**
     * ZKTeco ADMS HTTP push endpoint (/iclock/cdata).
     */
    public function iclockCdata(Request $request, ZKTecoAdmsAdapter $adapter): Response
    {
        $sn = $request->query('SN');
        $device = $sn ? BiometricDevice::where('serial_number', $sn)->where('is_active', true)->first() : null;

        if (! $device) {
            return response('OK', 200);
        }

        if ($request->isMethod('post') && $request->query('table') === 'ATTLOG') {
            $count = $adapter->ingest($device->company_id ? Company::find($device->company_id) : null, [
                'sn' => $sn,
                'body' => $request->getContent(),
            ]);
            $device->update(['last_sync_at' => now()]);

            return response("OK: {$count}", 200);
        }

        return response('OK', 200);
    }

    /**
     * @return array<int, string>
     */
    private function allowedReportModes(): array
    {
        $user = auth()->user();
        $company = $this->permissionService->activeCompany();
        $all = ['actual', '7pm', '9pm', '10pm', '12am', 'all'];

        if ($user->hasRole('Super Admin') || $this->permissionService->userCan($user, 'mode.all', $company)) {
            return $all;
        }

        $allowed = array_values(array_filter(
            ['actual', '7pm', '9pm', '10pm', '12am'],
            fn (string $m) => $this->permissionService->userCan($user, "mode.{$m}", $company)
        ));

        return $allowed ?: ['7pm'];
    }
}
