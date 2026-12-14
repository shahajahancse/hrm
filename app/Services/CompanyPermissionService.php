<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class CompanyPermissionService
{
    public function activeCompany(): ?Company
    {
        $companyId = session('active_company_id') ?? Auth::user()?->company_id;

        return $companyId
            ? Company::find($companyId)
            : Company::where('is_active', true)->first();
    }

    /**
     * Two-tier permission check:
     * 1. Super Admin bypasses company ceiling.
     * 2. Company users must have BOTH Company License AND User Role/Direct Permission.
     */
    public function userCan(User $user, string $permission, ?Company $company = null): bool
    {
        if ($user->hasRole('Super Admin')) {
            return true;
        }

        $targetCompany = $company ?? $user->company;
        if (! $targetCompany || ! $targetCompany->is_active) {
            return false;
        }

        return $targetCompany->hasLicensedPermission($permission) && $user->can($permission);
    }

    /**
     * Sync Super Admin granted permissions to a company and prune revoked permissions from its roles.
     *
     * @param  array<int, int|string>  $permissionIds
     */
    public function syncCompanyPermissions(Company $company, array $permissionIds): void
    {
        $ids = array_map('intval', $permissionIds);
        $company->permissions()->sync($ids);

        // Prune any revoked permissions from company-scoped roles so ceiling is never violated.
        $companyRoles = Role::where('company_id', $company->id)->get();
        foreach ($companyRoles as $role) {
            $keptIds = $role->permissions()->whereIn('permissions.id', $ids)->pluck('permissions.id')->all();
            $role->syncPermissions($keptIds);
        }

        // Also prune revoked direct/single permissions from users of this company.
        foreach ($company->users as $user) {
            if ($user->permissions()->exists()) {
                $keptUserPermIds = $user->permissions()->whereIn('permissions.id', $ids)->pluck('permissions.id')->all();
                $user->syncPermissions($keptUserPermIds);
            }
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function audit(string $action, string $description, ?string $subjectType = null, ?int $subjectId = null): void
    {
        ActivityLog::create([
            'user_id' => Auth::id(),
            'company_id' => $this->activeCompany()?->id,
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'description' => $description,
            'ip_address' => Request::ip(),
        ]);
    }
}
