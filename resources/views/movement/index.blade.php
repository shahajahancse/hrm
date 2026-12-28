@extends('layouts.app')

@section('title', 'Movement & Gate Pass')
@section('page-title', "Official Movement & Gate Pass — {$company->name}")

@section('content')
<div class="row g-3">
    <div class="col-md-6">
        <div class="card mb-3"><div class="card-header bg-white fw-semibold">Record Official Movement</div>
            <div class="card-body">
                <form action="{{ route('movement.store') }}" method="POST" class="row g-2">@csrf
                    <div class="col-6"><select name="employee_id" class="form-select form-select-sm select2-employee" required>@foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->employee_code }} - {{ $e->full_name }}</option>@endforeach</select></div>
                    <div class="col-3"><input type="date" name="movement_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required></div>
                    <div class="col-3"><input type="time" name="out_time" class="form-control form-control-sm" required></div>
                    <div class="col-8"><input type="text" name="destination" class="form-control form-control-sm" placeholder="Destination *" required></div>
                    <div class="col-4"><button class="btn btn-primary btn-sm w-100">Save Movement</button></div>
                    <div class="col-12">
                        <div class="form-check">
                            <input type="checkbox" name="auto_approve" value="1" class="form-check-input" id="mvAutoApprove" checked>
                            <label class="form-check-label small fw-semibold text-primary" for="mvAutoApprove">Auto-Approve</label>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="card"><div class="card-body">
            <table class="table table-bordered table-sm"><thead><tr><th>Date</th><th>Employee</th><th>Destination</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>@foreach($movements as $m)
                    <tr>
                        <td>{{ $m->movement_date->format('Y-m-d') }}</td><td>{{ $m->employee?->full_name }}</td><td>{{ $m->destination }}</td>
                        <td><span class="badge bg-{{ $m->status === 'approved' ? 'success' : 'warning text-dark' }}">{{ $m->status }}</span></td>
                        <td>@if($m->status === 'pending')<form action="{{ route('movement.approve', $m) }}" method="POST">@csrf<button class="btn btn-sm btn-success py-0 px-2">Approve</button></form>@endif</td>
                    </tr>
                @endforeach</tbody>
            </table>
        </div></div>
    </div>

    <div class="col-md-6">
        <div class="card mb-3"><div class="card-header bg-white fw-semibold">Issue Gate Pass</div>
            <div class="card-body">
                <form action="{{ route('gatepass.store') }}" method="POST" class="row g-2">@csrf
                    <div class="col-6"><select name="employee_id" class="form-select form-select-sm select2-employee" required>@foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->employee_code }} - {{ $e->full_name }}</option>@endforeach</select></div>
                    <div class="col-3"><input type="date" name="pass_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required></div>
                    <div class="col-3"><input type="time" name="out_time" class="form-control form-control-sm" required></div>
                    <div class="col-4"><select name="pass_type" class="form-select form-select-sm"><option value="official">Official</option><option value="personal">Personal</option><option value="medical">Medical</option></select></div>
                    <div class="col-5"><input type="text" name="reason" class="form-control form-control-sm" placeholder="Reason"></div>
                    <div class="col-3"><button class="btn btn-dark btn-sm w-100">Issue Pass</button></div>
                </form>
            </div>
        </div>

        <div class="card"><div class="card-body">
            <table class="table table-bordered table-sm"><thead><tr><th>Pass #</th><th>Date</th><th>Employee</th><th>Type</th><th>Action</th></tr></thead>
                <tbody>@foreach($gatePasses as $gp)<tr><td><code>{{ $gp->pass_number }}</code></td><td>{{ $gp->pass_date->format('Y-m-d') }}</td><td>{{ $gp->employee?->full_name }}</td><td>{{ ucfirst($gp->pass_type) }}</td><td><button type="button" class="btn btn-sm btn-outline-dark py-0 px-2 btn-print-gp" data-url="{{ route('gatepass.print', $gp) }}"><i class="fa-solid fa-print me-1"></i>Print</button></td></tr>@endforeach</tbody>
            </table>
        </div></div>
    </div>
</div>
<iframe id="gpPrintFrame" class="d-none"></iframe>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.btn-print-gp').forEach(function (btn) {
    btn.addEventListener('click', function () {
        const frame = document.getElementById('gpPrintFrame');
        if (!frame) return;
        frame.onload = function () {
            frame.contentWindow.focus();
            frame.contentWindow.print();
        };
        frame.src = this.dataset.url;
    });
});
</script>
@endpush
