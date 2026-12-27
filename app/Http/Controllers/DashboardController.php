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

        $empAgg = Employee::when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->selectRaw("COUNT(*) as total, SUM(CASE WHEN gender = 'male' THEN 1 ELSE 0 END) as male, SUM(CASE WHEN gender = 'female' THEN 1 ELSE 0 END) as female")
            ->first();

        $attAgg = DailyAttendance::when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->whereDate('attendance_date', $today)
            ->selectRaw('status, COUNT(*) as cnt')
            ->groupBy('status')
            ->pluck('cnt', 'status');

        $stats = [
            'companies' => $companies->count(),
            'users' => User::when($companyId, fn ($q) => $q->where('company_id', $companyId))->count(),
            'roles' => Role::count(),
            'departments' => Department::when($companyId, fn ($q) => $q->where('company_id', $companyId))->count(),
            'sections' => Section::when($companyId, fn ($q) => $q->where('company_id', $companyId))->count(),
            'designations' => Designation::when($companyId, fn ($q) => $q->where('company_id', $companyId))->count(),
            'lines' => Line::when($companyId, fn ($q) => $q->where('company_id', $companyId))->count(),
            'employees_total' => (int) ($empAgg->total ?? 0),
            'employees_male' => (int) ($empAgg->male ?? 0),
            'employees_female' => (int) ($empAgg->female ?? 0),
            'present_today' => (int) (($attAgg['present'] ?? 0) + ($attAgg['late'] ?? 0)),
            'absent_today' => (int) ($attAgg['absent'] ?? 0),
            'leave_today' => (int) ($attAgg['leave'] ?? 0),
            'late_today' => (int) ($attAgg['late'] ?? 0),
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
