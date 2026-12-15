<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\User;
use App\Services\CompanyPermissionService;
use App\Services\RoleTemplateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class CompanyController extends Controller
{
    public function __construct(
        private readonly CompanyPermissionService $permissionService,
        private readonly RoleTemplateService $roleTemplateService
    ) {}

    public function index(): View
    {
        $companies = Company::withCount('permissions', 'users')->orderBy('name')->get();

        return view('companies.index', compact('companies'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:30', 'unique:companies,code'],
            'industry_type' => ['required', 'in:bank,garments,corporate,hybrid'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'admin_name' => ['nullable', 'string', 'max:255'],
            'admin_email' => ['nullable', 'required_with:admin_password', 'email', 'max:255', 'unique:users,email'],
            'admin_password' => ['nullable', 'required_with:admin_email', 'string', 'min:6'],
        ]);

        $companyData = collect($validated)->only(['name', 'code', 'industry_type', 'email', 'phone', 'address'])->all();
        $companyData['settings'] = [
            'features' => Company::defaultFeaturesForIndustry($validated['industry_type']),
        ];

        $company = Company::create($companyData);
        $this->roleTemplateService->seedForCompany($company);

        if (! empty($validated['admin_email']) && ! empty($validated['admin_password'])) {
            $adminUser = User::create([
                'company_id' => $company->id,
                'employee_code' => $company->code.'-ADM',
                'name' => $validated['admin_name'] ?: "{$company->name} Admin",
                'email' => $validated['admin_email'],
                'password' => Hash::make($validated['admin_password']),
                'is_active' => true,
            ]);
            $adminUser->assignRole(
                Role::where('company_id', $company->id)->where('name', 'Company Admin')->firstOrFail()
            );
        }

        $this->permissionService->audit('company.created', "Created company {$company->name}", Company::class, $company->id);

        return redirect()->route('companies.index')->with('success', 'Company created successfully.');
    }

    public function update(Request $request, Company $company): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'industry_type' => ['required', 'in:bank,garments,corporate,hybrid'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active');
        $company->update($validated);

        $this->permissionService->audit('company.updated', "Updated company {$company->name}", Company::class, $company->id);

        return redirect()->route('companies.index')->with('success', 'Company updated successfully.');
    }

    public function editPermissions(Company $company): View
    {
        $permissions = Permission::orderBy('name')->get()->groupBy(
            fn (Permission $p) => explode('.', $p->name)[0] ?? 'general'
        );
        $grantedIds = $company->permissions()->pluck('permissions.id')->all();

        return view('companies.permissions', compact('company', 'permissions', 'grantedIds'));
    }

    public function syncPermissions(Request $request, Company $company): RedirectResponse
    {
        $validated = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['integer', 'exists:permissions,id'],
        ]);

        $this->permissionService->syncCompanyPermissions($company, $validated['permissions'] ?? []);
        $this->permissionService->audit(
            'company.permissions_synced',
            "Updated licensed permissions for {$company->name}",
            Company::class,
            $company->id
        );

        return redirect()->route('companies.index')->with('success', "Licensed permissions updated for {$company->name}.");
    }
}
