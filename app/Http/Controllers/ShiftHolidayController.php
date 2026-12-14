<?php

namespace App\Http\Controllers;

use App\Models\BiometricDevice;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\Shift;
use App\Models\ShiftRoster;
use App\Services\CompanyPermissionService;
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
            'shifts' => Shift::where('company_id', $company->id)->orderBy('name')->get(),
            'holidays' => Holiday::where('company_id', $company->id)->orderByDesc('holiday_date')->get(),
            'devices' => BiometricDevice::where('company_id', $company->id)->orderBy('name')->get(),
            'employees' => Employee::where('company_id', $company->id)->where('status', 'active')->orderBy('employee_code')->get(),
            'rosters' => ShiftRoster::with(['employee', 'shift'])->where('company_id', $company->id)->latest('roster_date')->limit(50)->get(),
        ]);
    }

    public function storeShift(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['nullable', 'string', 'max:30'],
            'start_time' => ['required'],
            'end_time' => ['required'],
            'grace_minutes' => ['required', 'integer', 'min:0'],
            'is_night_shift' => ['nullable', 'boolean'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        if ($request->boolean('is_default')) {
            Shift::where('company_id', $company->id)->update(['is_default' => false]);
        }

        Shift::create([
            'company_id' => $company->id,
            ...$validated,
            'is_night_shift' => $request->boolean('is_night_shift'),
            'is_default' => $request->boolean('is_default'),
        ]);

        return redirect()->route('shifts.index')->with('success', 'Shift created.');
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
            'employee_id' => ['required', Rule::exists('employees', 'id')->where('company_id', $company->id)],
            'shift_id' => ['required', Rule::exists('shifts', 'id')->where('company_id', $company->id)],
            'roster_date' => ['required', 'date'],
            'is_off_day' => ['nullable', 'boolean'],
        ]);

        ShiftRoster::updateOrCreate(
            ['employee_id' => $validated['employee_id'], 'roster_date' => $validated['roster_date']],
            [
                'company_id' => $company->id,
                'shift_id' => $validated['shift_id'],
                'is_off_day' => $request->boolean('is_off_day'),
            ]
        );

        return redirect()->route('shifts.index')->with('success', 'Shift roster saved.');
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
}
