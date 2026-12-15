<?php

namespace App\Http\Controllers;

use App\Models\BiometricDevice;
use App\Models\Branch;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\LeaveSetting;
use App\Models\Line;
use App\Models\RamadanSchedule;
use App\Models\Section;
use App\Models\Shift;
use App\Models\ShiftRoster;
use App\Models\Unit;
use App\Services\CompanyPermissionService;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ShiftHolidayController extends Controller
{
    public function __construct(private readonly CompanyPermissionService $permissionService) {}

    public function index(): View
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        return view('attendance.shifts', [
            'company' => $company,
            'shifts' => Shift::with(['unit', 'branch'])->where('company_id', $company->id)->orderBy('name')->get(),
            'holidays' => Holiday::where('company_id', $company->id)->orderByDesc('holiday_date')->get(),
            'devices' => BiometricDevice::where('company_id', $company->id)->orderBy('name')->get(),
            'units' => Unit::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(),
            'branches' => Branch::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(),
            'departments' => Department::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(),
            'sections' => Section::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(),
            'lines' => Line::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(),
            'employees' => Employee::where('company_id', $company->id)->where('status', 'active')->orderBy('employee_code')->limit(25)->get(['id', 'employee_code', 'first_name', 'last_name']),
            'rosters' => ShiftRoster::with(['employee', 'shift'])->where('company_id', $company->id)->latest('roster_date')->limit(80)->get(),
            'ramadanSchedules' => RamadanSchedule::with(['shift', 'unit', 'branch'])->where('company_id', $company->id)->latest('from_date')->get(),
            'leaveSetting' => LeaveSetting::where('company_id', $company->id)->first(),
        ]);
    }

    public function storeShift(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['nullable', 'string', 'max:30'],
            'unit_id' => ['nullable', Rule::exists('units', 'id')->where('company_id', $company->id)],
            'branch_id' => ['nullable', Rule::exists('branches', 'id')->where('company_id', $company->id)],
            'in_start' => ['required'],
            'start_time' => ['required'],
            'late_start' => ['required'],
            'in_end' => ['required'],
            'lunch_time' => ['nullable'],
            'lunch_minute' => ['nullable', 'integer', 'min:0'],
            'out_start' => ['required'],
            'end_time' => ['required'],
            'out_end' => ['required'],
            'is_night_shift' => ['nullable', 'boolean'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        if ($request->boolean('is_default')) {
            Shift::where('company_id', $company->id)->update(['is_default' => false]);
        }

        $grace = (int) Carbon::parse($validated['start_time'])->diffInMinutes(Carbon::parse($validated['late_start']), false);

        Shift::create([
            'company_id' => $company->id,
            ...$validated,
            'grace_minutes' => max(0, $grace),
            'lunch_minute' => $validated['lunch_minute'] ?? 60,
            'is_night_shift' => $request->boolean('is_night_shift'),
            'is_default' => $request->boolean('is_default'),
        ]);

        return redirect()->route('shifts.index')->with('success', 'Shift schedule created.');
    }

    public function updateShift(Request $request, Shift $shift): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company || $shift->company_id !== $company->id, 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['nullable', 'string', 'max:30'],
            'unit_id' => ['nullable', Rule::exists('units', 'id')->where('company_id', $company->id)],
            'branch_id' => ['nullable', Rule::exists('branches', 'id')->where('company_id', $company->id)],
            'in_start' => ['required'],
            'start_time' => ['required'],
            'late_start' => ['required'],
            'in_end' => ['required'],
            'lunch_time' => ['nullable'],
            'lunch_minute' => ['nullable', 'integer', 'min:0'],
            'out_start' => ['required'],
            'end_time' => ['required'],
            'out_end' => ['required'],
            'is_night_shift' => ['nullable', 'boolean'],
            'is_default' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if ($request->boolean('is_default')) {
            Shift::where('company_id', $company->id)->where('id', '!=', $shift->id)->update(['is_default' => false]);
        }

        $grace = (int) Carbon::parse($validated['start_time'])->diffInMinutes(Carbon::parse($validated['late_start']), false);

        $shift->update([
            ...$validated,
            'grace_minutes' => max(0, $grace),
            'lunch_minute' => $validated['lunch_minute'] ?? 60,
            'is_night_shift' => $request->boolean('is_night_shift'),
            'is_default' => $request->boolean('is_default'),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('shifts.index')->with('success', 'Shift schedule updated.');
    }

    public function destroyShift(Shift $shift): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company || $shift->company_id !== $company->id, 403);

        $shift->delete();

        return redirect()->route('shifts.index')->with('success', 'Shift schedule deleted.');
    }

    public function destroyHoliday(Holiday $holiday): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company || $holiday->company_id !== $company->id, 403);

        $holiday->delete();

        return redirect()->route('shifts.index')->with('success', 'Holiday deleted.');
    }

    public function destroyDevice(BiometricDevice $device): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company || $device->company_id !== $company->id, 403);

        $device->delete();

        return redirect()->route('shifts.index')->with('success', 'Biometric device deleted.');
    }

    public function storeHoliday(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'holiday_date' => ['required', 'date'],
            'type' => ['required', 'in:general,government,work_off'],
        ]);

        Holiday::create(['company_id' => $company->id, ...$validated]);

        return redirect()->route('shifts.index')->with('success', 'Holiday added.');
    }

    public function storeRoster(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'shift_id' => ['required', Rule::exists('shifts', 'id')->where('company_id', $company->id)],
            'rotation_shift_ids' => ['nullable', 'array'],
            'rotation_shift_ids.*' => ['integer', Rule::exists('shifts', 'id')->where('company_id', $company->id)],
            'rotate_every_days' => ['nullable', 'integer', 'min:1', 'max:31'],
            'from_date' => ['required', 'date'],
            'to_date' => ['required', 'date', 'after_or_equal:from_date'],
            'employee_id' => ['nullable', Rule::exists('employees', 'id')->where('company_id', $company->id)],
            'unit_id' => ['nullable', Rule::exists('units', 'id')->where('company_id', $company->id)],
            'branch_id' => ['nullable', Rule::exists('branches', 'id')->where('company_id', $company->id)],
            'department_id' => ['nullable', Rule::exists('departments', 'id')->where('company_id', $company->id)],
            'section_id' => ['nullable', Rule::exists('sections', 'id')->where('company_id', $company->id)],
            'line_id' => ['nullable', Rule::exists('lines', 'id')->where('company_id', $company->id)],
            'off_weekday' => ['nullable', 'integer', 'between:0,6'], // 5 = Friday
            'set_as_default_shift' => ['nullable', 'boolean'],
        ]);

        $employees = Employee::where('company_id', $company->id)
            ->where('status', 'active')
            ->when($validated['employee_id'] ?? null, fn ($q, $id) => $q->where('id', $id))
            ->when($validated['unit_id'] ?? null, fn ($q, $id) => $q->where('unit_id', $id))
            ->when($validated['branch_id'] ?? null, fn ($q, $id) => $q->where('branch_id', $id))
            ->when($validated['department_id'] ?? null, fn ($q, $id) => $q->where('department_id', $id))
            ->when($validated['section_id'] ?? null, fn ($q, $id) => $q->where('section_id', $id))
            ->when($validated['line_id'] ?? null, fn ($q, $id) => $q->where('line_id', $id))
            ->get();

        $period = CarbonPeriod::create($validated['from_date'], $validated['to_date']);
        $offDay = isset($validated['off_weekday']) && $validated['off_weekday'] !== '' ? (int) $validated['off_weekday'] : null;

        $rotationPool = ! empty($validated['rotation_shift_ids'])
            ? array_values(array_map('intval', $validated['rotation_shift_ids']))
            : [(int) $validated['shift_id']];
        $rotateEvery = max(1, (int) ($validated['rotate_every_days'] ?? 7));

        foreach ($employees as $emp) {
            if ($request->boolean('set_as_default_shift')) {
                $emp->update(['shift_id' => $validated['shift_id']]);
            }
            $dayIndex = 0;
            foreach ($period as $date) {
                $poolIdx = intdiv($dayIndex, $rotateEvery) % count($rotationPool);
                ShiftRoster::updateOrCreate(
                    ['employee_id' => $emp->id, 'roster_date' => $date->toDateString()],
                    [
                        'company_id' => $company->id,
                        'shift_id' => $rotationPool[$poolIdx],
                        'is_off_day' => $offDay !== null && $date->dayOfWeek === $offDay,
                    ]
                );
                $dayIndex++;
            }
        }

        return redirect()->route('shifts.index')->with('success', "Shift roster assigned for {$employees->count()} employee(s).");
    }

    public function storeDevice(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'serial_number' => ['required', 'string', 'max:100', 'unique:biometric_devices,serial_number'],
            'ip_address' => ['nullable', 'ip'],
            'protocol' => ['required', 'in:zkteco_adms,zkteco_tcp,file_import'],
        ]);

        BiometricDevice::create(['company_id' => $company->id, ...$validated]);

        return redirect()->route('shifts.index')->with('success', 'Biometric device registered.');
    }

    public function storeLeaveSetting(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'late_days_threshold' => ['required', 'integer', 'min:1'],
            'deduct_days' => ['required', 'numeric', 'min:0.25'],
            'deduct_from' => ['required', 'in:leave,salary'],
        ]);

        LeaveSetting::updateOrCreate(
            ['company_id' => $company->id],
            [...$validated, 'is_active' => true]
        );

        return redirect()->route('shifts.index')->with('success', 'Late-to-Leave deduction setting saved.');
    }

    public function storeRamadan(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'shift_id' => ['required', Rule::exists('shifts', 'id')->where('company_id', $company->id)],
            'unit_id' => ['nullable', Rule::exists('units', 'id')->where('company_id', $company->id)],
            'branch_id' => ['nullable', Rule::exists('branches', 'id')->where('company_id', $company->id)],
            'from_date' => ['required', 'date'],
            'to_date' => ['required', 'date', 'after_or_equal:from_date'],
            'iftar_break_minutes' => ['nullable', 'integer', 'min:0'],
            'override_roster' => ['nullable', 'boolean'],
        ]);

        RamadanSchedule::create([
            'company_id' => $company->id,
            ...$validated,
            'iftar_break_minutes' => $validated['iftar_break_minutes'] ?? 0,
            'override_roster' => $request->boolean('override_roster', true),
            'is_active' => true,
        ]);

        return redirect()->route('shifts.index')->with('success', 'Ramadan / Seasonal schedule saved.');
    }

    public function destroyRamadan(RamadanSchedule $ramadanSchedule): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company || $ramadanSchedule->company_id !== $company->id, 403);

        $ramadanSchedule->delete();

        return redirect()->route('shifts.index')->with('success', 'Ramadan / Seasonal schedule deleted.');
    }
}
