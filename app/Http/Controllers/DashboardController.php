<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\DailyAttendance;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\Line;
use App\Models\Section;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $activeCompany = $this->resolveActiveCompany($request);
        $companies = Company::where('is_active', true)->orderBy('name')->get();

        $companyId = $activeCompany?->id;
        $today = now()->toDateString();

        $employeeBase = Employee::when($companyId, fn ($q) => $q->where('company_id', $companyId));
        $attendanceBase = DailyAttendance::when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->whereDate('attendance_date', $today);

        $stats = [
            'companies' => $companies->count(),
            'users' => User::when($companyId, fn ($q) => $q->where('company_id', $companyId))->count(),
            'roles' => Role::count(),
            'departments' => Department::when($companyId, fn ($q) => $q->where('company_id', $companyId))->count(),
            'sections' => Section::when($companyId, fn ($q) => $q->where('company_id', $companyId))->count(),
            'designations' => Designation::when($companyId, fn ($q) => $q->where('company_id', $companyId))->count(),
            'lines' => Line::when($companyId, fn ($q) => $q->where('company_id', $companyId))->count(),
            'employees_total' => (clone $employeeBase)->count(),
            'employees_male' => (clone $employeeBase)->where('gender', 'male')->count(),
            'employees_female' => (clone $employeeBase)->where('gender', 'female')->count(),
            'present_today' => (clone $attendanceBase)->whereIn('status', ['present', 'late'])->count(),
            'absent_today' => (clone $attendanceBase)->where('status', 'absent')->count(),
            'leave_today' => (clone $attendanceBase)->where('status', 'leave')->count(),
            'late_today' => (clone $attendanceBase)->where('status', 'late')->count(),
        ];

        return view('dashboard', compact('activeCompany', 'companies', 'stats'));
    }

    public function switchCompany(Request $request): RedirectResponse
    {
        abort_if(! Auth::user()?->hasRole('Super Admin'), 403, 'Only Super Admin can switch company context.');

        $request->validate([
            'company_id' => ['required', 'exists:companies,id'],
        ]);

        $request->session()->put('active_company_id', (int) $request->input('company_id'));

        return back()->with('success', 'Active company context switched successfully.');
    }

    private function resolveActiveCompany(Request $request): ?Company
    {
        $companyId = $request->session()->get('active_company_id') ?? Auth::user()?->company_id;

        return $companyId
            ? Company::find($companyId)
            : Company::where('is_active', true)->first();
    }
}
