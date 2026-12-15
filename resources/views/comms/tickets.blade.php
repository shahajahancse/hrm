@extends('layouts.app')

@section('title', 'Support Tickets')
@section('page-title', "Support Tickets — {$company->name}")

@section('content')
<div class="row g-3">
    <div class="col-md-4">
        <div class="card"><div class="card-header bg-white fw-semibold">Open Support Ticket</div>
            <div class="card-body">
                <form action="{{ route('comms.tickets.store') }}" method="POST">@csrf
                    <input type="text" name="subject" class="form-control form-control-sm mb-2" placeholder="Subject *" required>
                    <select name="priority" class="form-select form-select-sm mb-2"><option value="medium">Medium</option><option value="high">High</option><option value="low">Low</option></select>
                    <textarea name="description" class="form-control form-control-sm mb-3" rows="3" placeholder="Description *" required></textarea>
                    <button class="btn btn-primary btn-sm w-100">Submit Ticket</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="card"><div class="card-header bg-white fw-semibold">Ticket Queue</div>
            <div class="card-body">
                <table id="ticketTable" class="table table-bordered table-sm w-100">
                    <thead><tr><th>Subject</th><th>Priority</th><th>Opened By</th><th>Status</th></tr></thead>
                    <tbody>@foreach($tickets as $t)<tr><td class="fw-semibold">{{ $t->subject }}</td><td>{{ ucfirst($t->priority) }}</td><td>{{ $t->user?->name }}</td>
                        <td>
                            <form action="{{ route('comms.tickets.status', $t) }}" method="POST">@csrf @method('PATCH')
                                <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                                    @foreach(['open' => 'Open', 'in_progress' => 'In Progress', 'resolved' => 'Resolved'] as $k => $lbl)
                                        <option value="{{ $k }}" @selected($t->status === $k)>{{ $lbl }}</option>
                                    @endforeach
                                </select>
                            </form>
                        </td>
                    </tr>@endforeach</tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script>document.addEventListener('DOMContentLoaded', () => $('#ticketTable').DataTable({ pageLength: 15 }));</script>
@endpush
