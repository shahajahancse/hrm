@extends('layouts.app')

@section('title', 'Festival Bonus')
@section('page-title', "Festival Bonus — {$company->name}")

@section('content')
<div class="row g-3">
    <div class="col-md-5">
        <div class="card mb-3">
            <div class="card-header bg-white fw-semibold py-2">1. Festival Bonus Rules (Service-Length Slabs)</div>
            <div class="card-body pt-2">
                <form action="{{ route('payroll.festival-bonus.rules.store') }}" method="POST" class="row g-2 mb-2 align-items-end">@csrf
                    <div class="col-5"><label class="form-label small mb-0">Min Service Days *</label><input type="number" name="min_days" class="form-control form-control-sm" placeholder="e.g. 180" required></div>
                    <div class="col-4"><label class="form-label small mb-0">Bonus % *</label><input type="number" step="0.01" name="percentage" class="form-control form-control-sm" placeholder="e.g. 50" required></div>
                    <div class="col-3"><button class="btn btn-outline-primary btn-sm w-100">Add Rule</button></div>
                </form>
                <table class="table table-bordered table-sm mb-0 no-datatable" style="font-size:12px;">
                    <thead class="table-light"><tr><th>Min Days</th><th>Bonus %</th><th style="width:60px;">Action</th></tr></thead>
                    <tbody>
                        @foreach($bonusRules as $idx => $rule)
                            <tr>
                                <td>{{ $rule['min_days'] }}+ days</td>
                                <td class="fw-semibold">{{ $rule['percentage'] }}%</td>
                                <td>
                                    <form action="{{ route('payroll.festival-bonus.rules.destroy', $idx) }}" method="POST" class="d-inline">@csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger py-0 px-2"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card"><div class="card-header bg-white fw-semibold py-2">2. Process Festival Bonus</div>
            <div class="card-body pt-2">
                <form action="{{ route('payroll.festival-bonus.process') }}" method="POST">@csrf
                    <div class="row g-2 mb-2">
                        <div class="col-6"><label class="form-label small mb-1">Unit</label><select name="unit_id" class="form-select form-select-sm"><option value="">All Units</option>@foreach($units as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select></div>
                        <div class="col-6"><label class="form-label small mb-1">Department</label><select name="department_id" class="form-select form-select-sm"><option value="">All Depts</option>@foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</select></div>
                    </div>
                    <div class="mb-2"><label class="form-label small mb-1">Festival Name *</label><input type="text" name="festival_name" class="form-control form-control-sm" placeholder="e.g. Eid-ul-Fitr 2027" required></div>
                    <div class="row g-2 mb-2">
                        <div class="col-6"><label class="form-label small mb-1">Effective Date *</label><input type="date" name="effective_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required></div>
                        <div class="col-6"><label class="form-label small mb-1">Religion</label>
                            <select name="religion" class="form-select form-select-sm">
                                <option value="">All Religions</option>
                                <option value="islam">Islam</option>
                                <option value="hindu">Hindu</option>
                                <option value="christian">Christian</option>
                                <option value="buddhist">Buddhist</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small mb-1">Rule Mode</label>
                        <select name="rule_mode" id="fbRuleMode" class="form-select form-select-sm">
                            <option value="slab" selected>Use Saved Bonus Rules (Slabs)</option>
                            <option value="single">Single Rule (Min Days &amp; %)</option>
                        </select>
                    </div>
                    <div class="row g-2 mb-2 d-none" id="fbSingleInputs">
                        <div class="col-6"><label class="form-label small mb-1">Min Days</label><input type="number" name="min_service_days" value="180" class="form-control form-control-sm" required></div>
                        <div class="col-6"><label class="form-label small mb-1">Bonus %</label><input type="number" step="0.01" name="bonus_percentage" value="100" class="form-control form-control-sm" required></div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6"><label class="form-label small mb-1">Basis</label><select name="basis" class="form-select form-select-sm"><option value="basic">Basic</option><option value="gross">Gross</option></select></div>
                        <div class="col-6"><label class="form-label small mb-1">Round Figure</label><select name="round_to" class="form-select form-select-sm"><option value="none">Actual</option><option value="1">1 ৳</option><option value="floor_10">10 ৳</option><option value="floor_100" selected>100 ৳</option></select></div>
                    </div>
                    <button class="btn btn-primary btn-sm w-100">Process Bonus</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-7">
        <div class="card">
            <div class="card-header bg-white py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <form action="{{ route('payroll.festival-bonus') }}" method="GET" class="d-flex align-items-center gap-1">
                    <span class="fw-semibold small me-1">Bonus Sheet</span>
                    @if($festivalNames->isNotEmpty())
                        <select name="festival_name" class="form-select form-select-sm" style="width:auto;max-width:150px;font-size:11px;" onchange="this.form.submit()">
                            <option value="">All Festivals</option>
                            @foreach($festivalNames as $fn)<option value="{{ $fn }}" @selected(($selectedFestival ?? '') === $fn)>{{ $fn }}</option>@endforeach
                        </select>
                    @endif
                </form>
                <div class="d-flex flex-wrap align-items-center gap-1">
                    @if($festivalNames->isNotEmpty())
                        <form action="{{ route('payroll.festival-bonus.bulk-delete') }}" method="POST" class="d-flex align-items-center gap-1" onsubmit="return confirm('Delete all bonus records for this festival?')">
                            @csrf @method('DELETE')
                            <select name="festival_name" class="form-select form-select-sm" style="width:auto;max-width:130px;font-size:11px;">
                                @foreach($festivalNames as $fn)<option value="{{ $fn }}" @selected(($selectedFestival ?? '') === $fn)>{{ $fn }}</option>@endforeach
                            </select>
                            <button class="btn btn-sm btn-outline-danger py-0 px-2" style="font-size:11px;"><i class="fa-solid fa-trash me-1"></i>Bulk Delete</button>
                        </form>
                    @endif
                    <a href="{{ route('reports.view', ['report' => 'festival_bonus', 'festival_name' => $selectedFestival ?? '']) }}" target="_blank" class="btn btn-sm btn-outline-dark py-0 px-2" style="font-size:11px;"><i class="fa-solid fa-print me-1"></i>Print</a>
                </div>
            </div>
            <div class="card-body pt-2 table-responsive">
                <table class="table table-bordered table-sm" style="font-size:12px;">
                    <thead><tr><th>Festival</th><th>Employee</th><th>Days</th><th>% / Basis</th><th>Amount</th><th>Action</th></tr></thead>
                    <tbody>@foreach($bonuses as $b)
                        <tr><td>{{ $b->festival_name }}</td><td>{{ $b->employee?->full_name }}</td><td>{{ $b->service_days }}d</td><td>{{ $b->bonus_percentage }}% ({{ $b->basis }})</td><td class="fw-bold">{{ number_format($b->bonus_amount, 2) }}</td><td><form action="{{ route('payroll.festival-bonus.destroy', $b) }}" method="POST" onsubmit="return confirm('Delete this bonus entry?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger py-0 px-2"><i class="fa-solid fa-trash"></i></button></form></td></tr>
                    @endforeach</tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('fbRuleMode')?.addEventListener('change', function () {
    document.getElementById('fbSingleInputs')?.classList.toggle('d-none', this.value === 'slab');
});
</script>
@endpush
