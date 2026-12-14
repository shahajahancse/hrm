<?php

namespace App\Http\Middleware;

use App\Services\CompanyPermissionService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCompanyPermission
{
    public function __construct(private readonly CompanyPermissionService $permissionService) {}

    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();
        if (! $user) {
            abort(403, 'Unauthorized.');
        }

        if (! $this->permissionService->userCan($user, $permission, $this->permissionService->activeCompany())) {
            abort(403, 'You do not have company or role permission to access this resource.');
        }

        return $next($request);
    }
}
