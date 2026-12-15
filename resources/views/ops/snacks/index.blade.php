@extends('layouts.app')

@section('title', 'Snacks & Curd Management')
@section('page-title', "Snacks & Curd Management — {$company->name}")

@section('content')
<ul class="nav nav-tabs mb-3" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabSnackDist" type="button">Today's Distribution</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabSnackStock" type="button">Items &amp; Stock</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabSnackVendors" type="button">Vendors &amp; Payments</button></li>
</ul>

<div class="tab-content">
    <!-- Daily Distribution -->
    <div class="tab-pane fade show active" id="tabSnackDist">
        <div class="row g-3">
            <div class="col-md-4"><div class="card"><div class="card-header bg-white fw-semibold">Distribute Snack / Curd</div><div class="card-body">
                <form action="{{ route('snacks.distribute') }}" method="POST">@csrf
                    <select name="snack_item_id" class="form-select form-select-sm mb-2" required>
                        @foreach($items as $it)<option value="{{ $it->id }}">{{ $it->name }} (Avail: {{ $it->available_stock }} {{ $it->unit }})</option>@endforeach
                    </select>
                    <select name="employee_id" class="form-select form-select-sm select2-employee mb-2" required>
                        @foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->employee_code }} - {{ $e->full_name }}</option>@endforeach
                    </select>
                    <div class="row g-2 mb-3">
                        <div class="col-7"><input type="date" name="snack_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required></div>
                        <div class="col-5"><input type="number" step="0.1" name="qty" value="1" class="form-control form-control-sm" required></div>
                    </div>
                    <button class="btn btn-primary btn-sm w-100">Distribute</button>
                </form>
            </div></div></div>
            <div class="col-md-8"><div class="card"><div class="card-body">
                <table id="snackDistTable" class="table table-bordered table-sm w-100">
                    <thead><tr><th>Date</th><th>Employee</th><th>Item</th><th>Qty</th><th>Cost</th></tr></thead>
                    <tbody>@foreach($distributions as $d)<tr><td>{{ $d->snack_date->format('Y-m-d') }}</td><td>{{ $d->employee?->full_name }}</td><td>{{ $d->item?->name }}</td><td>{{ $d->qty }}</td><td>{{ number_format($d->total_cost, 2) }}</td></tr>@endforeach</tbody>
                </table>
            </div></div></div>
        </div>
    </div>

    <!-- Items & Stock -->
    <div class="tab-pane fade" id="tabSnackStock">
        <div class="row g-3">
            <div class="col-md-4"><div class="card"><div class="card-header bg-white fw-semibold">Add Snack / Curd Stock</div><div class="card-body">
                <form action="{{ route('snacks.items.store') }}" method="POST">@csrf
                    <input type="text" name="name" class="form-control form-control-sm mb-2" placeholder="Item Name (e.g. Curd, Samosa) *" required>
                    <div class="row g-2 mb-2">
                        <div class="col-6"><select name="category" class="form-select form-select-sm"><option value="Snack">Snack</option><option value="Curd">Curd</option><option value="Beverage">Beverage</option></select></div>
                        <div class="col-6"><input type="text" name="unit" value="pcs" class="form-control form-control-sm" required></div>
                    </div>
                    <select name="snack_vendor_id" class="form-select form-select-sm mb-2"><option value="">-- Vendor --</option>@foreach($vendors as $v)<option value="{{ $v->id }}">{{ $v->name }}</option>@endforeach</select>
                    <div class="row g-2 mb-2">
                        <div class="col-4"><label class="form-label small">In Qty *</label><input type="number" step="0.1" name="in_qty" class="form-control form-control-sm" required></div>
                        <div class="col-4"><label class="form-label small">Price *</label><input type="number" step="0.01" name="unit_price" class="form-control form-control-sm" required></div>
                        <div class="col-4"><label class="form-label small">Date *</label><input type="date" name="entry_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required></div>
                    </div>
                    <button class="btn btn-primary btn-sm w-100">Add Stock</button>
                </form>
            </div></div></div>
            <div class="col-md-8"><div class="card"><div class="card-body">
                <table class="table table-bordered table-sm"><thead><tr><th>Date</th><th>Item</th><th>Category</th><th>In</th><th>Out</th><th>Available</th><th>Price</th></tr></thead>
                    <tbody>@foreach($items as $it)<tr><td>{{ $it->entry_date->format('Y-m-d') }}</td><td>{{ $it->name }}</td><td>{{ $it->category }}</td><td>{{ $it->in_qty }}</td><td>{{ $it->out_qty }}</td><td class="fw-bold text-primary">{{ $it->available_stock }} {{ $it->unit }}</td><td>{{ $it->unit_price }}</td></tr>@endforeach</tbody>
                </table>
            </div></div></div>
        </div>
    </div>

    <!-- Vendors & Payments -->
    <div class="tab-pane fade" id="tabSnackVendors">
        <div class="row g-3">
            <div class="col-md-4">
                <div class="card mb-3"><div class="card-header bg-white fw-semibold">Add Snack Vendor</div><div class="card-body">
                    <form action="{{ route('snacks.vendors.store') }}" method="POST">@csrf
                        <input type="text" name="name" class="form-control form-control-sm mb-2" placeholder="Vendor Name *" required>
                        <input type="text" name="phone" class="form-control form-control-sm mb-2" placeholder="Phone">
                        <button class="btn btn-primary btn-sm w-100">Add Vendor</button>
                    </form>
                </div></div>
                <div class="card"><div class="card-header bg-white fw-semibold">Vendor Payment</div><div class="card-body">
                    <form action="{{ route('snacks.payments.store') }}" method="POST">@csrf
                        <select name="snack_vendor_id" class="form-select form-select-sm mb-2" required>@foreach($vendors as $v)<option value="{{ $v->id }}">{{ $v->name }}</option>@endforeach</select>
                        <input type="date" name="payment_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm mb-2" required>
                        <input type="number" step="0.01" name="amount" class="form-control form-control-sm mb-2" placeholder="Amount *" required>
                        <button class="btn btn-success btn-sm w-100">Record Payment</button>
                    </form>
                </div></div>
            </div>
            <div class="col-md-8"><div class="card"><div class="card-body">
                <table class="table table-bordered table-sm"><thead><tr><th>Date</th><th>Vendor</th><th>Amount</th></tr></thead>
                    <tbody>@foreach($payments as $p)<tr><td>{{ $p->payment_date->format('Y-m-d') }}</td><td>{{ $p->vendor?->name }}</td><td class="fw-bold">{{ number_format($p->amount, 2) }}</td></tr>@endforeach</tbody>
                </table>
            </div></div></div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>document.addEventListener('DOMContentLoaded', () => $('#snackDistTable').DataTable({ pageLength: 15 }));</script>
@endpush
