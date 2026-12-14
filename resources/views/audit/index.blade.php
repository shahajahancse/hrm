@extends('layouts.app')

@section('title', 'Audit & Login Logs')
@section('page-title', 'Audit & Login History')

@section('content')
<ul class="nav nav-tabs mb-3" role="tablist">
    <li class="nav-item">
        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabActivity" type="button">Activity Logs</button>
    </li>
    <li class="nav-item">
        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabLogins" type="button">Login History</button>
    </li>
</ul>

<div class="tab-content">
    <div class="tab-pane fade show active" id="tabActivity">
        <div class="card">
            <div class="card-body">
                <table id="activityTable" class="table table-bordered table-sm w-100">
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>User</th>
                            <th>Action</th>
                            <th>Description</th>
                            <th>IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($activities as $log)
                            <tr>
                                <td class="small">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                                <td>{{ $log->user?->name ?? 'System' }}</td>
                                <td><code>{{ $log->action }}</code></td>
                                <td>{{ $log->description }}</td>
                                <td>{{ $log->ip_address }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="tab-pane fade" id="tabLogins">
        <div class="card">
            <div class="card-body">
                <table id="loginTable" class="table table-bordered table-sm w-100">
                    <thead>
                        <tr>
                            <th>Logged In At</th>
                            <th>User</th>
                            <th>IP Address</th>
                            <th>User Agent</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($logins as $login)
                            <tr>
                                <td class="small">{{ $login->logged_in_at?->format('Y-m-d H:i:s') }}</td>
                                <td>{{ $login->user?->name }}</td>
                                <td>{{ $login->ip_address }}</td>
                                <td class="small text-truncate" style="max-width: 300px;">{{ $login->user_agent }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        $('#activityTable, #loginTable').DataTable({ pageLength: 15, order: [[0, 'desc']] });
    });
</script>
@endpush
