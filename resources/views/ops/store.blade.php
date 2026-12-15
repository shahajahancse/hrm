@extends('layouts.app')

@section('title', 'Store & Inventory')
@section('page-title', "Store & Inventory — {$company->name}")

@section('content')
<div class="row g-3">
    <div class="col-md-4">
        <div class="card mb-3"><div class="card-header bg-white fw-semibold">Add Store Item</div>
            <div class="card-body">
                <form action="{{ route('ops.store.item') }}" method="POST" class="row g-2">@csrf
                    <div class="col-7"><input type="text" name="name" class="form-control form-control-sm" placeholder="Item Name *" required></div>
                    <div class="col-5"><input type="text" name="sku" class="form-control form-control-sm" placeholder="SKU"></div>
                    <div class="col-4"><input type="text" name="unit" value="pcs" class="form-control form-control-sm" required></div>
                    <div class="col-4"><input type="number" name="stock_qty" value="0" class="form-control form-control-sm" required></div>
                    <div class="col-4"><input type="number" step="0.01" name="unit_price" value="0" class="form-control form-control-sm" required></div>
                    <div class="col-12"><button class="btn btn-primary btn-sm w-100">Add Item</button></div>
                </form>
            </div>
        </div>
        <div class="card"><div class="card-header bg-white fw-semibold">Stock In / Issue / Return</div>
            <div class="card-body">
                <form action="{{ route('ops.store.txn') }}" method="POST">@csrf
                    <div class="mb-2"><label class="form-label small">Item *</label><select name="store_item_id" class="form-select form-select-sm" required>@foreach($items as $it)<option value="{{ $it->id }}">{{ $it->name }} ({{ $it->stock_qty }})</option>@endforeach</select></div>
                    <div class="mb-2"><label class="form-label small">Employee</label><select name="employee_id" class="form-select form-select-sm select2-employee"><option value="">-- Optional --</option>@foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->full_name }}</option>@endforeach</select></div>
                    <div class="row g-2 mb-2">
                        <div class="col-4"><select name="txn_type" class="form-select form-select-sm"><option value="in">Stock In</option><option value="out">Issue Out</option><option value="return">Return</option></select></div>
                        <div class="col-3"><input type="number" name="quantity" value="1" class="form-control form-control-sm" required></div>
                        <div class="col-5"><input type="date" name="txn_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required></div>
                    </div>
                    <button class="btn btn-dark btn-sm w-100">Record Transaction</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="card"><div class="card-header bg-white fw-semibold">Current Stock</div>
            <div class="card-body">
                <table id="storeTable" class="table table-bordered table-sm w-100">
                    <thead><tr><th>Item</th><th>SKU</th><th>Stock</th><th>Unit Price</th></tr></thead>
                    <tbody>@foreach($items as $it)<tr><td>{{ $it->name }}</td><td><code>{{ $it->sku ?? '-' }}</code></td><td class="fw-bold">{{ $it->stock_qty }} {{ $it->unit }}</td><td>{{ $it->unit_price }}</td></tr>@endforeach</tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script>document.addEventListener('DOMContentLoaded', () => $('#storeTable').DataTable({ pageLength: 15 }));</script>
@endpush
