@extends('layouts.app')

@section('title', 'Lunch Management')
@section('page-title', "Lunch Management — {$company->name}")

@section('content')
<ul class="nav nav-tabs mb-3" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabTodayLunch" type="button">Today's Lunch &amp; Manual</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabSubscribers" type="button">Subscribers ({{ $employees->where('active_lunch', true)->count() }})</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabPackages" type="button">Packages &amp; Menu</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabOffReq" type="button">On/Off &amp; Extra Requests</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabLunchVendors" type="button">Vendors &amp; Payments</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabLunchReport" type="button">Monthly Bill Report</button></li>
</ul>

<div class="tab-content">
    <!-- Today's Lunch & Manual Entry -->
    <div class="tab-pane fade show active" id="tabTodayLunch">
        <div class="row g-3">
            <div class="col-md-4">
                <div class="card mb-3"><div class="card-header bg-white fw-semibold">Generate Today's Lunch</div>
                    <div class="card-body">
                        <form action="{{ route('lunch.generate') }}" method="POST" class="d-flex gap-2">@csrf
                            <input type="date" name="lunch_date" value="{{ $date }}" class="form-control form-control-sm" required>
                            <button class="btn btn-primary btn-sm text-nowrap">Generate</button>
                        </form>
                    </div>
                </div>
                <div class="card"><div class="card-header bg-white fw-semibold">Manual Lunch Entry</div>
                    <div class="card-body">
                        <form action="{{ route('lunch.manual') }}" method="POST">@csrf
                            <select name="employee_id" class="form-select form-select-sm select2-employee mb-2" required>@foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->employee_code }} - {{ $e->full_name }}</option>@endforeach</select>
                            <select name="lunch_package_id" class="form-select form-select-sm mb-2"><option value="">-- Default Package --</option>@foreach($packages as $p)<option value="{{ $p->id }}">{{ $p->name }} (Emp: {{ $p->employee_payable }})</option>@endforeach</select>
                            <div class="row g-2 mb-2">
                                <div class="col-7"><input type="date" name="lunch_date" value="{{ $date }}" class="form-control form-control-sm" required></div>
                                <div class="col-5"><input type="number" name="qty" value="1" class="form-control form-control-sm" min="1" required></div>
                            </div>
                            <button class="btn btn-success btn-sm w-100">Save Manual Lunch</button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-md-8">
                <div class="card"><div class="card-header bg-white fw-semibold">Lunch Sheet ({{ $date }}) — Total Qty: {{ $entries->sum('qty') }}</div>
                    <div class="card-body">
                        <table id="lunchEntriesTable" class="table table-bordered table-sm w-100">
                            <thead><tr><th>Code</th><th>Employee</th><th>Package</th><th>Qty</th><th>Emp Bill</th><th>Subsidy</th><th>Type</th></tr></thead>
                            <tbody>@foreach($entries as $en)
                                <tr><td><code>{{ $en->employee?->employee_code }}</code></td><td>{{ $en->employee?->full_name }}</td><td>{{ $en->package?->name ?? '-' }}</td><td>{{ $en->qty }}</td><td>{{ $en->employee_amount }}</td><td>{{ $en->company_amount }}</td><td>{{ $en->is_manual ? 'Manual' : 'Auto' }}</td></tr>
                            @endforeach</tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Active Lunch Subscribers -->
    <div class="tab-pane fade" id="tabSubscribers">
        <div class="card"><div class="card-body">
            <table class="table table-bordered table-sm"><thead><tr><th>Code</th><th>Employee</th><th>Lunch Status</th><th>Toggle</th></tr></thead>
                <tbody>@foreach($employees as $e)
                    <tr><td><code>{{ $e->employee_code }}</code></td><td>{{ $e->full_name }}</td>
                        <td><span class="badge bg-{{ $e->active_lunch ? 'success' : 'secondary' }}">{{ $e->active_lunch ? 'Active' : 'Off' }}</span></td>
                        <td><form action="{{ route('lunch.subscribe', $e) }}" method="POST">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-primary py-0 px-2">{{ $e->active_lunch ? 'Turn Off' : 'Turn On' }}</button></form></td>
                    </tr>
                @endforeach</tbody>
            </table>
        </div></div>
    </div>

    <!-- Packages & Menu -->
    <div class="tab-pane fade" id="tabPackages">
        <div class="row g-3">
            <div class="col-md-4"><div class="card"><div class="card-header bg-white fw-semibold">Add Lunch Package</div><div class="card-body">
                <form action="{{ route('lunch.packages.store') }}" method="POST">@csrf
                    <input type="text" name="name" class="form-control form-control-sm mb-2" placeholder="Package Name *" required>
                    <select name="lunch_vendor_id" class="form-select form-select-sm mb-2"><option value="">-- Vendor --</option>@foreach($vendors as $v)<option value="{{ $v->id }}">{{ $v->name }}</option>@endforeach</select>
                    <textarea name="menu_items" class="form-control form-control-sm mb-2" rows="2" placeholder="Menu items (Rice, Chicken, Dal...)"></textarea>
                    <div class="row g-2 mb-2">
                        <div class="col-6"><label class="form-label small">Total Price *</label><input type="number" step="0.01" name="total_price" class="form-control form-control-sm" required></div>
                        <div class="col-6"><label class="form-label small">Co. Subsidy *</label><input type="number" step="0.01" name="company_subsidy" value="0" class="form-control form-control-sm" required></div>
                    </div>
                    <div class="form-check mb-2"><input type="checkbox" name="is_default" value="1" class="form-check-input" id="defPkg"><label class="form-check-label small" for="defPkg">Default Package</label></div>
                    <button class="btn btn-primary btn-sm w-100">Save Package</button>
                </form>
            </div></div></div>
            <div class="col-md-8"><div class="card"><div class="card-body">
                <table class="table table-bordered table-sm"><thead><tr><th>Package</th><th>Vendor</th><th>Menu</th><th>Total</th><th>Subsidy</th><th>Emp Payable</th></tr></thead>
                    <tbody>@foreach($packages as $p)<tr><td>{{ $p->name }}</td><td>{{ $p->vendor?->name ?? '-' }}</td><td class="small">{{ $p->menu_items }}</td><td>{{ $p->total_price }}</td><td>{{ $p->company_subsidy }}</td><td class="fw-bold">{{ $p->employee_payable }}</td></tr>@endforeach</tbody>
                </table>
            </div></div></div>
        </div>
    </div>

    <!-- On/Off & Extra Meal Requests -->
    <div class="tab-pane fade" id="tabOffReq">
        <div class="row g-3">
            <div class="col-md-4"><div class="card"><div class="card-header bg-white fw-semibold">Lunch Off / Extra Qty Request</div><div class="card-body">
                <form action="{{ route('lunch.off-requests.store') }}" method="POST">@csrf
                    <select name="employee_id" class="form-select form-select-sm select2-employee mb-2" required>@foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->full_name }}</option>@endforeach</select>
                    <input type="date" name="request_date" value="{{ $date }}" class="form-control form-control-sm mb-2" required>
                    <select name="request_type" class="form-select form-select-sm mb-2"><option value="off">Turn Off Meal</option><option value="extra">Request Extra Qty</option></select>
                    <input type="number" name="extra_qty" value="0" class="form-control form-control-sm mb-2" placeholder="Extra Qty">
                    <button class="btn btn-primary btn-sm w-100">Save Request</button>
                </form>
            </div></div></div>
            <div class="col-md-8"><div class="card"><div class="card-body">
                <table class="table table-bordered table-sm"><thead><tr><th>Date</th><th>Employee</th><th>Type</th><th>Extra Qty</th><th>Status</th></tr></thead>
                    <tbody>@foreach($offRequests as $r)<tr><td>{{ $r->request_date->format('Y-m-d') }}</td><td>{{ $r->employee?->full_name }}</td><td>{{ strtoupper($r->request_type) }}</td><td>{{ $r->extra_qty }}</td><td>{{ $r->status }}</td></tr>@endforeach</tbody>
                </table>
            </div></div></div>
        </div>
    </div>

    <!-- Vendors & Payments -->
    <div class="tab-pane fade" id="tabLunchVendors">
        <div class="row g-3">
            <div class="col-md-4">
                <div class="card mb-3"><div class="card-header bg-white fw-semibold">Add Lunch Vendor</div><div class="card-body">
                    <form action="{{ route('lunch.vendors.store') }}" method="POST">@csrf
                        <input type="text" name="name" class="form-control form-control-sm mb-2" placeholder="Vendor Name *" required>
                        <input type="text" name="phone" class="form-control form-control-sm mb-2" placeholder="Phone">
                        <button class="btn btn-primary btn-sm w-100">Add Vendor</button>
                    </form>
                </div></div>
                <div class="card"><div class="card-header bg-white fw-semibold">Vendor Payment</div><div class="card-body">
                    <form action="{{ route('lunch.payments.store') }}" method="POST">@csrf
                        <select name="lunch_vendor_id" class="form-select form-select-sm mb-2" required>@foreach($vendors as $v)<option value="{{ $v->id }}">{{ $v->name }}</option>@endforeach</select>
                        <input type="date" name="payment_date" value="{{ $date }}" class="form-control form-control-sm mb-2" required>
                        <input type="number" step="0.01" name="amount" class="form-control form-control-sm mb-2" placeholder="Amount *" required>
                        <button class="btn btn-success btn-sm w-100">Record Payment</button>
                    </form>
                </div></div>
            </div>
            <div class="col-md-8"><div class="card"><div class="card-body">
                <table class="table table-bordered table-sm"><thead><tr><th>Date</th><th>Vendor</th><th>Amount</th></tr></thead>
                    <tbody>@foreach($vendorPayments as $vp)<tr><td>{{ $vp->payment_date->format('Y-m-d') }}</td><td>{{ $vp->vendor?->name }}</td><td class="fw-bold">{{ number_format($vp->amount, 2) }}</td></tr>@endforeach</tbody>
                </table>
            </div></div></div>
        </div>
    </div>

    <!-- Monthly Bill Report -->
    <div class="tab-pane fade" id="tabLunchReport">
        <div class="card"><div class="card-header bg-white fw-semibold">Monthly Employee Lunch Bill ({{ $month }})</div>
            <div class="card-body">
                <table class="table table-bordered table-sm"><thead><tr><th>Employee</th><th>Total Meals</th><th>Employee Payable</th><th>Company Subsidy</th></tr></thead>
                    <tbody>@foreach($monthlyReport as $mr)<tr><td>{{ $mr['employee']?->full_name }}</td><td>{{ $mr['total_qty'] }}</td><td class="fw-bold">{{ number_format($mr['employee_payable'], 2) }}</td><td>{{ number_format($mr['company_subsidy'], 2) }}</td></tr>@endforeach</tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>document.addEventListener('DOMContentLoaded', () => $('#lunchEntriesTable').DataTable({ pageLength: 15 }));</script>
@endpush
