@extends('layouts.app')

@section('title', 'Store, Assets & Requisitions')
@section('page-title', "Store / Inventory, Assets & Requisitions — {$company->name}")

@section('content')
<ul class="nav nav-tabs mb-3" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabStore" type="button">Store / Inventory</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabAssets" type="button">Assets &amp; Accessories</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabReq" type="button">Bill &amp; Travel Requisitions</button></li>
</ul>

<div class="tab-content">
    <div class="tab-pane fade show active" id="tabStore">
        <div class="row g-3">
            <div class="col-md-5">
                <div class="card mb-3"><div class="card-header bg-white fw-semibold">Add Store Item</div><div class="card-body">
                    <form action="{{ route('ops.store.item') }}" method="POST" class="row g-2">@csrf
                        <div class="col-6"><input type="text" name="name" class="form-control form-control-sm" placeholder="Item Name *" required></div>
                        <div class="col-3"><input type="text" name="sku" class="form-control form-control-sm" placeholder="SKU"></div>
                        <div class="col-3"><input type="text" name="unit" value="pcs" class="form-control form-control-sm" required></div>
                        <div class="col-4"><input type="number" name="stock_qty" value="0" class="form-control form-control-sm" required></div>
                        <div class="col-4"><input type="number" step="0.01" name="unit_price" value="0" class="form-control form-control-sm" required></div>
                        <div class="col-4"><button class="btn btn-primary btn-sm w-100">Add Item</button></div>
                    </form>
                </div></div>
                <div class="card"><div class="card-header bg-white fw-semibold">Stock In / Issue / Return</div><div class="card-body">
                    <form action="{{ route('ops.store.txn') }}" method="POST" class="row g-2">@csrf
                        <div class="col-6"><select name="store_item_id" class="form-select form-select-sm" required>@foreach($items as $it)<option value="{{ $it->id }}">{{ $it->name }} ({{ $it->stock_qty }})</option>@endforeach</select></div>
                        <div class="col-6"><select name="employee_id" class="form-select form-select-sm select2-employee"><option value="">-- Employee (Optional) --</option>@foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->full_name }}</option>@endforeach</select></div>
                        <div class="col-4"><select name="txn_type" class="form-select form-select-sm"><option value="in">Stock In</option><option value="out">Issue Out</option><option value="return">Return</option></select></div>
                        <div class="col-3"><input type="number" name="quantity" value="1" class="form-control form-control-sm" required></div>
                        <div class="col-5"><input type="date" name="txn_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required></div>
                        <div class="col-12"><button class="btn btn-dark btn-sm w-100">Record Transaction</button></div>
                    </form>
                </div></div>
            </div>
            <div class="col-md-7">
                <div class="card"><div class="card-body">
                    <table class="table table-bordered table-sm"><thead><tr><th>Item</th><th>SKU</th><th>Stock</th><th>Unit Price</th></tr></thead>
                        <tbody>@foreach($items as $it)<tr><td>{{ $it->name }}</td><td><code>{{ $it->sku ?? '-' }}</code></td><td class="fw-bold">{{ $it->stock_qty }} {{ $it->unit }}</td><td>{{ $it->unit_price }}</td></tr>@endforeach</tbody>
                    </table>
                </div></div>
            </div>
        </div>
    </div>

    <div class="tab-pane fade" id="tabAssets">
        <div class="row g-3">
            <div class="col-md-4"><div class="card"><div class="card-header bg-white fw-semibold">Register / Assign Asset</div><div class="card-body">
                <form action="{{ route('ops.assets.store') }}" method="POST">@csrf
                    <input type="text" name="name" class="form-control form-control-sm mb-2" placeholder="Asset Name *" required>
                    <input type="text" name="asset_code" class="form-control form-control-sm mb-2" placeholder="Asset Code *" required>
                    <input type="text" name="category" value="IT" class="form-control form-control-sm mb-2" required>
                    <select name="assigned_employee_id" class="form-select form-select-sm mb-2"><option value="">-- Unassigned --</option>@foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->full_name }}</option>@endforeach</select>
                    <button class="btn btn-primary btn-sm w-100">Save Asset</button>
                </form>
            </div></div></div>
            <div class="col-md-8"><div class="card"><div class="card-body">
                <table class="table table-bordered table-sm"><thead><tr><th>Code</th><th>Asset</th><th>Category</th><th>Assigned To</th><th>Status</th></tr></thead>
                    <tbody>@foreach($assets as $a)<tr><td><code>{{ $a->asset_code }}</code></td><td>{{ $a->name }}</td><td>{{ $a->category }}</td><td>{{ $a->employee?->full_name ?? '-' }}</td><td>{{ $a->status }}</td></tr>@endforeach</tbody>
                </table>
            </div></div></div>
        </div>
    </div>

    <div class="tab-pane fade" id="tabReq">
        <div class="row g-3">
            <div class="col-md-4"><div class="card"><div class="card-header bg-white fw-semibold">New Requisition</div><div class="card-body">
                <form action="{{ route('ops.req.store') }}" method="POST">@csrf
                    <select name="employee_id" class="form-select form-select-sm mb-2" required>@foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->full_name }}</option>@endforeach</select>
                    <select name="req_type" class="form-select form-select-sm mb-2"><option value="bill">Bill Requisition</option><option value="mobile_bill">Mobile Bill</option><option value="travel">Travel Expense</option><option value="store_purchase">Store Purchase</option></select>
                    <input type="text" name="title" class="form-control form-control-sm mb-2" placeholder="Title *" required>
                    <input type="number" step="0.01" name="amount" class="form-control form-control-sm mb-2" placeholder="Amount *" required>
                    <input type="date" name="req_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm mb-2" required>
                    <button class="btn btn-primary btn-sm w-100">Submit</button>
                </form>
            </div></div></div>
            <div class="col-md-8"><div class="card"><div class="card-body">
                <table class="table table-bordered table-sm"><thead><tr><th>Date</th><th>Employee</th><th>Type</th><th>Title</th><th>Amount</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>@foreach($requisitions as $rq)<tr><td>{{ $rq->req_date->format('Y-m-d') }}</td><td>{{ $rq->employee?->full_name }}</td><td>{{ $rq->req_type }}</td><td>{{ $rq->title }}</td><td>{{ number_format($rq->amount, 2) }}</td><td>{{ $rq->status }}</td>
                        <td>@if($rq->status === 'pending')<form action="{{ route('ops.req.approve', $rq) }}" method="POST">@csrf<button class="btn btn-sm btn-success py-0 px-2">Approve</button></form>@endif</td></tr>@endforeach</tbody>
                </table>
            </div></div></div>
        </div>
    </div>
</div>
@endsection
