<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\LoginHistory;
use App\Services\CompanyPermissionService;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function __construct(private readonly CompanyPermissionService $permissionService) {}

    public function index(): View
    {
        $company = $this->permissionService->activeCompany();
        $isSuperAdmin = auth()->user()->hasRole('Super Admin');

        $activities = ActivityLog::with('user')
            ->when(! $isSuperAdmin && $company, fn ($q) => $q->where('company_id', $company->id))
            ->latest()
            ->limit(100)
            ->get();

        $logins = LoginHistory::with('user')
            ->when(! $isSuperAdmin && $company, fn ($q) => $q->where('company_id', $company->id))
            ->latest('logged_in_at')
            ->limit(100)
            ->get();

        return view('audit.index', compact('activities', 'logins', 'company'));
    }
}
