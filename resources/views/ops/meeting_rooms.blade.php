@extends('layouts.app')

@section('title', 'Meeting Rooms')
@section('page-title', "Meeting Rooms & Bookings — {$company->name}")

@section('content')
<div class="row g-3">
    <div class="col-md-4">
        <div class="card mb-3"><div class="card-header bg-white fw-semibold">Add Meeting Room</div>
            <div class="card-body">
                <form action="{{ route('ops.rooms.store') }}" method="POST" class="row g-2">@csrf
                    <div class="col-8"><input type="text" name="name" class="form-control form-control-sm" placeholder="Room Name *" required></div>
                    <div class="col-4"><input type="number" name="capacity" value="10" class="form-control form-control-sm" required></div>
                    <div class="col-12"><button class="btn btn-outline-primary btn-sm w-100">Add Room</button></div>
                </form>
            </div>
        </div>
        <div class="card"><div class="card-header bg-white fw-semibold">Book Meeting Room</div>
            <div class="card-body">
                <form action="{{ route('ops.bookings.store') }}" method="POST">@csrf
                    <div class="mb-2"><label class="form-label small">Room *</label><select name="meeting_room_id" class="form-select form-select-sm" required>@foreach($rooms as $r)<option value="{{ $r->id }}">{{ $r->name }} ({{ $r->capacity }})</option>@endforeach</select></div>
                    <div class="mb-2"><label class="form-label small">Meeting Title *</label><input type="text" name="title" class="form-control form-control-sm" required></div>
                    <div class="mb-2"><label class="form-label small">Date *</label><input type="date" name="booking_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required></div>
                    <div class="row g-2 mb-3">
                        <div class="col-6"><label class="form-label small">Start *</label><input type="time" name="start_time" value="10:00" class="form-control form-control-sm" required></div>
                        <div class="col-6"><label class="form-label small">End *</label><input type="time" name="end_time" value="11:00" class="form-control form-control-sm" required></div>
                    </div>
                    <button class="btn btn-primary btn-sm w-100">Book Room</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="card"><div class="card-header bg-white fw-semibold">Scheduled Bookings</div>
            <div class="card-body">
                <table id="bookingTable" class="table table-bordered table-sm w-100">
                    <thead><tr><th>Date</th><th>Room</th><th>Meeting</th><th>Time</th><th>Booked By</th></tr></thead>
                    <tbody>@foreach($bookings as $b)<tr><td>{{ $b->booking_date->format('Y-m-d') }}</td><td>{{ $b->room?->name }}</td><td>{{ $b->title }}</td><td>{{ $b->start_time }} - {{ $b->end_time }}</td><td>{{ $b->user?->name }}</td></tr>@endforeach</tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script>document.addEventListener('DOMContentLoaded', () => $('#bookingTable').DataTable({ pageLength: 15 }));</script>
@endpush
