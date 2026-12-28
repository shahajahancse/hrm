@extends('layouts.app')

@section('title', 'Festival Bonus')
@section('page-title', "Festival Bonus — {$company->name}")

@section('content')
<div class="row g-3">
    <div class="col-md-4">
        <div class="card"><div class="card-header bg-white fw-semibold">Generate Festival Bonus</div>
            <div class="card-body">
                <form action="{{ route('payroll.festival-bonus.process') }}" method="POST">@csrf
                    <div class="mb-2"><label class="form-label small">Festival Name *</label><input type="text" name="festival_name" class="form-control form-control-sm" placeholder="e.g. Eid-ul-Fitr 2027" required></div>
                    <div class="mb-2"><label class="form-label small">Effective Date *</label><input type="date" name="effective_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required></div>
                    <div class="mb-2"><label class="form-label small">Religion Filter (Optional)</label>
                        <select name="religion" class="form-select form-select-sm">
                            <option value="">-- All Religions --</option>
                            <option value="islam">Islam</option>
                            <option value="hindu">Hindu</option>
                            <option value="christian">Christian</option>
                            <option value="buddhist">Buddhist</option>
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-4"><label class="form-label small">Min Days</label><input type="number" name="min_service_days" value="180" class="form-control form-control-sm" required></div>
                        <div class="col-4"><label class="form-label small">Bonus %</label><input type="number" step="0.01" name="bonus_percentage" value="100" class="form-control form-control-sm" required></div>
                        <div class="col-4"><label class="form-label small">Basis</label><select name="basis" class="form-select form-select-sm"><option value="basic">Basic</option><option value="gross">Gross</option></select></div>
                    </div>
                    <button class="btn btn-primary btn-sm w-100">Process Bonus</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="card"><div class="card-body">
            <table class="table table-bordered table-sm">
                <thead><tr><th>Festival</th><th>Employee</th><th>Service Days</th><th>% / Basis</th><th>Amount</th><th>Action</th></tr></thead>
                <tbody>@foreach($bonuses as $b)
                    <tr><td>{{ $b->festival_name }}</td><td>{{ $b->employee?->full_name }}</td><td>{{ $b->service_days }}d</td><td>{{ $b->bonus_percentage }}% ({{ $b->basis }})</td><td class="fw-bold">{{ number_format($b->bonus_amount, 2) }}</td><td><form action="{{ route('payroll.festival-bonus.destroy', $b) }}" method="POST" onsubmit="return confirm('Delete this bonus entry?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger py-0 px-2"><i class="fa-solid fa-trash"></i></button></form></td></tr>
                @endforeach</tbody>
            </table>
        </div></div>
    </div>
</div>
@endsection
