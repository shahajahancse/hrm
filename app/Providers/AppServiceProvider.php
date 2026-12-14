<?php

namespace App\Providers;

use App\Services\CompanyPermissionService;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Blade::if('companyCan', function (string $permission): bool {
            $user = auth()->user();
            if (! $user) {
                return false;
            }

            $service = app(CompanyPermissionService::class);

            return $service->userCan($user, $permission, $service->activeCompany());
        });

        // Sidebar menu visibility: respects the active company's license even for Super Admin
        Blade::if('menuCan', function (string $permission): bool {
            $user = auth()->user();
            if (! $user) {
                return false;
            }

            $service = app(CompanyPermissionService::class);
            $company = $service->activeCompany();

            if ($user->hasRole('Super Admin')) {
                return $company ? $company->hasLicensedPermission($permission) : true;
            }

            return $service->userCan($user, $permission, $company);
        });
    }
}
