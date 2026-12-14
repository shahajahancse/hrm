<?php

namespace App\Http\Controllers;

use App\Models\ThemeSetting;
use App\Services\CompanyPermissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ThemeSettingController extends Controller
{
    public function __construct(private readonly CompanyPermissionService $permissionService) {}

    public function edit(): View
    {
        $company = $this->permissionService->activeCompany();
        $theme = ThemeSetting::resolveFor($company?->id);

        return view('theme.edit', compact('company', 'theme'));
    }

    public function update(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'app_title' => ['required', 'string', 'max:100'],
            'primary_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'sidebar_bg' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'sidebar_text' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'topbar_bg' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'layout_mode' => ['required', 'in:expanded,compact'],
        ]);

        ThemeSetting::updateOrCreate(
            ['company_id' => $company->id],
            $validated
        );

        $this->permissionService->audit('theme.updated', "Updated theme settings for {$company->name}");

        return redirect()->route('theme.edit')->with('success', 'Theme & branding settings saved.');
    }
}
