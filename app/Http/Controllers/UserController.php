<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\CompanyPermissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Yajra\DataTables\Facades\DataTables;

class UserController extends Controller
{
    public function __construct(private readonly CompanyPermissionService $permissionService) {}

    public function index(Request $request): View|JsonResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        if ($request->ajax()) {
            $authId = auth()->id();
            $query = User::query()
                ->with(['roles:id,name', 'permissions:id,name'])
                ->where('company_id', $company->id)
                ->select('users.*');

            return DataTables::eloquent($query)
                ->addIndexColumn()
                ->editColumn('employee_code', fn (User $u) => '<code>' . e($u->employee_code ?? '-') . '</code>')
                ->addColumn('role_badges', function (User $u) {
                    $badges = $u->roles->map(fn ($r) => '<span class="badge bg-primary">' . e($r->name) . '</span>')->implode(' ');
                    if ($u->permissions->count() > 0) {
                        $badges .= ' <span class="badge bg-info text-dark">+' . $u->permissions->count() . ' direct</span>';
                    }

                    return $badges ?: '-';
                })
                ->editColumn('is_active', fn (User $u) => '<span class="badge ' . ($u->is_active ? 'bg-success' : 'bg-danger') . '">' . ($u->is_active ? 'Active' : 'Inactive') . '</span>')
                ->addColumn('actions', function (User $u) use ($authId) {
                    $btn = '<a href="' . route('users.permissions', $u) . '" class="btn btn-sm btn-outline-primary py-0 px-2" title="Single / Direct Permissions"><i class="fa-solid fa-user-lock"></i> Direct Perms</a>';
                    if ($u->id !== $authId) {
                        $label = $u->is_active ? 'Deactivate' : 'Activate';
                        $btn .= ' <form action="' . route('users.toggle', $u) . '" method="POST" class="d-inline">'
                            . csrf_field() . method_field('PATCH')
                            . '<button type="submit" class="btn btn-sm btn-outline-secondary py-0 px-2">' . $label . '</button></form>';
                    }

                    return $btn;
                })
                ->rawColumns(['employee_code', 'role_badges', 'is_active', 'actions'])
                ->make(true);
        }

        $roles = Role::where('company_id', $company->id)->orderBy('name')->get();

        return view('users.index', compact('company', 'roles'));
    }

    public function store(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'employee_code' => ['nullable', 'string', 'max:50', 'unique:users,employee_code'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:6'],
            'role_id' => [
                'required',
                Rule::exists('roles', 'id')->where('company_id', $company->id),
            ],
        ]);

        $user = User::create([
            'company_id' => $company->id,
            'employee_code' => $validated['employee_code'] ?? null,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'password' => Hash::make($validated['password']),
            'is_active' => true,
        ]);

        $role = Role::findOrFail($validated['role_id']);
        $user->syncRoles([$role->name]);

        $this->permissionService->audit('user.created', "Created user {$user->email}", User::class, $user->id);

        return redirect()->route('users.index')->with('success', 'User created successfully.');
    }

    public function toggleStatus(User $user): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company || $user->company_id !== $company->id, 403);
        abort_if($user->id === auth()->id(), 403, 'You cannot deactivate your own account.');

        $user->update(['is_active' => ! $user->is_active]);
        $this->permissionService->audit('user.status_toggled', "Toggled active status for {$user->email}", User::class, $user->id);

        return redirect()->route('users.index')->with('success', 'User status updated.');
    }

    public function editPermissions(User $user): View
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company || $user->company_id !== $company->id, 403);

        $availablePermissions = auth()->user()->hasRole('Super Admin')
            ? Permission::orderBy('name')->get()
            : $company->permissions()->orderBy('name')->get();

        $groupedPermissions = $availablePermissions->groupBy(
            fn (Permission $p) => explode('.', $p->name)[0] ?? 'general'
        );

        $rolePermissionIds = $user->getPermissionsViaRoles()->pluck('id')->all();
        $directPermissionIds = $user->permissions()->pluck('id')->all();

        return view('users.permissions', compact(
            'company',
            'user',
            'groupedPermissions',
            'rolePermissionIds',
            'directPermissionIds'
        ));
    }

    public function syncPermissions(Request $request, User $user): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company || $user->company_id !== $company->id, 403);

        $allowedPermissionIds = auth()->user()->hasRole('Super Admin')
            ? Permission::pluck('id')->all()
            : $company->permissions()->pluck('permissions.id')->all();

        $validated = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['integer', Rule::in($allowedPermissionIds)],
        ]);

        $user->syncPermissions($validated['permissions'] ?? []);
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $this->permissionService->audit(
            'user.direct_permissions_synced',
            "Updated direct permissions for {$user->email}",
            User::class,
            $user->id
        );

        return redirect()->route('users.index')->with('success', "Direct permissions updated for {$user->name}.");
    }
}
