<?php

namespace App\Http\Controllers;

use App\Models\EmployeeFieldConfig;
use App\Services\CompanyPermissionService;
use App\Services\EmployeeFormConfigService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmployeeFormConfigController extends Controller
{
    public function __construct(
        private readonly CompanyPermissionService $permissionService,
        private readonly EmployeeFormConfigService $formConfigService
    ) {}

    public function index(): View
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $configs = $this->formConfigService->configsForCompany($company)->groupBy('tab_key');

        return view('employees.form_config', compact('company', 'configs'));
    }

    public function update(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $visibleIds = array_map('intval', $request->input('visible', []));
        $requiredIds = array_map('intval', $request->input('required', []));

        $configs = EmployeeFieldConfig::where('company_id', $company->id)->get();
        foreach ($configs as $cfg) {
            $isVisible = in_array($cfg->id, $visibleIds, true);
            $cfg->update([
                'is_visible' => $isVisible,
                'is_required' => $isVisible && in_array($cfg->id, $requiredIds, true),
            ]);
        }

        $this->permissionService->audit('employee_form.configured', "Updated employee form fields for {$company->name}");

        return redirect()->route('employee-form-config.index')->with('success', 'Employee form field configuration saved.');
    }
}
