@extends('layouts.app')

@section('title', $report['title'])
@section('page-title', $report['title'])

@push('styles')
<style>
    @media print {
        .hrm-sidebar, .hrm-topbar, .no-print,
        .dataTables_length, .dataTables_filter, .dataTables_info, .dataTables_paginate,
        .dt-length, .dt-search, .dt-info, .dt-paging, .pagination {
            display: none !important;
        }
        html, body, .hrm-wrapper, .hrm-main, .hrm-content, .table-responsive {
            height: auto !important;
            overflow: visible !important;
            padding: 0 !important;
            margin: 0 !important;
            display: block !important;
        }
        .card {
            border: none !important;
            box-shadow: none !important;
        }
        table {
            font-size: 11px !important;
        }
        thead {
            display: table-header-group;
        }
        tr {
            page-break-inside: avoid;
        }
    }
</style>
@endpush

@section('content')
<div class="card">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 no-print">
        <div class="d-flex gap-2">
            <a href="{{ route('reports.index') }}" class="btn btn-sm btn-outline-secondary">
                <i class="fa-solid fa-arrow-left me-1"></i> All Reports
            </a>
            <button type="button" id="btnPrintReport" onclick="printAllReportRows()" class="btn btn-sm btn-primary">
                <i class="fa-solid fa-print me-1"></i> Print / Save PDF (All Rows)
            </button>
            <a href="{{ route('reports.export', array_merge(['report' => $reportKey], $filters)) }}" class="btn btn-sm btn-success">
                <i class="fa-solid fa-file-excel me-1"></i> Download Excel (.csv)
            </a>
        </div>
        <span class="text-muted small">Total Rows: <strong>{{ count($report['rows']) }}</strong></span>
    </div>

    <div class="card-body">
        <div class="text-center border-bottom pb-2 mb-3">
            <h5 class="fw-bold mb-0">{{ $company->name }}</h5>
            <div class="small text-muted">{{ $company->address ?? strtoupper($company->industry_type) . ' DIVISION' }}</div>
            <h6 class="fw-semibold text-primary mt-2 mb-0">{{ $report['title'] }}</h6>
            <div class="small text-muted">{{ $report['subtitle'] }} &bull; Generated: {{ now()->format('d M Y, h:i A') }}</div>
        </div>

        @if(!empty($report['totals']))
            <div class="d-flex flex-wrap gap-3 mb-3 p-2 bg-light rounded border small">
                @foreach($report['totals'] as $label => $val)
                    <div><span class="text-muted">{{ $label }}:</span> <strong class="text-dark">{{ $val }}</strong></div>
                @endforeach
            </div>
        @endif

        <div class="table-responsive">
            <table id="reportViewTable" class="table table-bordered table-striped table-sm w-100">
                <thead class="table-light">
                    <tr>
                        <th style="width: 45px;">SL</th>
                        @foreach($report['headers'] as $h)
                            <th>{{ $h }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse($report['rows'] as $idx => $row)
                        <tr>
                            <td>{{ $idx + 1 }}</td>
                            @foreach($row as $cell)
                                <td>{{ $cell }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($report['headers']) + 1 }}" class="text-center text-muted py-4">
                                No records found for the selected filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function printAllReportRows() {
    try {
        const $ = window.jQuery || window.$;
        let dtApi = null;
        if (window.DataTable && typeof window.DataTable.isDataTable === 'function' && window.DataTable.isDataTable('#reportViewTable') && $) {
            dtApi = $('#reportViewTable').DataTable();
        } else if ($ && $.fn && $.fn.dataTable && typeof $.fn.dataTable.isDataTable === 'function' && $.fn.dataTable.isDataTable('#reportViewTable')) {
            dtApi = $('#reportViewTable').DataTable();
        }

        if (dtApi) {
            const prevLen = dtApi.page.len();
            dtApi.page.len(-1).draw();
            setTimeout(function () {
                window.print();
                dtApi.page.len(prevLen).draw();
            }, 350);
            return;
        }
    } catch (e) {
        console.error(e);
    }
    window.print();
}
</script>
@endpush
