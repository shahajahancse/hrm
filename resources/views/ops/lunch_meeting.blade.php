@extends('layouts.app')

@section('title', 'Lunch, Snacks & Meeting Rooms')
@section('page-title', "Lunch, Snacks & Meeting Rooms — {$company->name}")

@section('content')
<div class="row g-3">
    <div class="col-md-6">
        <div class="card mb-3"><div class="card-header bg-white fw-semibold">Record Lunch / Snacks / Curd / Iftar</div>
            <div class="card-body">
                <form action="{{ route('ops.lunch.store') }}" method="POST" class="row g-2">@csrf
                    <div class="col-6"><select name="employee_id" class="form-select form-select-sm select2-employee" required>@foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->employee_code }} - {{ $e->full_name }}</option>@endforeach</select></div>
                    <div class="col-6"><select name="meal_type" class="form-select form-select-sm"><option value="lunch">Lunch</option><option value="snack_curd">Snacks / Curd</option><option value="iftar">Iftar</option></select></div>
                    <div class="col-4"><input type="date" name="meal_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required></div>
                    <div class="col-2"><input type="number" name="quantity" value="1" class="form-control form-control-sm" min="1" required></div>
                    <div class="col-3"><input type="number" step="0.01" name="unit_cost" value="80" class="form-control form-control-sm" required></div>
                    <div class="col-3"><button class="btn btn-primary btn-sm w-100">Save</button></div>
                </form>
            </div>
        </div>
        <div class="card"><div class="card-body">
            <table class="table table-bordered table-sm"><thead><tr><th>Date</th><th>Employee</th><th>Type</th><th>Qty</th><th>Total</th></tr></thead>
                <tbody>@foreach($meals as $m)<tr><td>{{ $m->meal_date->format('Y-m-d') }}</td><td>{{ $m->employee?->full_name }}</td><td>{{ $m->meal_type }}</td><td>{{ $m->quantity }}</td><td>{{ number_format($m->total_cost, 2) }}</td></tr>@endforeach</tbody>
            </table>
        </div></div>
    </div>

    <div class="col-md-6">
        <div class="card mb-3"><div class="card-header bg-white fw-semibold">Meeting Room &amp; Booking</div>
            <div class="card-body">
                <form action="{{ route('ops.rooms.store') }}" method="POST" class="row g-2 mb-3">@csrf
                    <div class="col-6"><input type="text" name="name" class="form-control form-control-sm" placeholder="New Room Name *" required></div>
                    <div class="col-3"><input type="number" name="capacity" value="10" class="form-control form-control-sm" required></div>
                    <div class="col-3"><button class="btn btn-outline-primary btn-sm w-100">Add Room</button></div>
                </form>
                <form action="{{ route('ops.bookings.store') }}" method="POST" class="row g-2">@csrf
                    <div class="col-4"><select name="meeting_room_id" class="form-select form-select-sm" required>@foreach($rooms as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach</select></div>
                    <div class="col-4"><input type="text" name="title" class="form-control form-control-sm" placeholder="Meeting Title *" required></div>
                    <div class="col-4"><input type="date" name="booking_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required></div>
                    <div class="col-4"><input type="time" name="start_time" value="10:00" class="form-control form-control-sm" required></div>
                    <div class="col-4"><input type="time" name="end_time" value="11:00" class="form-control form-control-sm" required></div>
                    <div class="col-4"><button class="btn btn-primary btn-sm w-100">Book Room</button></div>
                </form>
            </div>
        </div>
        <div class="card"><div class="card-body">
            <table class="table table-bordered table-sm"><thead><tr><th>Date</th><th>Room</th><th>Meeting</th><th>Time</th></tr></thead>
                <tbody>@foreach($bookings as $b)<tr><td>{{ $b->booking_date->format('Y-m-d') }}</td><td>{{ $b->room?->name }}</td><td>{{ $b->title }}</td><td>{{ $b->start_time }} - {{ $b->end_time }}</td></tr>@endforeach</tbody>
            </table>
        </div></div>
    </div>
</div>
@endsection
