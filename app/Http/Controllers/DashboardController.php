<?php

namespace App\Http\Controllers;

use App\Models\Company;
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

        $stats = [
            'companies' => $companies->count(),
            'users' => User::when($activeCompany, fn ($q) => $q->where('company_id', $activeCompany->id))->count(),
            'roles' => Role::count(),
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
