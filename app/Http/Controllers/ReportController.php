<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\DailyAttendance;
use App\Models\Department;
use App\Models\Line;
use App\Models\PfContribution;
use App\Models\SalarySheet;
use App\Models\Section;
use App\Models\StoreItem;
use App\Models\Unit;
use App\Models\WelfareSupport;
use App\Services\CompanyPermissionService;
use App\Services\ReportBuilderService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly CompanyPermissionService $permissionService,
        private readonly ReportBuilderService $reportBuilder
    ) {}

    public function index(): View
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $catalog = ReportBuilderService::catalog();
        $units = Unit::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $branches = Branch::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $departments = Department::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $sections = Section::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(['id', 'name', 'department_id']);
        $lines = Line::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(['id', 'name', 'section_id']);

        return view('reports.index', compact('company', 'catalog', 'units', 'branches', 'departments', 'sections', 'lines'));
    }

    public function view(Request $request): View
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $reportKey = (string) $request->query('report', 'daily_present_absent');
        $filters = $request->only(['from_date', 'to_date', 'month', 'unit_id', 'branch_id', 'department_id', 'section_id', 'line_id', 'employee_ids', 'mode', 'sheet_type', 'festival_name']);

        if (($filters['sheet_type'] ?? 'actual') === 'compliance' && ! $this->permissionService->userCan(auth()->user(), 'payroll.compliance', $company)) {
            abort(403, 'No permission for compliance salary sheet.');
        }

        $report = $this->reportBuilder->build($company, $reportKey, $filters);

        return view('reports.view', compact('company', 'reportKey', 'filters', 'report'));
    }

    public function export(Request $request): StreamedResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $reportKey = (string) $request->query('report', 'daily_present_absent');
        $filters = $request->only(['from_date', 'to_date', 'month', 'unit_id', 'branch_id', 'department_id', 'section_id', 'line_id', 'employee_ids', 'mode', 'sheet_type', 'festival_name']);

        if (($filters['sheet_type'] ?? 'actual') === 'compliance' && ! $this->permissionService->userCan(auth()->user(), 'payroll.compliance', $company)) {
            abort(403);
        }

        $report = $this->reportBuilder->build($company, $reportKey, $filters);
        $headers = array_merge(['SL'], $report['headers']);
        $rows = [];
        foreach ($report['rows'] as $idx => $row) {
            $rows[] = array_merge([$idx + 1], $row);
        }

        return $this->streamCsv("{$reportKey}_" . now()->format('Ymd_His') . '.csv', $headers, $rows);
    }

    public function exportAttendance(Request $request): StreamedResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $date = $request->query('date', now()->toDateString());
        $rows = DailyAttendance::with(['employee.department'])
            ->where('company_id', $company->id)
            ->whereDate('attendance_date', $date)
            ->get();

        return $this->streamCsv("attendance_{$date}.csv", ['Code', 'Name', 'Department', 'Date', 'In Time', 'Out Time', 'Status', 'Late (m)', 'OT (m)', 'EOT (m)'], $rows->map(fn ($r) => [
            $r->employee?->employee_code,
            $r->employee?->full_name,
            $r->employee?->department?->name,
            $r->attendance_date?->format('Y-m-d'),
            $r->in_time?->format('H:i:s'),
            $r->out_time?->format('H:i:s'),
            $r->status,
            $r->late_minutes,
            $r->ot_minutes,
            $r->eot_minutes,
        ])->all());
    }

    public function exportPayroll(Request $request): StreamedResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $month = $request->query('month', now()->format('Y-m'));
        $sheetType = $request->query('sheet_type', 'actual');
        if ($sheetType === 'compliance' && ! $this->permissionService->userCan(auth()->user(), 'payroll.compliance', $company)) {
            abort(403);
        }

        $rows = SalarySheet::with(['employee.department'])
            ->where('company_id', $company->id)
            ->where('salary_month', $month)
            ->where('sheet_type', $sheetType)
            ->get();

        return $this->streamCsv("payroll_{$sheetType}_{$month}.csv", ['Code', 'Name', 'Department', 'Basic', 'Gross', 'Present', 'Absent', 'OT Amt', 'Bonus', 'Deductions', 'Net Payable'], $rows->map(fn ($s) => [
            $s->employee?->employee_code,
            $s->employee?->full_name,
            $s->employee?->department?->name,
            $s->basic_salary,
            $s->gross_salary,
            $s->present_days,
            $s->absent_days,
            $s->ot_amount,
            $s->attendance_bonus,
            $s->total_deduction,
            $s->net_payable,
        ])->all());
    }

    public function exportPf(): StreamedResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $rows = PfContribution::with('employee')->where('company_id', $company->id)->get();

        return $this->streamCsv('pf_ledger.csv', ['Month', 'Code', 'Name', 'Employee PF', 'Employer PF', 'Interest', 'Total Added'], $rows->map(fn ($p) => [
            $p->salary_month,
            $p->employee?->employee_code,
            $p->employee?->full_name,
            $p->employee_amount,
            $p->employer_amount,
            $p->interest_amount,
            $p->total_added,
        ])->all());
    }

    public function exportStoreWelfare(): StreamedResponse
    {
        $company = $this->permissionService->activeCompany();
        abort_if(! $company, 404);

        $items = StoreItem::where('company_id', $company->id)->get();
        $welfares = WelfareSupport::with('employee')->where('company_id', $company->id)->get();

        $data = [];
        foreach ($items as $it) {
            $data[] = ['STORE', $it->name, $it->sku, $it->stock_qty.' '.$it->unit, $it->unit_price];
        }
        foreach ($welfares as $w) {
            $data[] = ['WELFARE', $w->employee?->full_name, $w->support_type, $w->status, $w->amount];
        }

        return $this->streamCsv('store_welfare_report.csv', ['Category', 'Item / Employee', 'SKU / Type', 'Stock / Status', 'Price / Amount'], $data);
    }

    /**
     * UTF-8 BOM CSV export compatible with Excel and Bangla/Unicode text.
     *
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, mixed>>  $rows
     */
    private function streamCsv(string $filename, array $headers, array $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel Bangla/Unicode support
            fputcsv($handle, $headers);
            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
