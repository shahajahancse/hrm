<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Employee;
use App\Models\LunchSnackLog;
use App\Models\MeetingBooking;
use App\Models\MeetingRoom;
use App\Models\Requisition;
use App\Models\StoreItem;
use App\Models\StoreTransaction;
use App\Services\CompanyPermissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FacilityOpsController extends Controller
{
    public function __construct(private readonly CompanyPermissionService $permissionService) {}

    public function lunch(): View
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        return view('ops.lunch', [
            'company' => $company,
            'employees' => Employee::where('company_id', $company->id)->where('status', 'active')->orderBy('employee_code')->limit(25)->get(['id', 'employee_code', 'first_name', 'last_name']),
            'meals' => LunchSnackLog::with('employee')->where('company_id', $company->id)->latest('meal_date')->limit(100)->get(),
        ]);
    }

    public function meetingRooms(): View
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        return view('ops.meeting_rooms', [
            'company' => $company,
            'rooms' => MeetingRoom::where('company_id', $company->id)->orderBy('name')->get(),
            'bookings' => MeetingBooking::with(['room', 'user'])->where('company_id', $company->id)->latest('booking_date')->limit(50)->get(),
        ]);
    }

    public function lunchAndMeetings(): View
    {
        return $this->lunch();
    }

    public function storeMeal(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'employee_id' => ['required', Rule::exists('employees', 'id')->where('company_id', $company->id)],
            'meal_date' => ['required', 'date'],
            'meal_type' => ['required', 'in:lunch,snack_curd,iftar'],
            'quantity' => ['required', 'integer', 'min:1'],
            'unit_cost' => ['required', 'numeric', 'min:0'],
        ]);

        LunchSnackLog::create([
            'company_id' => $company->id,
            ...$validated,
            'total_cost' => round((int) $validated['quantity'] * (float) $validated['unit_cost'], 2),
        ]);

        return back()->with('success', 'Meal / Snack log recorded.');
    }

    public function storeMeetingRoom(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'capacity' => ['required', 'integer', 'min:1'],
        ]);

        MeetingRoom::create(['company_id' => $company->id, ...$validated]);

        return back()->with('success', 'Meeting room added.');
    }

    public function storeBooking(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'meeting_room_id' => ['required', Rule::exists('meeting_rooms', 'id')->where('company_id', $company->id)],
            'title' => ['required', 'string', 'max:255'],
            'booking_date' => ['required', 'date'],
            'start_time' => ['required'],
            'end_time' => ['required'],
        ]);

        MeetingBooking::create(['company_id' => $company->id, 'booked_by' => auth()->id(), ...$validated]);

        return back()->with('success', 'Meeting room booked.');
    }

    public function store(): View
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        return view('ops.store', [
            'company' => $company,
            'employees' => Employee::where('company_id', $company->id)->where('status', 'active')->orderBy('employee_code')->limit(25)->get(['id', 'employee_code', 'first_name', 'last_name']),
            'items' => StoreItem::where('company_id', $company->id)->orderBy('name')->get(),
            'transactions' => StoreTransaction::with(['item', 'employee'])->where('company_id', $company->id)->latest('txn_date')->limit(50)->get(),
        ]);
    }

    public function assets(): View
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        return view('ops.assets', [
            'company' => $company,
            'employees' => Employee::where('company_id', $company->id)->where('status', 'active')->orderBy('employee_code')->limit(25)->get(['id', 'employee_code', 'first_name', 'last_name']),
            'assets' => Asset::with('employee')->where('company_id', $company->id)->orderBy('name')->get(),
        ]);
    }

    public function requisitions(): View
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        return view('ops.requisitions', [
            'company' => $company,
            'employees' => Employee::where('company_id', $company->id)->where('status', 'active')->orderBy('employee_code')->limit(25)->get(['id', 'employee_code', 'first_name', 'last_name']),
            'requisitions' => Requisition::with('employee')->where('company_id', $company->id)->latest('req_date')->limit(50)->get(),
        ]);
    }

    public function storeAndAssets(): View
    {
        return $this->store();
    }

    public function storeItem(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['nullable', 'string', 'max:50'],
            'unit' => ['required', 'string', 'max:30'],
            'stock_qty' => ['required', 'integer', 'min:0'],
            'unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        StoreItem::create(['company_id' => $company->id, ...$validated]);

        return back()->with('success', 'Store item added.');
    }

    public function storeTransaction(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'store_item_id' => ['required', Rule::exists('store_items', 'id')->where('company_id', $company->id)],
            'employee_id' => ['nullable', Rule::exists('employees', 'id')->where('company_id', $company->id)],
            'txn_type' => ['required', 'in:in,out,return'],
            'quantity' => ['required', 'integer', 'min:1'],
            'txn_date' => ['required', 'date'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);

        $item = StoreItem::findOrFail($validated['store_item_id']);
        if ($validated['txn_type'] === 'out') {
            $item->decrement('stock_qty', (int) $validated['quantity']);
        } else {
            $item->increment('stock_qty', (int) $validated['quantity']);
        }

        StoreTransaction::create(['company_id' => $company->id, ...$validated]);

        return back()->with('success', 'Store transaction recorded.');
    }

    public function storeAsset(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'asset_code' => ['required', 'string', 'max:60'],
            'category' => ['required', 'string', 'max:60'],
            'assigned_employee_id' => ['nullable', Rule::exists('employees', 'id')->where('company_id', $company->id)],
        ]);

        Asset::create([
            'company_id' => $company->id,
            ...$validated,
            'assigned_date' => ! empty($validated['assigned_employee_id']) ? now()->toDateString() : null,
            'status' => ! empty($validated['assigned_employee_id']) ? 'assigned' : 'available',
        ]);

        return back()->with('success', 'Asset saved.');
    }

    public function storeRequisition(Request $request): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $validated = $request->validate([
            'employee_id' => ['required', Rule::exists('employees', 'id')->where('company_id', $company->id)],
            'req_type' => ['required', 'in:bill,mobile_bill,travel,store_purchase'],
            'title' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0'],
            'req_date' => ['required', 'date'],
            'details' => ['nullable', 'string'],
        ]);

        Requisition::create(['company_id' => $company->id, ...$validated]);

        return back()->with('success', 'Requisition submitted.');
    }

    public function approveRequisition(Requisition $requisition): RedirectResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company || $requisition->company_id !== $company->id, 403);

        $requisition->update(['status' => 'approved', 'approved_by' => auth()->id()]);

        return back()->with('success', 'Requisition approved.');
    }
}
