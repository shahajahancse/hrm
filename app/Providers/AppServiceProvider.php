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
    }
}
