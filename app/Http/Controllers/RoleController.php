<?php

namespace App\Http\Controllers;

use App\Services\CompanyPermissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleController extends Controller
{
    public function __construct(private readonly CompanyPermissionService $permissionService) {}

    public function index(): View
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404, 'No active company selected.');

        $roles = Role::with('permissions')
            ->where('company_id', $company->id)
            ->orderBy('name')
            ->get();

        // Ceiling: Company Admin can only see/assign permissions licensed to this company
        $availablePermissions = auth()->user()->hasRole('Super Admin')
            ? Permission::orderBy('name')->get()
            : $company->permissions()->orderBy('name')->get();

        $groupedPermissions = $availablePermissions->groupBy(
            fn (Permission $p) => explode('.', $p->name)[0] ?? 'general'
        );

        return view('roles.index', compact('company', 'roles', 'groupedPermissions'));
    }

    public function store(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $allowedPermissionIds = $company->permissions()->pluck('permissions.id')->all();

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::notIn(['Super Admin']),
                Rule::unique('roles', 'name')->where('company_id', $company->id)->where('guard_name', 'web'),
            ],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['integer', Rule::in($allowedPermissionIds)],
        ]);

        $role = Role::create([
            'company_id' => $company->id,
            'name' => $validated['name'],
            'guard_name' => 'web',
        ]);

        $role->syncPermissions($validated['permissions'] ?? []);
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $this->permissionService->audit('role.created', "Created role {$role->name} for {$company->name}", Role::class, $role->id);

        return redirect()->route('roles.index')->with('success', 'Role created successfully.');
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company || $role->company_id !== $company->id, 403);

        $allowedPermissionIds = $company->permissions()->pluck('permissions.id')->all();

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::notIn(['Super Admin']),
                Rule::unique('roles', 'name')->where('company_id', $company->id)->where('guard_name', 'web')->ignore($role->id),
            ],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['integer', Rule::in($allowedPermissionIds)],
        ]);

        $role->update(['name' => $validated['name']]);
        $role->syncPermissions($validated['permissions'] ?? []);
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $this->permissionService->audit('role.updated', "Updated role {$role->name} for {$company->name}", Role::class, $role->id);

        return redirect()->route('roles.index')->with('success', 'Role updated successfully.');
    }
}
