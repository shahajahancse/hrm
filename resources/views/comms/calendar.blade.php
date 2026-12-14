@extends('layouts.app')

@section('title', 'Unified HR Calendar')
@section('page-title', "HR Calendar — {$company->name}")

@section('content')
<div class="row g-3">
    <div class="col-md-4">
        <div class="card"><div class="card-header bg-white fw-semibold text-danger">Holidays</div>
            <div class="card-body small">
                @forelse($holidays as $h)<div class="border-bottom py-1">{{ $h->holiday_date->format('Y-m-d') }} — <strong>{{ $h->title }}</strong></div>@empty<div class="text-muted">No holidays.</div>@endforelse
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card"><div class="card-header bg-white fw-semibold text-info">Approved Leaves</div>
            <div class="card-body small">
                @forelse($leaves as $l)<div class="border-bottom py-1">{{ $l->from_date->format('Y-m-d') }} — <strong>{{ $l->employee?->full_name }}</strong></div>@empty<div class="text-muted">No leaves.</div>@endforelse
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card"><div class="card-header bg-white fw-semibold text-primary">Company Events</div>
            <div class="card-body small">
                @forelse($notices as $n)<div class="border-bottom py-1">{{ $n->publish_date->format('Y-m-d') }} — <strong>{{ $n->title }}</strong></div>@empty<div class="text-muted">No events.</div>@endforelse
            </div>
        </div>
    </div>
</div>
@endsection
