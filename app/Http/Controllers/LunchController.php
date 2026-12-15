<?php

namespace App\Http\Controllers;

use App\Models\DailyAttendance;
use App\Models\Employee;
use App\Models\LunchDailyEntry;
use App\Models\LunchOffRequest;
use App\Models\LunchPackage;
use App\Models\LunchVendor;
use App\Models\LunchVendorPayment;
use App\Services\CompanyPermissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LunchController extends Controller
{
    public function __construct(private readonly CompanyPermissionService $permissionService) {}

    public function index(Request $request): View
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $date = $request->query('date', now()->toDateString());
        $month = $request->query('month', now()->format('Y-m'));

        $entries = LunchDailyEntry::with(['employee', 'package'])
            ->where('company_id', $company->id)
            ->whereDate('lunch_date', $date)
            ->get();

        $monthlyReport = LunchDailyEntry::with('employee')
            ->where('company_id', $company->id)
            ->where('lunch_date', 'like', "{$month}%")
            ->get()
            ->groupBy('employee_id')
            ->map(fn ($rows) => [
                'employee' => $rows->first()->employee,
                'total_qty' => $rows->sum('qty'),
                'employee_payable' => $rows->sum('employee_amount'),
                'company_subsidy' => $rows->sum('company_amount'),
            ]);

        return view('ops.lunch.index', [
            'company' => $company,
            'date' => $date,
            'month' => $month,
            'employees' => Employee::where('company_id', $company->id)->where('status', 'active')->orderBy('employee_code')->limit(25)->get(['id', 'employee_code', 'first_name', 'last_name']),
            'vendors' => LunchVendor::where('company_id', $company->id)->orderBy('name')->get(),
            'packages' => LunchPackage::with('vendor')->where('company_id', $company->id)->orderBy('name')->get(),
            'entries' => $entries,
            'offRequests' => LunchOffRequest::with('employee')->where('company_id', $company->id)->latest('request_date')->limit(50)->get(),
            'vendorPayments' => LunchVendorPayment::with('vendor')->where('company_id', $company->id)->latest('payment_date')->limit(50)->get(),
            'monthlyReport' => $monthlyReport,
        ]);
    }

    public function generateToday(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $date = $request->input('lunch_date', now()->toDateString());
        $package = LunchPackage::where('company_id', $company->id)->where('is_default', true)->first()
            ?? LunchPackage::where('company_id', $company->id)->first();

        $empPay = (float) ($package?->employee_payable ?? 0);
        $coSub = (float) ($package?->company_subsidy ?? 0);

        $subscribers = Employee::where('company_id', $company->id)->where('status', 'active')->where('active_lunch', true)->get();
        $count = 0;

        foreach ($subscribers as $emp) {
            $offReq = LunchOffRequest::where('employee_id', $emp->id)
                ->whereDate('request_date', $date)
                ->where('status', 'approved')
                ->first();

            if ($offReq && $offReq->request_type === 'off') {
                continue;
            }

            // Check if present or no attendance yet (generate for active subscribers)
            $absent = DailyAttendance::where('employee_id', $emp->id)->whereDate('attendance_date', $date)->where('status', 'absent')->exists();
            if ($absent) {
                continue;
            }

            $qty = 1 + ($offReq && $offReq->request_type === 'extra' ? (int) $offReq->extra_qty : 0);

            LunchDailyEntry::updateOrCreate(
                ['employee_id' => $emp->id, 'lunch_date' => $date],
                [
                    'company_id' => $company->id,
                    'lunch_package_id' => $package?->id,
                    'qty' => $qty,
                    'employee_amount' => round($empPay * $qty, 2),
                    'company_amount' => round($coSub * $qty, 2),
                    'is_manual' => false,
                ]
            );
            $count++;
        }

        return back()->with('success', "Generated today's lunch for {$count} employee(s).");
    }

    public function storeManualEntry(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'employee_id' => ['required', Rule::exists('employees', 'id')->where('company_id', $company->id)],
            'lunch_package_id' => ['nullable', Rule::exists('lunch_packages', 'id')->where('company_id', $company->id)],
            'lunch_date' => ['required', 'date'],
            'qty' => ['required', 'integer', 'min:1'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);

        $pkg = ! empty($validated['lunch_package_id']) ? LunchPackage::find($validated['lunch_package_id']) : null;
        $empAmt = round((float) ($pkg?->employee_payable ?? 0) * (int) $validated['qty'], 2);
        $coAmt = round((float) ($pkg?->company_subsidy ?? 0) * (int) $validated['qty'], 2);

        LunchDailyEntry::updateOrCreate(
            ['employee_id' => $validated['employee_id'], 'lunch_date' => $validated['lunch_date']],
            [
                'company_id' => $company->id,
                'lunch_package_id' => $pkg?->id,
                'qty' => $validated['qty'],
                'employee_amount' => $empAmt,
                'company_amount' => $coAmt,
                'is_manual' => true,
                'remarks' => $validated['remarks'] ?? null,
            ]
        );

        return back()->with('success', 'Manual lunch entry saved.');
    }

    public function toggleSubscription(Employee $employee): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company || $employee->company_id !== $company->id, 403);

        $employee->update(['active_lunch' => ! $employee->active_lunch]);

        return back()->with('success', "Lunch subscription updated for {$employee->full_name}.");
    }

    public function storePackage(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'lunch_vendor_id' => ['nullable', Rule::exists('lunch_vendors', 'id')->where('company_id', $company->id)],
            'menu_items' => ['nullable', 'string'],
            'total_price' => ['required', 'numeric', 'min:0'],
            'company_subsidy' => ['required', 'numeric', 'min:0'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        if ($request->boolean('is_default')) {
            LunchPackage::where('company_id', $company->id)->update(['is_default' => false]);
        }

        LunchPackage::create([
            'company_id' => $company->id,
            ...$validated,
            'employee_payable' => max(0, (float) $validated['total_price'] - (float) $validated['company_subsidy']),
            'is_default' => $request->boolean('is_default'),
        ]);

        return back()->with('success', 'Lunch package saved.');
    }

    public function storeVendor(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
        ]);

        LunchVendor::create(['company_id' => $company->id, ...$validated]);

        return back()->with('success', 'Lunch vendor added.');
    }

    public function storeVendorPayment(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'lunch_vendor_id' => ['required', Rule::exists('lunch_vendors', 'id')->where('company_id', $company->id)],
            'payment_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:1'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);

        LunchVendorPayment::create(['company_id' => $company->id, ...$validated]);

        return back()->with('success', 'Vendor payment recorded.');
    }

    public function storeOffRequest(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'employee_id' => ['required', Rule::exists('employees', 'id')->where('company_id', $company->id)],
            'request_date' => ['required', 'date'],
            'request_type' => ['required', 'in:off,extra'],
            'extra_qty' => ['nullable', 'integer', 'min:0'],
        ]);

        LunchOffRequest::create([
            'company_id' => $company->id,
            ...$validated,
            'extra_qty' => $validated['extra_qty'] ?? 0,
            'status' => 'approved',
        ]);

        return back()->with('success', 'Lunch On/Off/Extra request recorded.');
    }
}
