<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\SnackDistribution;
use App\Models\SnackItem;
use App\Models\SnackVendor;
use App\Models\SnackVendorPayment;
use App\Services\CompanyPermissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SnackCurdController extends Controller
{
    public function __construct(private readonly CompanyPermissionService $permissionService) {}

    public function index(): View
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        return view('ops.snacks.index', [
            'company' => $company,
            'employees' => Employee::where('company_id', $company->id)->where('status', 'active')->orderBy('employee_code')->limit(25)->get(['id', 'employee_code', 'first_name', 'last_name']),
            'vendors' => SnackVendor::where('company_id', $company->id)->orderBy('name')->get(),
            'items' => SnackItem::with('vendor')->where('company_id', $company->id)->latest('entry_date')->get(),
            'distributions' => SnackDistribution::with(['item', 'employee'])->where('company_id', $company->id)->latest('snack_date')->limit(100)->get(),
            'payments' => SnackVendorPayment::with('vendor')->where('company_id', $company->id)->latest('payment_date')->limit(50)->get(),
        ]);
    }

    public function storeItem(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'snack_vendor_id' => ['nullable', Rule::exists('snack_vendors', 'id')->where('company_id', $company->id)],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:60'],
            'unit' => ['required', 'string', 'max:30'],
            'in_qty' => ['required', 'numeric', 'min:0.1'],
            'unit_price' => ['required', 'numeric', 'min:0'],
            'entry_date' => ['required', 'date'],
        ]);

        SnackItem::create(['company_id' => $company->id, ...$validated]);

        return back()->with('success', 'Snack / Curd item added to stock.');
    }

    public function distribute(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'snack_item_id' => ['required', Rule::exists('snack_items', 'id')->where('company_id', $company->id)],
            'employee_id' => ['required', Rule::exists('employees', 'id')->where('company_id', $company->id)],
            'snack_date' => ['required', 'date'],
            'qty' => ['required', 'numeric', 'min:0.1'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);

        $item = SnackItem::findOrFail($validated['snack_item_id']);
        $item->increment('out_qty', (float) $validated['qty']);

        SnackDistribution::create([
            'company_id' => $company->id,
            ...$validated,
            'total_cost' => round((float) $validated['qty'] * (float) $item->unit_price, 2),
        ]);

        return back()->with('success', 'Snack distributed & stock updated.');
    }

    public function storeVendor(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        SnackVendor::create(['company_id' => $company->id, ...$validated]);

        return back()->with('success', 'Snack vendor added.');
    }

    public function storePayment(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'snack_vendor_id' => ['required', Rule::exists('snack_vendors', 'id')->where('company_id', $company->id)],
            'payment_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:1'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);

        SnackVendorPayment::create(['company_id' => $company->id, ...$validated]);

        return back()->with('success', 'Snack vendor payment recorded.');
    }
}
