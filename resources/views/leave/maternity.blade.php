@extends('layouts.app')

@section('title', 'Maternity Entry')
@section('page-title', "Maternity Leave & Benefit — {$company->name}")

@section('content')
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header bg-white fw-semibold py-2">New Maternity Entry</div>
            <div class="card-body pt-2 pb-3">
                <form action="{{ route('maternity.store') }}" method="POST" id="maternityForm">@csrf
                    <div class="mb-2">
                        <label class="form-label small mb-1">Employee * <span class="text-muted">(Female / Maternity Eligible)</span></label>
                        <select name="employee_id" id="matEmp" class="form-select form-select-sm" required>
                            @foreach($employees as $e)
                                <option value="{{ $e->id }}">{{ $e->employee_code }} - {{ $e->full_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div id="matCalcAlert" class="alert alert-danger py-1 px-2 small d-none mb-2"></div>

                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small mb-1">প্রসব পূর্ববর্তী নোটিশ * <span class="text-muted">(Inform)</span></label>
                            <input type="date" name="inform_date" id="matInform" class="form-control form-control-sm" value="{{ old('inform_date') }}" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small mb-1">সম্ভাব্য প্রসবের তারিখ * <span class="text-muted">(Probable)</span></label>
                            <input type="date" name="expected_delivery_date" id="matProbable" class="form-control form-control-sm" value="{{ old('expected_delivery_date') }}" required>
                        </div>
                    </div>

                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small mb-1">ছুটি শুরুর তারিখ</label>
                            <input type="date" name="leave_start_date" id="matStart" class="form-control form-control-sm bg-light" value="{{ old('leave_start_date') }}" required readonly>
                        </div>
                        <div class="col-6">
                            <label class="form-label small mb-1">ছুটি শেষের তারিখ</label>
                            <input type="date" name="leave_end_date" id="matEnd" class="form-control form-control-sm bg-light" value="{{ old('leave_end_date') }}" required readonly>
                        </div>
                    </div>

                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small mb-1">প্রথম কিস্তির তারিখ</label>
                            <input type="date" name="first_installment_date" id="matFirstDate" class="form-control form-control-sm bg-light" value="{{ old('first_installment_date') }}" readonly>
                        </div>
                        <div class="col-6">
                            <label class="form-label small mb-1">দ্বিতীয় কিস্তির তারিখ</label>
                            <input type="date" name="second_installment_date" id="matSecondDate" class="form-control form-control-sm bg-light" value="{{ old('second_installment_date') }}" readonly>
                        </div>
                    </div>

                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small mb-1">প্রদেয় দিন (প্রতি কিস্তি)</label>
                            <input type="number" name="pay_day" id="matPayDay" class="form-control form-control-sm bg-light" value="{{ old('pay_day', (int) floor($mlDays / 2)) }}" readonly>
                        </div>
                        <div class="col-6">
                            <label class="form-label small mb-1">মোট প্রদেয় দিন</label>
                            <input type="number" name="total_pay_day" id="matTotalPayDay" class="form-control form-control-sm bg-light" value="{{ old('total_pay_day', $mlDays) }}" readonly>
                        </div>
                    </div>

                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small mb-1">Prev. Month Salary</label>
                            <input type="number" step="0.01" name="prev_month_salary" id="matPrevSal" class="form-control form-control-sm" value="{{ old('prev_month_salary', 0) }}">
                        </div>
                        <div class="col-6">
                            <label class="form-label small mb-1">Attendance Bonus</label>
                            <input type="number" step="0.01" name="attn_bonus" id="matAttnBonus" class="form-control form-control-sm" value="{{ old('attn_bonus', 0) }}">
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small mb-1">1st Installment (৳)</label>
                            <input type="number" step="0.01" name="first_installment_amount" id="matFirstAmt" class="form-control form-control-sm" value="{{ old('first_installment_amount', 0) }}">
                        </div>
                        <div class="col-6">
                            <label class="form-label small mb-1">2nd Installment (৳)</label>
                            <input type="number" step="0.01" name="second_installment_amount" id="matSecondAmt" class="form-control form-control-sm" value="{{ old('second_installment_amount', 0) }}">
                        </div>
                    </div>

                    <button class="btn btn-primary btn-sm w-100">Save Maternity Entry</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header bg-white fw-semibold py-2">Maternity List</div>
            <div class="card-body pt-2">
                <div class="table-responsive">
                    <table class="table table-bordered table-sm align-middle" style="font-size:12px;">
                        <thead class="table-light">
                            <tr>
                                <th>SL</th>
                                <th>Employee</th>
                                <th>Prev. Sal / Attn</th>
                                <th>Fest. / Other</th>
                                <th>Inform / Probable</th>
                                <th>Leave Period</th>
                                <th>1st Inst.</th>
                                <th>2nd Inst.</th>
                                <th>Days</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($records as $idx => $rec)
                                <tr>
                                    <td>{{ $idx + 1 }}</td>
                                    <td>
                                        <div class="fw-semibold">{{ $rec->employee?->full_name }}</div>
                                        <div class="text-muted" style="font-size:11px;">{{ $rec->employee?->employee_code }}</div>
                                    </td>
                                    <td class="text-nowrap">
                                        <div>{{ number_format((float) $rec->prev_month_salary, 0) }}</div>
                                        <div class="text-muted" style="font-size:11px;">Attn: {{ number_format((float) $rec->attn_bonus, 0) }}</div>
                                    </td>
                                    <td class="text-nowrap">
                                        <div>FB: {{ number_format((float) $rec->festival_bonus, 0) }}</div>
                                        <div class="text-muted" style="font-size:11px;">Oth: {{ number_format((float) $rec->other_benefit, 0) }}</div>
                                    </td>
                                    <td class="text-nowrap" style="font-size:11px;">
                                        <div>Inf: {{ $rec->inform_date?->format('Y-m-d') ?? '-' }}</div>
                                        <div>Prob: {{ $rec->expected_delivery_date?->format('Y-m-d') ?? '-' }}</div>
                                    </td>
                                    <td class="text-nowrap" style="font-size:11px;">
                                        {{ $rec->leave_start_date->format('Y-m-d') }}<br>&rarr; {{ $rec->leave_end_date->format('Y-m-d') }}
                                    </td>
                                    <td class="text-nowrap">
                                        <div class="fw-semibold">{{ number_format((float) $rec->first_installment_amount, 2) }}</div>
                                        <div class="text-muted" style="font-size:10px;">{{ $rec->first_installment_date?->format('Y-m-d') ?? '-' }}</div>
                                    </td>
                                    <td class="text-nowrap">
                                        <div class="fw-semibold">{{ number_format((float) $rec->second_installment_amount, 2) }}</div>
                                        <div class="text-muted" style="font-size:10px;">{{ $rec->second_installment_date?->format('Y-m-d') ?? '-' }}</div>
                                    </td>
                                    <td class="text-center">{{ $rec->total_pay_day ?: ($rec->leave_start_date->diffInDays($rec->leave_end_date) + 1) }}</td>
                                    <td><span class="badge bg-{{ $rec->status === 'completed' ? 'success' : 'info text-dark' }} text-uppercase">{{ $rec->status }}</span></td>
                                    <td class="text-nowrap">
                                        <div class="dropdown">
                                            <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle py-0 px-2" data-bs-toggle="dropdown" style="font-size:11px;">Action</button>
                                            <ul class="dropdown-menu dropdown-menu-end shadow-sm" style="font-size:12px;">
                                                <li><button type="button" class="dropdown-item btn-mat-print" data-url="{{ route('maternity.print', [$rec, 1]) }}"><i class="fa-solid fa-print me-2"></i>1st Installment Print</button></li>
                                                <li><button type="button" class="dropdown-item btn-mat-print" data-url="{{ route('maternity.print', [$rec, 2]) }}"><i class="fa-solid fa-print me-2"></i>2nd Installment Print</button></li>
                                                <li><button type="button" class="dropdown-item text-primary btn-mat-edit" data-rec='@json($rec)' data-action="{{ route('maternity.update', $rec) }}"><i class="fa-solid fa-pen me-2"></i>Edit Benefit</button></li>
                                                <li><hr class="dropdown-divider my-1"></li>
                                                <li>
                                                    <form action="{{ route('maternity.destroy', $rec) }}" method="POST" onsubmit="return confirm('Delete this maternity record and linked leave?')">
                                                        @csrf @method('DELETE')
                                                        <button class="dropdown-item text-danger"><i class="fa-solid fa-trash me-2"></i>Delete</button>
                                                    </form>
                                                </li>
                                            </ul>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="11" class="text-center text-muted py-3">No maternity records found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="editMaternityModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form method="POST" id="editMaternityForm">@csrf @method('PUT')
                <div class="modal-header py-2">
                    <h6 class="modal-title fw-semibold">Update Maternity Benefit</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-2 mb-2">
                        <div class="col-6"><label class="form-label small mb-1">Festival Bonus</label><input type="number" step="0.01" name="festival_bonus" id="em_fest_bonus" class="form-control form-control-sm"></div>
                        <div class="col-6"><label class="form-label small mb-1">Festival Month</label><input type="month" name="festival_month" id="em_fest_month" class="form-control form-control-sm"></div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6"><label class="form-label small mb-1">Other Benefit</label><input type="number" step="0.01" name="other_benefit" id="em_other_ben" class="form-control form-control-sm"></div>
                        <div class="col-6"><label class="form-label small mb-1">Benefit Month</label><input type="month" name="benefit_month" id="em_ben_month" class="form-control form-control-sm"></div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6"><label class="form-label small mb-1">1st Installment (৳)</label><input type="number" step="0.01" name="first_installment_amount" id="em_first_amt" class="form-control form-control-sm"></div>
                        <div class="col-6"><label class="form-label small mb-1">2nd Installment (৳)</label><input type="number" step="0.01" name="second_installment_amount" id="em_second_amt" class="form-control form-control-sm"></div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small mb-1">Status</label>
                        <select name="status" id="em_status" class="form-select form-select-sm">
                            <option value="active">Active</option>
                            <option value="completed">Completed</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary btn-sm">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<iframe id="maternityPrintFrame" class="d-none"></iframe>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const empEl = document.getElementById('matEmp');
    const probEl = document.getElementById('matProbable');
    const alertEl = document.getElementById('matCalcAlert');

    async function calculateMaternity() {
        const empId = empEl?.value;
        const probable = probEl?.value;
        if (!empId || !probable) return;
        alertEl?.classList.add('d-none');

        try {
            const res = await fetch(`{{ route('maternity.calculate', [], false) }}?employee_id=${encodeURIComponent(empId)}&expected_delivery_date=${encodeURIComponent(probable)}`);
            const data = await res.json();
            if (!res.ok) {
                if (alertEl) {
                    alertEl.textContent = data.error || 'Could not calculate maternity dates.';
                    alertEl.classList.remove('d-none');
                }
                return;
            }
            document.getElementById('matStart').value = data.leave_start_date;
            document.getElementById('matEnd').value = data.leave_end_date;
            document.getElementById('matFirstDate').value = data.first_installment_date;
            document.getElementById('matSecondDate').value = data.second_installment_date;
            document.getElementById('matPayDay').value = data.half_ml;
            document.getElementById('matTotalPayDay').value = data.lv_ml;
            document.getElementById('matPrevSal').value = data.prev_month_salary;
            document.getElementById('matAttnBonus').value = data.attn_bonus;
            document.getElementById('matFirstAmt').value = data.first_installment_amount;
            document.getElementById('matSecondAmt').value = data.second_installment_amount;
        } catch (e) {
            console.error(e);
        }
    }

    probEl?.addEventListener('change', calculateMaternity);
    empEl?.addEventListener('change', calculateMaternity);
    window.addEventListener('load', function () {
        if (window.jQuery && empEl) {
            jQuery(empEl).on('change', calculateMaternity);
        }
    });

    document.querySelectorAll('.btn-mat-edit').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const r = JSON.parse(this.dataset.rec);
            document.getElementById('editMaternityForm').action = this.dataset.action;
            document.getElementById('em_fest_bonus').value = r.festival_bonus ?? 0;
            document.getElementById('em_fest_month').value = r.festival_month ?? '';
            document.getElementById('em_other_ben').value = r.other_benefit ?? 0;
            document.getElementById('em_ben_month').value = r.benefit_month ?? '';
            document.getElementById('em_first_amt').value = r.first_installment_amount ?? 0;
            document.getElementById('em_second_amt').value = r.second_installment_amount ?? 0;
            document.getElementById('em_status').value = r.status ?? 'active';
            new bootstrap.Modal(document.getElementById('editMaternityModal')).show();
        });
    });

    document.querySelectorAll('.btn-mat-print').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const frame = document.getElementById('maternityPrintFrame');
            if (!frame) return;
            frame.onload = function () {
                frame.contentWindow.focus();
                frame.contentWindow.print();
            };
            frame.src = this.dataset.url;
        });
    });
});
</script>
@endpush
