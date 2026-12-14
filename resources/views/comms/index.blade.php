@extends('layouts.app')

@section('title', 'Notices, Calendar & Tickets')
@section('page-title', "Notices, HR Calendar & Support Tickets — {$company->name}")

@section('content')
<div class="row g-3">
    <div class="col-md-4">
        <div class="card mb-3"><div class="card-header bg-white fw-semibold">Publish Notice / Policy / Event</div>
            <div class="card-body">
                <form action="{{ route('comms.notices.store') }}" method="POST">@csrf
                    <select name="notice_type" class="form-select form-select-sm mb-2"><option value="notice">Notice</option><option value="announcement">Announcement</option><option value="event">Event</option><option value="policy">Company Policy</option></select>
                    <input type="text" name="title" class="form-control form-control-sm mb-2" placeholder="Title *" required>
                    <input type="date" name="publish_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm mb-2" required>
                    <textarea name="body" class="form-control form-control-sm mb-2" rows="2" placeholder="Details *" required></textarea>
                    <button class="btn btn-primary btn-sm w-100">Publish</button>
                </form>
            </div>
        </div>
        <div class="card"><div class="card-header bg-white fw-semibold">Unified HR Calendar</div>
            <div class="card-body small" style="max-height: 260px; overflow-y: auto;">
                @foreach($holidays as $h)<div class="border-bottom py-1"><span class="badge bg-danger">Holiday</span> {{ $h->holiday_date->format('Y-m-d') }} — {{ $h->title }}</div>@endforeach
                @foreach($leaves as $l)<div class="border-bottom py-1"><span class="badge bg-info text-dark">Leave</span> {{ $l->from_date->format('Y-m-d') }} — {{ $l->employee?->full_name }}</div>@endforeach
            </div>
        </div>
    </div>

    <div class="col-md-8">
        <div class="card mb-3"><div class="card-header bg-white fw-semibold">Notices &amp; Policies</div>
            <div class="card-body">
                <table class="table table-bordered table-sm"><thead><tr><th>Date</th><th>Type</th><th>Title</th></tr></thead>
                    <tbody>@foreach($notices as $n)<tr><td>{{ $n->publish_date->format('Y-m-d') }}</td><td><span class="badge bg-primary text-uppercase">{{ $n->notice_type }}</span></td><td>{{ $n->title }}</td></tr>@endforeach</tbody>
                </table>
            </div>
        </div>

        <div class="card"><div class="card-header bg-white fw-semibold">Support Tickets</div>
            <div class="card-body">
                <form action="{{ route('comms.tickets.store') }}" method="POST" class="row g-2 mb-3">@csrf
                    <div class="col-4"><input type="text" name="subject" class="form-control form-control-sm" placeholder="Subject *" required></div>
                    <div class="col-2"><select name="priority" class="form-select form-select-sm"><option value="medium">Medium</option><option value="high">High</option><option value="low">Low</option></select></div>
                    <div class="col-4"><input type="text" name="description" class="form-control form-control-sm" placeholder="Description *" required></div>
                    <div class="col-2"><button class="btn btn-dark btn-sm w-100">Open</button></div>
                </form>
                <table class="table table-bordered table-sm"><thead><tr><th>Subject</th><th>Priority</th><th>By</th><th>Status</th></tr></thead>
                    <tbody>@foreach($tickets as $t)<tr><td>{{ $t->subject }}</td><td>{{ ucfirst($t->priority) }}</td><td>{{ $t->user?->name }}</td><td><span class="badge bg-warning text-dark">{{ $t->status }}</span></td></tr>@endforeach</tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
