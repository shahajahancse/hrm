@extends('layouts.app')

@section('title', 'Notices & Policies')
@section('page-title', "Notices, Announcements & Policies — {$company->name}")

@section('content')
<div class="row g-3">
    <div class="col-md-4">
        <div class="card"><div class="card-header bg-white fw-semibold">Publish Notice / Policy</div>
            <div class="card-body">
                <form action="{{ route('comms.notices.store') }}" method="POST">@csrf
                    <select name="notice_type" class="form-select form-select-sm mb-2"><option value="notice">Notice</option><option value="announcement">Announcement</option><option value="event">Event</option><option value="policy">Company Policy</option></select>
                    <input type="text" name="title" class="form-control form-control-sm mb-2" placeholder="Title *" required>
                    <input type="date" name="publish_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm mb-2" required>
                    <textarea name="body" class="form-control form-control-sm mb-3" rows="3" placeholder="Details *" required></textarea>
                    <button class="btn btn-primary btn-sm w-100">Publish</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="card"><div class="card-header bg-white fw-semibold">Notice Board</div>
            <div class="card-body">
                <table id="noticeTable" class="table table-bordered table-sm w-100">
                    <thead><tr><th>Date</th><th>Type</th><th>Title</th><th>Details</th></tr></thead>
                    <tbody>@foreach($notices as $n)<tr><td>{{ $n->publish_date->format('Y-m-d') }}</td><td><span class="badge bg-primary text-uppercase">{{ $n->notice_type }}</span></td><td class="fw-semibold">{{ $n->title }}</td><td class="small">{{ $n->body }}</td></tr>@endforeach</tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script>document.addEventListener('DOMContentLoaded', () => $('#noticeTable').DataTable({ pageLength: 15 }));</script>
@endpush
