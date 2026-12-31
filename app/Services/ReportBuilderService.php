<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\Company;
use App\Models\DailyAttendance;
use App\Models\DisciplineRecognition;
use App\Models\EarnLeave;
use App\Models\Employee;
use App\Models\EmployeeExit;
use App\Models\EmployeeLifecycle;
use App\Models\FestivalBonus;
use App\Models\GatePass;
use App\Models\JobApplication;
use App\Models\KpiAppraisal;
use App\Models\LeaveApplication;
use App\Models\Loan;
use App\Models\LunchDailyEntry;
use App\Models\MaternityRecord;
use App\Models\Movement;
use App\Models\PfContribution;
use App\Models\ProductionLog;
use App\Models\Requisition;
use App\Models\SalarySheet;
use App\Models\SnackDistribution;
use App\Models\StoreItem;
use App\Models\WelfareSupport;
use Illuminate\Support\Facades\DB;

class ReportBuilderService
{
    /**
     * Catalog of all 25 unified reports across Garments, Corporate (Smart HRM), and Bank.
     *
     * @return array<string, array<int, array{key: string, title: string, desc: string, icon: string}>>
     */
    public static function catalog(): array
    {
        return [
            'Attendance & Manpower' => [
                ['key' => 'daily_present_absent', 'title' => 'Daily Attendance (Out-In / Status)', 'desc' => 'Mode-wise daily In/Out, Late & OT/EOT (Actual, 7PM, 9PM, 10PM, 12AM)', 'icon' => 'fa-fingerprint'],
                ['key' => 'daily_attendance_summary', 'title' => 'Daily Attendance Summary (Dept / Line)', 'desc' => 'Department & Line-wise Present, Late, Absent, Leave & Present %', 'icon' => 'fa-table-list'],
                ['key' => 'daily_ot_costing', 'title' => 'Daily OT & Costing Report (Garments)', 'desc' => 'Daily employee-wise OT hours, OT rate & OT costing amount', 'icon' => 'fa-coins'],
                ['key' => 'ot_acknowledgement', 'title' => 'OT Acknowledgement Sheet (Signature)', 'desc' => 'Monthly OT hours, rate, payable amount & signature sheet', 'icon' => 'fa-signature'],
                ['key' => 'daily_absent', 'title' => 'Daily Absent Report', 'desc' => 'Absent employees list for selected date & department', 'icon' => 'fa-user-xmark'],
                ['key' => 'daily_late', 'title' => 'Daily Late Report', 'desc' => 'Late arrival employees with late minutes', 'icon' => 'fa-clock'],
                ['key' => 'continuous_present_ot', 'title' => 'Continuous Attendance & OT Summary', 'desc' => 'Date-range Present, Absent, Late, Leave & Total OT hours', 'icon' => 'fa-calendar-check'],
                ['key' => 'holiday_weekend_present', 'title' => 'Holiday / Weekend Present Report', 'desc' => 'Employees present on holidays or weekends', 'icon' => 'fa-sun'],
                ['key' => 'manpower_summary', 'title' => 'Manpower Summary (Dept / Gender)', 'desc' => 'Department-wise active Male/Female & total headcount', 'icon' => 'fa-users'],
                ['key' => 'new_join', 'title' => 'New Join Employee Report', 'desc' => 'Employees joined within selected date range', 'icon' => 'fa-user-plus'],
                ['key' => 'resign_left', 'title' => 'Resign / Left / Separated Report', 'desc' => 'Resigned, left & terminated employees with settlement status', 'icon' => 'fa-user-minus'],
            ],
            'Leave, Maternity & Movement' => [
                ['key' => 'leave_register', 'title' => 'Leave Register / Transaction Report', 'desc' => 'CL, SL, EL, ML applications & approval status', 'icon' => 'fa-calendar-days'],
                ['key' => 'earn_leave_summary', 'title' => 'Earn Leave (EL) & Encashment Report', 'desc' => 'Yearly earned days, encashed days & payable amount', 'icon' => 'fa-piggy-bank'],
                ['key' => 'maternity_report', 'title' => 'Maternity Leave & Installments Report', 'desc' => 'EDD, leave dates, 1st & 2nd installment payments', 'icon' => 'fa-person-pregnant'],
                ['key' => 'movement_ta_report', 'title' => 'Movement & Gate Pass Report', 'desc' => 'Official/personal movement & short gate pass logs', 'icon' => 'fa-route'],
            ],
            'Payroll, Bonus, Increment & PF' => [
                ['key' => 'salary_sheet', 'title' => 'Monthly Salary Sheet (Actual / Compliance)', 'desc' => 'Full monthly salary register with Basic, Gross, OT, Bonus & Net', 'icon' => 'fa-money-check-dollar'],
                ['key' => 'optional_allowances_sheet', 'title' => 'Night / Tiffin / Iftar / Holiday Sheet', 'desc' => 'Separate monthly allowance disbursement sheet', 'icon' => 'fa-moon'],
                ['key' => 'salary_summary', 'title' => 'Department-Wise Salary Summary', 'desc' => 'Department headcount, Gross, OT, Deductions & Net Payable', 'icon' => 'fa-chart-pie'],
                ['key' => 'advance_loan', 'title' => 'Advance Salary & Loan Ledger', 'desc' => 'Active/closed loans, installments & remaining balance', 'icon' => 'fa-hand-holding-dollar'],
                ['key' => 'festival_bonus', 'title' => 'Festival Bonus Report', 'desc' => 'Eid / Puja festival bonus sheet by religion & service days', 'icon' => 'fa-gift'],
                ['key' => 'increment_promotion', 'title' => 'Increment & Promotion Report', 'desc' => 'Salary increments and designation promotions in date range', 'icon' => 'fa-arrow-trend-up'],
                ['key' => 'piece_rate_production', 'title' => 'Piece-Rate Production Log Report', 'desc' => 'Garments operation/piece-rate output & earnings', 'icon' => 'fa-scissors'],
                ['key' => 'pf_ledger', 'title' => 'Provident Fund (PF) & Interest Ledger', 'desc' => 'Employee + Employer PF & Bank interest contributions', 'icon' => 'fa-vault'],
                ['key' => 'tax_tds_certificate', 'title' => 'Earning & Tax (TDS) Report (TIN)', 'desc' => 'Monthly/Yearly source-wise earnings & lump-sum TDS for TIN return', 'icon' => 'fa-file-invoice-dollar'],
            ],
            'Store, Lunch, Snacks, Welfare & Talent' => [
                ['key' => 'store_inventory', 'title' => 'Store Inventory & Low Stock Report', 'desc' => 'Stock quantity, unit price, valuation & reorder alerts', 'icon' => 'fa-boxes-stacked'],
                ['key' => 'assets_register', 'title' => 'Assets & Accessories Allocation', 'desc' => 'Laptops, furniture & accessories assigned to employees', 'icon' => 'fa-laptop'],
                ['key' => 'bill_requisitions', 'title' => 'Bill & Travel Requisitions Report', 'desc' => 'TA/DA, purchase & conveyance requisitions by status', 'icon' => 'fa-file-invoice'],
                ['key' => 'lunch_report', 'title' => 'Lunch Consumption & Billing Report', 'desc' => 'Employee-wise lunch count, payable & company subsidy', 'icon' => 'fa-utensils'],
                ['key' => 'snack_curd_report', 'title' => 'Snacks & Curd Distribution Report', 'desc' => 'Snacks/curd distribution quantities & costs', 'icon' => 'fa-mug-hot'],
                ['key' => 'welfare_discipline', 'title' => 'Bank Welfare & Discipline/Recognition', 'desc' => 'Education/medical/funeral support & recognition records', 'icon' => 'fa-hand-holding-heart'],
                ['key' => 'kpi_recruitment', 'title' => 'KPI Appraisal & Recruitment Pipeline', 'desc' => 'Employee KPI scores & ATS candidate pipeline', 'icon' => 'fa-chart-line'],
            ],
        ];
    }

    /**
     * Build headers, rows, and optional summary totals for any report key.
     *
     * @param  array<string, mixed>  $filters
     * @return array{title: string, subtitle: string, headers: array<int, string>, rows: array<int, array<int, mixed>>, totals: array<string, string>}
     */
    public function build(Company $company, string $reportKey, array $filters): array
    {
        $fromDate = $filters['from_date'] ?? now()->toDateString();
        $toDate = $filters['to_date'] ?? now()->toDateString();
        $month = $filters['month'] ?? now()->format('Y-m');
        $deptId = ! empty($filters['department_id']) ? (int) $filters['department_id'] : null;
        $mode = $filters['mode'] ?? 'actual';
        $sheetType = $filters['sheet_type'] ?? 'actual';

        return match ($reportKey) {
            'daily_present_absent', 'daily_absent', 'daily_late' => $this->buildDailyAttendance($company, $reportKey, $fromDate, $filters, $mode),
            'daily_attendance_summary' => $this->buildDailyAttendanceSummary($company, $fromDate, $filters),
            'daily_ot_costing' => $this->buildDailyOtCosting($company, $fromDate, $filters, $mode),
            'ot_acknowledgement' => $this->buildOtAcknowledgement($company, $month, $filters, $mode),
            'continuous_present_ot' => $this->buildContinuousAttendance($company, $fromDate, $toDate, $filters, $mode),
            'holiday_weekend_present' => $this->buildHolidayWeekendPresent($company, $fromDate, $toDate, $deptId),
            'manpower_summary' => $this->buildManpowerSummary($company),
            'new_join' => $this->buildNewJoin($company, $fromDate, $toDate, $deptId),
            'resign_left' => $this->buildResignLeft($company, $fromDate, $toDate),
            'leave_register' => $this->buildLeaveRegister($company, $fromDate, $toDate, $deptId),
            'earn_leave_summary' => $this->buildEarnLeave($company, substr($month, 0, 4)),
            'maternity_report' => $this->buildMaternity($company),
            'movement_ta_report' => $this->buildMovementGatePass($company, $fromDate, $toDate),
            'salary_sheet' => $this->buildSalarySheet($company, $month, $sheetType, $deptId),
            'optional_allowances_sheet' => $this->buildOptionalAllowancesSheet($company, $month, $deptId),
            'salary_summary' => $this->buildSalarySummary($company, $month, $sheetType),
            'advance_loan' => $this->buildLoans($company),
            'festival_bonus' => $this->buildFestivalBonus($company, $filters),
            'increment_promotion' => $this->buildIncrementPromotion($company, $fromDate, $toDate),
            'piece_rate_production' => $this->buildPieceRate($company, $fromDate, $toDate),
            'pf_ledger' => $this->buildPfLedger($company, $month),
            'tax_tds_certificate' => $this->buildTaxTdsCertificate($company, $fromDate, $toDate, $month, $sheetType, $filters),
            'store_inventory' => $this->buildStoreInventory($company),
            'assets_register' => $this->buildAssets($company),
            'bill_requisitions' => $this->buildRequisitions($company, $fromDate, $toDate),
            'lunch_report' => $this->buildLunch($company, $month),
            'snack_curd_report' => $this->buildSnacks($company, $fromDate, $toDate),
            'welfare_discipline' => $this->buildWelfareDiscipline($company),
            'kpi_recruitment' => $this->buildKpiRecruitment($company),
            default => abort(404, 'Unknown report type.'),
        };
    }

    private function applyEmployeeFilters($query, array $filters, string $relation = 'employee')
    {
        $empIds = array_values(array_filter((array) ($filters['employee_ids'] ?? [])));
        $unitId = ! empty($filters['unit_id']) ? (int) $filters['unit_id'] : null;
        $branchId = ! empty($filters['branch_id']) ? (int) $filters['branch_id'] : null;
        $deptId = ! empty($filters['department_id']) ? (int) $filters['department_id'] : null;
        $secId = ! empty($filters['section_id']) ? (int) $filters['section_id'] : null;
        $lineId = ! empty($filters['line_id']) ? (int) $filters['line_id'] : null;

        if (empty($empIds) && ! $unitId && ! $branchId && ! $deptId && ! $secId && ! $lineId) {
            return $query;
        }

        return $query->whereHas($relation, function ($q) use ($empIds, $unitId, $branchId, $deptId, $secId, $lineId) {
            $q->when(! empty($empIds), fn ($sub) => $sub->whereIn('id', $empIds))
                ->when(empty($empIds) && $unitId, fn ($sub) => $sub->where('unit_id', $unitId))
                ->when(empty($empIds) && $branchId, fn ($sub) => $sub->where('branch_id', $branchId))
                ->when(empty($empIds) && $deptId, fn ($sub) => $sub->where('department_id', $deptId))
                ->when(empty($empIds) && $secId, fn ($sub) => $sub->where('section_id', $secId))
                ->when(empty($empIds) && $lineId, fn ($sub) => $sub->where('line_id', $lineId));
        });
    }

    private function buildDailyAttendance(Company $company, string $key, string $date, array $filters, string $mode): array
    {
        $query = DailyAttendance::with(['employee.department:id,name', 'employee.designation:id,name', 'shift:id,name'])
            ->where('company_id', $company->id)
            ->whereDate('attendance_date', $date);

        $this->applyEmployeeFilters($query, $filters);
        if ($key === 'daily_absent') {
            $query->where('status', 'absent');
        } elseif ($key === 'daily_late') {
            $query->where('status', 'late');
        }

        $records = $query->orderBy('employee_id')->get();
        $capOtMinutes = match ($mode) {
            '7pm' => 120,
            '9pm' => 240,
            '10pm' => 300,
            '12am' => 420,
            default => null,
        };

        $rows = [];
        foreach ($records as $r) {
            $otMin = $capOtMinutes !== null ? min((int) $r->ot_minutes, $capOtMinutes) : (int) $r->ot_minutes;
            $otHrs = round($otMin / 60, 2);
            $otRate = (float) ($r->employee?->ot_rate ?? 0);
            $rows[] = [
                $r->employee?->employee_code ?? '-',
                $r->employee?->full_name ?? '-',
                $r->employee?->department?->name ?? '-',
                $r->employee?->designation?->name ?? '-',
                $r->shift?->name ?? '-',
                $r->in_time?->format('H:i:s') ?? '-',
                $r->out_time?->format('H:i:s') ?? '-',
                strtoupper($r->status),
                $r->late_minutes,
                $otHrs,
                number_format($otRate, 2),
                number_format($otHrs * $otRate, 2),
            ];
        }

        $title = match ($key) {
            'daily_absent' => 'Daily Absent Report',
            'daily_late' => 'Daily Late Report',
            default => 'Daily Attendance Report',
        };

        return [
            'title' => $title,
            'subtitle' => "Date: {$date} | Mode: " . strtoupper($mode),
            'headers' => ['Code', 'Employee Name', 'Department', 'Designation', 'Shift', 'In Time', 'Out Time', 'Status', 'Late (m)', 'OT (hrs)', 'OT Rate', 'OT Amt'],
            'rows' => $rows,
            'totals' => [
                'Total Records' => (string) count($rows),
                'Present' => (string) $records->whereIn('status', ['present', 'late'])->count(),
                'Absent' => (string) $records->where('status', 'absent')->count(),
                'Leave' => (string) $records->where('status', 'leave')->count(),
            ],
        ];
    }

    private function buildContinuousAttendance(Company $company, string $from, string $to, array $filters, string $mode): array
    {
        $empIds = array_values(array_filter((array) ($filters['employee_ids'] ?? [])));
        $unitId = ! empty($filters['unit_id']) ? (int) $filters['unit_id'] : null;
        $branchId = ! empty($filters['branch_id']) ? (int) $filters['branch_id'] : null;
        $deptId = ! empty($filters['department_id']) ? (int) $filters['department_id'] : null;
        $secId = ! empty($filters['section_id']) ? (int) $filters['section_id'] : null;
        $lineId = ! empty($filters['line_id']) ? (int) $filters['line_id'] : null;

        $rowsDb = DB::table('daily_attendances as da')
            ->join('employees as e', 'e.id', '=', 'da.employee_id')
            ->leftJoin('departments as d', 'd.id', '=', 'e.department_id')
            ->where('da.company_id', $company->id)
            ->whereBetween('da.attendance_date', [$from, $to])
            ->when(! empty($empIds), fn ($q) => $q->whereIn('e.id', $empIds))
            ->when(empty($empIds) && $unitId, fn ($q) => $q->where('e.unit_id', $unitId))
            ->when(empty($empIds) && $branchId, fn ($q) => $q->where('e.branch_id', $branchId))
            ->when(empty($empIds) && $deptId, fn ($q) => $q->where('e.department_id', $deptId))
            ->when(empty($empIds) && $secId, fn ($q) => $q->where('e.section_id', $secId))
            ->when(empty($empIds) && $lineId, fn ($q) => $q->where('e.line_id', $lineId))
            ->groupBy('e.id', 'e.employee_code', 'e.first_name', 'e.last_name', 'e.ot_rate', 'd.name')
            ->orderBy('e.employee_code')
            ->selectRaw("
                e.employee_code,
                e.first_name,
                e.last_name,
                e.ot_rate,
                COALESCE(d.name, '-') as dept_name,
                SUM(CASE WHEN da.status IN ('present','late') THEN 1 ELSE 0 END) as present_days,
                SUM(CASE WHEN da.status = 'absent' THEN 1 ELSE 0 END) as absent_days,
                SUM(CASE WHEN da.status = 'late' THEN 1 ELSE 0 END) as late_days,
                SUM(CASE WHEN da.status = 'leave' THEN 1 ELSE 0 END) as leave_days,
                SUM(da.ot_minutes) as total_ot_min
            ")
            ->get();

        $rows = [];
        foreach ($rowsDb as $r) {
            $otHrs = round(((int) $r->total_ot_min) / 60, 2);
            $otRate = (float) ($r->ot_rate ?? 0);
            $rows[] = [
                $r->employee_code,
                trim(($r->first_name ?? '') . ' ' . ($r->last_name ?? '')),
                $r->dept_name,
                (int) $r->present_days,
                (int) $r->absent_days,
                (int) $r->late_days,
                (int) $r->leave_days,
                $otHrs,
                number_format($otRate, 2),
                number_format($otHrs * $otRate, 2),
            ];
        }

        return [
            'title' => 'Continuous Attendance & OT Summary',
            'subtitle' => "Period: {$from} to {$to} | Mode: " . strtoupper($mode),
            'headers' => ['Code', 'Employee Name', 'Department', 'Present', 'Absent', 'Late', 'Leave', 'Total OT (hrs)', 'OT Rate', 'OT Amt'],
            'rows' => $rows,
            'totals' => ['Employees' => (string) count($rows)],
        ];
    }

    private function buildHolidayWeekendPresent(Company $company, string $from, string $to, ?int $deptId): array
    {
        $records = DailyAttendance::with(['employee.department:id,name'])
            ->where('company_id', $company->id)
            ->whereBetween('attendance_date', [$from, $to])
            ->whereIn('status', ['holiday', 'weekend'])
            ->whereNotNull('in_time')
            ->when($deptId, fn ($q) => $q->whereHas('employee', fn ($eq) => $eq->where('department_id', $deptId)))
            ->orderBy('attendance_date')
            ->get();

        $rows = $records->map(fn ($r) => [
            $r->attendance_date?->format('Y-m-d'),
            $r->employee?->employee_code ?? '-',
            $r->employee?->full_name ?? '-',
            $r->employee?->department?->name ?? '-',
            strtoupper($r->status),
            $r->in_time?->format('H:i:s') ?? '-',
            $r->out_time?->format('H:i:s') ?? '-',
        ])->all();

        return [
            'title' => 'Holiday & Weekend Present Report',
            'subtitle' => "Period: {$from} to {$to}",
            'headers' => ['Date', 'Code', 'Employee Name', 'Department', 'Day Type', 'In Time', 'Out Time'],
            'rows' => $rows,
            'totals' => ['Total Records' => (string) count($rows)],
        ];
    }

    private function buildManpowerSummary(Company $company): array
    {
        $rowsDb = DB::table('employees as e')
            ->leftJoin('departments as d', 'd.id', '=', 'e.department_id')
            ->where('e.company_id', $company->id)
            ->where('e.status', 'active')
            ->groupBy('d.name')
            ->orderBy('d.name')
            ->selectRaw("
                COALESCE(d.name, 'Unassigned') as dept_name,
                SUM(CASE WHEN e.gender = 'male' THEN 1 ELSE 0 END) as male_cnt,
                SUM(CASE WHEN e.gender = 'female' THEN 1 ELSE 0 END) as female_cnt,
                COUNT(*) as total_cnt,
                SUM(e.gross_salary) as total_gross
            ")
            ->get();

        $rows = [];
        $totMale = 0;
        $totFemale = 0;
        $totAll = 0;
        $totGross = 0.0;
        foreach ($rowsDb as $r) {
            $totMale += (int) $r->male_cnt;
            $totFemale += (int) $r->female_cnt;
            $totAll += (int) $r->total_cnt;
            $totGross += (float) $r->total_gross;
            $rows[] = [$r->dept_name, (int) $r->male_cnt, (int) $r->female_cnt, (int) $r->total_cnt, number_format((float) $r->total_gross, 2)];
        }

        return [
            'title' => 'Department-Wise Manpower Summary',
            'subtitle' => 'Active Employees Breakdown',
            'headers' => ['Department', 'Male', 'Female', 'Total Headcount', 'Total Gross Salary'],
            'rows' => $rows,
            'totals' => [
                'Male' => (string) $totMale,
                'Female' => (string) $totFemale,
                'Total Headcount' => (string) $totAll,
                'Total Gross' => number_format($totGross, 2),
            ],
        ];
    }

    private function buildNewJoin(Company $company, string $from, string $to, ?int $deptId): array
    {
        $emps = Employee::with(['department:id,name', 'designation:id,name'])
            ->where('company_id', $company->id)
            ->whereBetween('join_date', [$from, $to])
            ->when($deptId, fn ($q) => $q->where('department_id', $deptId))
            ->orderBy('join_date')
            ->get();

        $rows = $emps->map(fn ($e) => [
            $e->employee_code,
            $e->full_name,
            $e->department?->name ?? '-',
            $e->designation?->name ?? '-',
            $e->join_date?->format('Y-m-d') ?? '-',
            number_format((float) $e->gross_salary, 2),
            strtoupper($e->status),
        ])->all();

        return [
            'title' => 'New Join Employee Report',
            'subtitle' => "Joined between {$from} and {$to}",
            'headers' => ['Code', 'Employee Name', 'Department', 'Designation', 'Join Date', 'Gross Salary', 'Status'],
            'rows' => $rows,
            'totals' => ['New Joiners' => (string) count($rows)],
        ];
    }

    private function buildResignLeft(Company $company, string $from, string $to): array
    {
        $exits = EmployeeExit::where('company_id', $company->id)
            ->whereBetween('exit_date', [$from, $to])
            ->orderBy('exit_date')
            ->get();
        $emps = Employee::whereIn('id', $exits->pluck('employee_id'))->get()->keyBy('id');

        $rows = $exits->map(function ($ex) use ($emps) {
            $e = $emps[$ex->employee_id] ?? null;

            return [
                $e?->employee_code ?? '-',
                $e?->full_name ?? '-',
                strtoupper($ex->exit_type),
                $ex->exit_date?->format('Y-m-d') ?? '-',
                $ex->reason ?? '-',
                $ex->is_settled ? 'Settled' : 'Pending',
            ];
        })->all();

        return [
            'title' => 'Resign / Left / Separated Employee Report',
            'subtitle' => "Period: {$from} to {$to}",
            'headers' => ['Code', 'Employee Name', 'Exit Type', 'Exit Date', 'Reason', 'Settlement'],
            'rows' => $rows,
            'totals' => ['Total Separated' => (string) count($rows)],
        ];
    }

    private function buildLeaveRegister(Company $company, string $from, string $to, ?int $deptId): array
    {
        $apps = LeaveApplication::with(['employee.department:id,name', 'leaveType:id,name'])
            ->where('company_id', $company->id)
            ->whereBetween('from_date', [$from, $to])
            ->when($deptId, fn ($q) => $q->whereHas('employee', fn ($eq) => $eq->where('department_id', $deptId)))
            ->orderBy('from_date')
            ->get();

        $rows = $apps->map(fn ($a) => [
            $a->employee?->employee_code ?? '-',
            $a->employee?->full_name ?? '-',
            $a->employee?->department?->name ?? '-',
            $a->leaveType?->name ?? '-',
            $a->from_date?->format('Y-m-d') ?? '-',
            $a->to_date?->format('Y-m-d') ?? '-',
            $a->total_days,
            strtoupper($a->status),
        ])->all();

        return [
            'title' => 'Leave Register / Transaction Report',
            'subtitle' => "Period: {$from} to {$to}",
            'headers' => ['Code', 'Employee Name', 'Department', 'Leave Type', 'From', 'To', 'Days', 'Status'],
            'rows' => $rows,
            'totals' => ['Applications' => (string) count($rows)],
        ];
    }

    private function buildEarnLeave(Company $company, string $year): array
    {
        $els = EarnLeave::with('employee:id,employee_code,first_name,last_name')
            ->where('company_id', $company->id)
            ->where('year', (int) $year)
            ->get();

        $rows = $els->map(fn ($el) => [
            $el->employee?->employee_code ?? '-',
            $el->employee?->full_name ?? '-',
            $el->year,
            $el->present_days,
            $el->earned_days,
            $el->encashed_days,
            number_format((float) $el->encashment_amount, 2),
            $el->is_paid ? 'Paid' : 'Unpaid',
        ])->all();

        return [
            'title' => 'Earn Leave (EL) & Encashment Report',
            'subtitle' => "Year: {$year}",
            'headers' => ['Code', 'Employee Name', 'Year', 'Present Days', 'Earned Days', 'Encashed Days', 'Amount', 'Status'],
            'rows' => $rows,
            'totals' => ['Total Amount' => number_format((float) $els->sum('encashment_amount'), 2)],
        ];
    }

    private function buildMaternity(Company $company): array
    {
        $recs = MaternityRecord::with('employee:id,employee_code,first_name,last_name')
            ->where('company_id', $company->id)
            ->latest()
            ->get();

        $rows = $recs->map(fn ($m) => [
            $m->employee?->employee_code ?? '-',
            $m->employee?->full_name ?? '-',
            $m->expected_delivery_date?->format('Y-m-d') ?? '-',
            $m->leave_start_date?->format('Y-m-d') ?? '-',
            $m->leave_end_date?->format('Y-m-d') ?? '-',
            number_format((float) $m->first_installment_amount, 2),
            number_format((float) $m->second_installment_amount, 2),
            strtoupper($m->status),
        ])->all();

        return [
            'title' => 'Maternity Leave & Installments Report',
            'subtitle' => 'All Maternity Records',
            'headers' => ['Code', 'Employee Name', 'EDD', 'Leave Start', 'Leave End', '1st Installment', '2nd Installment', 'Status'],
            'rows' => $rows,
            'totals' => ['Total Cases' => (string) count($rows)],
        ];
    }

    private function buildMovementGatePass(Company $company, string $from, string $to): array
    {
        $moves = Movement::with('employee:id,employee_code,first_name,last_name')
            ->where('company_id', $company->id)
            ->whereBetween('movement_date', [$from, $to])
            ->get();
        $passes = GatePass::with('employee:id,employee_code,first_name,last_name')
            ->where('company_id', $company->id)
            ->whereBetween('pass_date', [$from, $to])
            ->get();

        $rows = [];
        foreach ($moves as $m) {
            $rows[] = ['Movement', $m->movement_date?->format('Y-m-d'), $m->employee?->employee_code ?? '-', $m->employee?->full_name ?? '-', $m->out_time . ' - ' . ($m->in_time ?? '-'), $m->destination ?? $m->purpose, strtoupper($m->status)];
        }
        foreach ($passes as $g) {
            $rows[] = ['Gate Pass', $g->pass_date?->format('Y-m-d'), $g->employee?->employee_code ?? '-', $g->employee?->full_name ?? '-', $g->out_time . ' - ' . ($g->return_time ?? '-'), $g->reason, strtoupper($g->status)];
        }

        return [
            'title' => 'Movement & Gate Pass Report',
            'subtitle' => "Period: {$from} to {$to}",
            'headers' => ['Type', 'Date', 'Code', 'Employee Name', 'Time', 'Destination / Reason', 'Status'],
            'rows' => $rows,
            'totals' => ['Total Entries' => (string) count($rows)],
        ];
    }

    private function buildSalarySheet(Company $company, string $month, string $sheetType, ?int $deptId): array
    {
        $sheets = SalarySheet::with(['employee.department:id,name', 'employee.designation:id,name'])
            ->where('company_id', $company->id)
            ->where('salary_month', $month)
            ->where('sheet_type', $sheetType)
            ->when($deptId, fn ($q) => $q->whereHas('employee', fn ($eq) => $eq->where('department_id', $deptId)))
            ->orderBy('employee_id')
            ->get();

        $rows = $sheets->map(fn ($s) => [
            $s->employee?->employee_code ?? '-',
            $s->employee?->full_name ?? '-',
            $s->employee?->department?->name ?? '-',
            $s->employee?->designation?->name ?? '-',
            number_format((float) $s->basic_salary, 2),
            number_format((float) $s->gross_salary, 2),
            $s->present_days,
            $s->absent_days,
            $s->ot_hours,
            number_format((float) $s->ot_rate, 2),
            number_format((float) $s->ot_amount, 2),
            number_format((float) $s->attendance_bonus + (float) $s->piece_rate_amount, 2),
            number_format((float) $s->total_deduction, 2),
            number_format((float) $s->net_payable, 2),
        ])->all();

        return [
            'title' => 'Monthly Salary Sheet (' . strtoupper($sheetType) . ')',
            'subtitle' => "Salary Month: {$month}",
            'headers' => ['Code', 'Employee Name', 'Department', 'Designation', 'Basic', 'Gross', 'Present', 'Absent', 'OT (h)', 'OT Rate', 'OT Amt', 'Bonus/Prod', 'Deduction', 'Net Payable'],
            'rows' => $rows,
            'totals' => [
                'Headcount' => (string) $sheets->count(),
                'Total Gross' => number_format((float) $sheets->sum('gross_salary'), 2),
                'Total OT' => number_format((float) $sheets->sum('ot_amount'), 2),
                'Total Net Payable' => number_format((float) $sheets->where('is_stopped', false)->sum('net_payable'), 2),
            ],
        ];
    }

    private function buildOptionalAllowancesSheet(Company $company, string $month, ?int $deptId): array
    {
        $sheets = SalarySheet::with(['employee.department:id,name', 'employee.designation:id,name'])
            ->where('company_id', $company->id)
            ->where('salary_month', $month)
            ->where('sheet_type', 'actual')
            ->where(function ($q) {
                $q->where('night_allowance', '>', 0)
                    ->orWhere('tiffin_allowance', '>', 0)
                    ->orWhere('iftar_allowance', '>', 0)
                    ->orWhere('holiday_allowance', '>', 0);
            })
            ->when($deptId, fn ($q) => $q->whereHas('employee', fn ($eq) => $eq->where('department_id', $deptId)))
            ->orderBy('employee_id')
            ->get();

        $rows = $sheets->map(function ($s) {
            $tot = (float) $s->night_allowance + (float) $s->tiffin_allowance + (float) $s->iftar_allowance + (float) $s->holiday_allowance;

            return [
                $s->employee?->employee_code ?? '-',
                $s->employee?->full_name ?? '-',
                $s->employee?->department?->name ?? '-',
                $s->employee?->designation?->name ?? '-',
                number_format((float) $s->night_allowance, 2),
                number_format((float) $s->tiffin_allowance, 2),
                number_format((float) $s->iftar_allowance, 2),
                number_format((float) $s->holiday_allowance, 2),
                number_format($tot, 2),
            ];
        })->all();

        $mode = ! empty($company->settings['optional_allowances']['include_in_salary_sheet'])
            ? 'Included in Salary Sheet'
            : 'Separate Allowance Sheet';

        return [
            'title' => 'Night / Tiffin / Iftar / Holiday Allowance Sheet',
            'subtitle' => "Month: {$month} | Mode: {$mode}",
            'headers' => ['Code', 'Employee Name', 'Department', 'Designation', 'Night', 'Tiffin', 'Iftar', 'Holiday/Weekend', 'Total Allowance'],
            'rows' => $rows,
            'totals' => [
                'Total Night' => number_format((float) $sheets->sum('night_allowance'), 2),
                'Total Tiffin' => number_format((float) $sheets->sum('tiffin_allowance'), 2),
                'Total Iftar' => number_format((float) $sheets->sum('iftar_allowance'), 2),
                'Total Holiday' => number_format((float) $sheets->sum('holiday_allowance'), 2),
            ],
        ];
    }

    private function buildSalarySummary(Company $company, string $month, string $sheetType): array
    {
        $rowsDb = DB::table('salary_sheets as s')
            ->join('employees as e', 'e.id', '=', 's.employee_id')
            ->leftJoin('departments as d', 'd.id', '=', 'e.department_id')
            ->where('s.company_id', $company->id)
            ->where('s.salary_month', $month)
            ->where('s.sheet_type', $sheetType)
            ->groupBy('d.name')
            ->orderBy('d.name')
            ->selectRaw("
                COALESCE(d.name, 'Unassigned') as dept_name,
                COUNT(*) as headcount,
                SUM(s.gross_salary) as gross_sum,
                SUM(s.ot_amount) as ot_sum,
                SUM(s.attendance_bonus) as bonus_sum,
                SUM(s.total_deduction) as ded_sum,
                SUM(s.net_payable) as net_sum
            ")
            ->get();

        $rows = $rowsDb->map(fn ($r) => [
            $r->dept_name,
            (int) $r->headcount,
            number_format((float) $r->gross_sum, 2),
            number_format((float) $r->ot_sum, 2),
            number_format((float) $r->bonus_sum, 2),
            number_format((float) $r->ded_sum, 2),
            number_format((float) $r->net_sum, 2),
        ])->all();

        return [
            'title' => 'Department-Wise Salary Summary (' . strtoupper($sheetType) . ')',
            'subtitle' => "Salary Month: {$month}",
            'headers' => ['Department', 'Headcount', 'Total Gross', 'Total OT', 'Total Bonus', 'Total Deduction', 'Net Payable'],
            'rows' => $rows,
            'totals' => [
                'Total Headcount' => (string) $rowsDb->sum('headcount'),
                'Total Net Payable' => number_format((float) $rowsDb->sum('net_sum'), 2),
            ],
        ];
    }

    private function buildLoans(Company $company): array
    {
        $loans = Loan::with('employee:id,employee_code,first_name,last_name')
            ->where('company_id', $company->id)
            ->latest()
            ->get();

        $rows = $loans->map(fn ($l) => [
            $l->employee?->employee_code ?? '-',
            $l->employee?->full_name ?? '-',
            strtoupper($l->loan_type),
            number_format((float) $l->amount, 2),
            number_format((float) $l->monthly_installment, 2),
            number_format((float) $l->remaining_balance, 2),
            strtoupper($l->status),
        ])->all();

        return [
            'title' => 'Advance Salary & Loan Ledger',
            'subtitle' => 'Company Loan Portfolio',
            'headers' => ['Code', 'Employee Name', 'Type', 'Principal', 'Installment', 'Remaining', 'Status'],
            'rows' => $rows,
            'totals' => ['Total Remaining' => number_format((float) $loans->sum('remaining_balance'), 2)],
        ];
    }

    private function buildFestivalBonus(Company $company, array $filters = []): array
    {
        $query = FestivalBonus::with(['employee:id,employee_code,first_name,last_name,department_id,designation_id', 'employee.department:id,name', 'employee.designation:id,name'])
            ->where('company_id', $company->id)
            ->when($filters['festival_name'] ?? null, fn ($q, $fn) => $q->where('festival_name', $fn))
            ->latest('effective_date');

        $this->applyEmployeeFilters($query, $filters);
        $bonuses = $query->get();

        $rows = $bonuses->map(fn ($b) => [
            $b->employee?->employee_code ?? '-',
            $b->employee?->full_name ?? '-',
            $b->employee?->department?->name ?? '-',
            $b->employee?->designation?->name ?? '-',
            $b->festival_name,
            $b->effective_date?->format('Y-m-d') ?? '-',
            $b->service_days . 'd',
            $b->bonus_percentage . '% (' . strtoupper((string) $b->basis) . ')',
            number_format((float) $b->bonus_amount, 2),
            '',
        ])->all();

        return [
            'title' => 'Festival Bonus Sheet & Report',
            'subtitle' => 'Festival Bonus Disbursement Register',
            'headers' => ['Code', 'Employee Name', 'Department', 'Designation', 'Festival', 'Date', 'Service Days', 'Bonus % / Basis', 'Amount', 'Signature'],
            'rows' => $rows,
            'totals' => ['Total Employees' => $bonuses->count(), 'Total Bonus' => number_format((float) $bonuses->sum('bonus_amount'), 2)],
        ];
    }

    private function buildIncrementPromotion(Company $company, string $from, string $to): array
    {
        $events = EmployeeLifecycle::with(['employee:id,employee_code,first_name,last_name', 'fromDesignation:id,name', 'toDesignation:id,name'])
            ->where('company_id', $company->id)
            ->whereIn('event_type', ['increment', 'promotion', 'confirmation'])
            ->whereBetween('effective_date', [$from, $to])
            ->orderByDesc('effective_date')
            ->get();

        $rows = [];
        $totalInc = 0.0;
        foreach ($events as $ev) {
            $e = $ev->employee;
            if ($ev->event_type === 'increment') {
                $totalInc += (float) $ev->increment_amount;
                $rows[] = ['Increment', $ev->effective_date?->format('Y-m-d'), $e?->employee_code ?? '-', $e?->full_name ?? '-', 'Gross: ' . number_format((float) $ev->previous_gross, 2), number_format((float) $ev->increment_amount, 2), 'Gross: ' . number_format((float) $ev->new_gross, 2), $ev->reason ?? '-'];
            } elseif ($ev->event_type === 'promotion') {
                $rows[] = ['Promotion', $ev->effective_date?->format('Y-m-d'), $e?->employee_code ?? '-', $e?->full_name ?? '-', $ev->fromDesignation?->name ?? '-', '-', $ev->toDesignation?->name ?? '-', $ev->reason ?? '-'];
            } else {
                $rows[] = ['Permanent / Confirmation', $ev->effective_date?->format('Y-m-d'), $e?->employee_code ?? '-', $e?->full_name ?? '-', 'Probation', '-', 'Permanent', $ev->reason ?? '-'];
            }
        }

        return [
            'title' => 'Increment, Promotion & Confirmation Report',
            'subtitle' => "Period: {$from} to {$to}",
            'headers' => ['Type', 'Effective Date', 'Code', 'Employee Name', 'From', 'Increment Amt', 'To', 'Reason / Remarks'],
            'rows' => $rows,
            'totals' => [
                'Total Records' => (string) count($rows),
                'Total Increment' => number_format($totalInc, 2),
            ],
        ];
    }

    private function buildPieceRate(Company $company, string $from, string $to): array
    {
        $logs = ProductionLog::with(['employee:id,employee_code,first_name,last_name', 'operation:id,name'])
            ->where('company_id', $company->id)
            ->whereBetween('work_date', [$from, $to])
            ->orderBy('work_date')
            ->get();

        $rows = $logs->map(fn ($l) => [
            $l->work_date?->format('Y-m-d'),
            $l->employee?->employee_code ?? '-',
            $l->employee?->full_name ?? '-',
            $l->operation?->name ?? '-',
            $l->qty,
            number_format((float) $l->rate_per_piece, 2),
            number_format((float) $l->total_amount, 2),
        ])->all();

        return [
            'title' => 'Piece-Rate Production Log Report',
            'subtitle' => "Period: {$from} to {$to}",
            'headers' => ['Date', 'Code', 'Employee Name', 'Operation', 'Qty', 'Rate', 'Total Amount'],
            'rows' => $rows,
            'totals' => ['Total Piece-Rate' => number_format((float) $logs->sum('total_amount'), 2)],
        ];
    }

    private function buildPfLedger(Company $company, string $month): array
    {
        $rowsDb = PfContribution::with('employee:id,employee_code,first_name,last_name')
            ->where('company_id', $company->id)
            ->when($month, fn ($q) => $q->where('salary_month', $month))
            ->get();

        $rows = $rowsDb->map(fn ($p) => [
            $p->salary_month,
            $p->employee?->employee_code ?? '-',
            $p->employee?->full_name ?? '-',
            number_format((float) $p->employee_amount, 2),
            number_format((float) $p->employer_amount, 2),
            number_format((float) $p->interest_amount, 2),
            number_format((float) $p->total_added, 2),
        ])->all();

        return [
            'title' => 'Provident Fund (PF) & Interest Ledger',
            'subtitle' => "Month: {$month}",
            'headers' => ['Month', 'Code', 'Employee Name', 'Employee PF', 'Employer PF', 'Interest', 'Total Added'],
            'rows' => $rows,
            'totals' => ['Total PF Added' => number_format((float) $rowsDb->sum('total_added'), 2)],
        ];
    }

    private function buildStoreInventory(Company $company): array
    {
        $items = StoreItem::where('company_id', $company->id)->orderBy('name')->get();

        $rows = $items->map(fn ($it) => [
            $it->sku ?? '-',
            $it->name,
            $it->category ?? '-',
            $it->stock_qty . ' ' . $it->unit,
            $it->reorder_level,
            number_format((float) $it->unit_price, 2),
            number_format((float) $it->stock_qty * (float) $it->unit_price, 2),
            $it->stock_qty <= $it->reorder_level ? 'LOW STOCK' : 'OK',
        ])->all();

        return [
            'title' => 'Store Inventory & Stock Valuation Report',
            'subtitle' => 'Current Stock Levels',
            'headers' => ['SKU', 'Item Name', 'Category', 'Stock Qty', 'Reorder Level', 'Unit Price', 'Valuation', 'Alert'],
            'rows' => $rows,
            'totals' => ['Total Items' => (string) $items->count()],
        ];
    }

    private function buildAssets(Company $company): array
    {
        $assets = Asset::with('employee:id,employee_code,first_name,last_name')
            ->where('company_id', $company->id)
            ->orderBy('name')
            ->get();

        $rows = $assets->map(fn ($a) => [
            $a->asset_code ?? '-',
            $a->name,
            $a->category ?? '-',
            $a->employee ? ($a->employee->employee_code . ' - ' . $a->employee->full_name) : 'Unassigned',
            number_format((float) $a->purchase_cost, 2),
            strtoupper($a->status ?? 'active'),
        ])->all();

        return [
            'title' => 'Assets & Accessories Allocation Report',
            'subtitle' => 'Company Fixed Assets',
            'headers' => ['Asset Code', 'Asset Name', 'Category', 'Assigned To', 'Cost', 'Status'],
            'rows' => $rows,
            'totals' => ['Total Assets' => (string) $assets->count()],
        ];
    }

    private function buildRequisitions(Company $company, string $from, string $to): array
    {
        $reqs = Requisition::with('employee:id,employee_code,first_name,last_name')
            ->where('company_id', $company->id)
            ->whereBetween('req_date', [$from, $to])
            ->latest('req_date')
            ->get();

        $rows = $reqs->map(fn ($r) => [
            $r->req_date?->format('Y-m-d'),
            $r->employee?->employee_code ?? '-',
            $r->employee?->full_name ?? '-',
            strtoupper($r->req_type),
            $r->title,
            number_format((float) $r->amount, 2),
            strtoupper($r->status),
        ])->all();

        return [
            'title' => 'Bill & Travel Requisitions Report',
            'subtitle' => "Period: {$from} to {$to}",
            'headers' => ['Date', 'Code', 'Employee Name', 'Type', 'Title', 'Amount', 'Status'],
            'rows' => $rows,
            'totals' => ['Total Amount' => number_format((float) $reqs->sum('amount'), 2)],
        ];
    }

    private function buildLunch(Company $company, string $month): array
    {
        $entries = LunchDailyEntry::with('employee:id,employee_code,first_name,last_name')
            ->where('company_id', $company->id)
            ->where('lunch_date', 'like', "{$month}%")
            ->get()
            ->groupBy('employee_id');

        $rows = [];
        $totEmp = 0.0;
        $totSub = 0.0;
        foreach ($entries as $group) {
            $e = $group->first()->employee;
            $empAmt = (float) $group->sum('employee_amount');
            $subAmt = (float) $group->sum('company_amount');
            $totEmp += $empAmt;
            $totSub += $subAmt;
            $rows[] = [
                $e?->employee_code ?? '-',
                $e?->full_name ?? '-',
                $group->sum('qty'),
                number_format($empAmt, 2),
                number_format($subAmt, 2),
            ];
        }

        return [
            'title' => 'Monthly Lunch Consumption & Billing Report',
            'subtitle' => "Month: {$month}",
            'headers' => ['Code', 'Employee Name', 'Total Meals', 'Employee Payable', 'Company Subsidy'],
            'rows' => $rows,
            'totals' => [
                'Employee Payable' => number_format($totEmp, 2),
                'Company Subsidy' => number_format($totSub, 2),
            ],
        ];
    }

    private function buildSnacks(Company $company, string $from, string $to): array
    {
        $dists = SnackDistribution::with(['item:id,name', 'employee:id,employee_code,first_name,last_name'])
            ->where('company_id', $company->id)
            ->whereBetween('snack_date', [$from, $to])
            ->latest('snack_date')
            ->get();

        $rows = $dists->map(fn ($d) => [
            $d->snack_date?->format('Y-m-d'),
            $d->item?->name ?? '-',
            $d->employee?->employee_code ?? '-',
            $d->employee?->full_name ?? '-',
            $d->qty,
            number_format((float) $d->total_cost, 2),
        ])->all();

        return [
            'title' => 'Snacks & Curd Distribution Report',
            'subtitle' => "Period: {$from} to {$to}",
            'headers' => ['Date', 'Snack Item', 'Code', 'Employee Name', 'Qty', 'Total Cost'],
            'rows' => $rows,
            'totals' => ['Total Cost' => number_format((float) $dists->sum('total_cost'), 2)],
        ];
    }

    private function buildWelfareDiscipline(Company $company): array
    {
        $welfares = WelfareSupport::with('employee:id,employee_code,first_name,last_name')->where('company_id', $company->id)->get();
        $discs = DisciplineRecognition::with('employee:id,employee_code,first_name,last_name')->where('company_id', $company->id)->get();

        $rows = [];
        foreach ($welfares as $w) {
            $rows[] = ['Welfare Support', $w->request_date?->format('Y-m-d') ?? '-', $w->employee?->employee_code ?? '-', $w->employee?->full_name ?? '-', strtoupper($w->support_type), number_format((float) $w->amount, 2), strtoupper($w->status)];
        }
        foreach ($discs as $d) {
            $rows[] = [strtoupper($d->record_type), $d->incident_date?->format('Y-m-d') ?? '-', $d->employee?->employee_code ?? '-', $d->employee?->full_name ?? '-', $d->title, '-', $d->action_taken ?? '-'];
        }

        return [
            'title' => 'Bank Welfare & Discipline/Recognition Report',
            'subtitle' => 'Employee Welfare & Conduct Records',
            'headers' => ['Category', 'Date', 'Code', 'Employee Name', 'Type / Title', 'Amount', 'Status / Action'],
            'rows' => $rows,
            'totals' => ['Total Records' => (string) count($rows)],
        ];
    }

    private function buildKpiRecruitment(Company $company): array
    {
        $kpis = KpiAppraisal::with('employee:id,employee_code,first_name,last_name')->where('company_id', $company->id)->get();
        $apps = JobApplication::with('jobPost:id,title')->where('company_id', $company->id)->get();

        $rows = [];
        foreach ($kpis as $k) {
            $rows[] = ['KPI', $k->review_period, $k->employee?->employee_code ?? '-', $k->employee?->full_name ?? '-', $k->kpi_title, "{$k->achieved_score} / {$k->target_score}"];
        }
        foreach ($apps as $a) {
            $rows[] = ['Candidate', $a->jobPost?->title ?? '-', '-', $a->candidate_name, $a->email ?? $a->phone ?? '-', strtoupper($a->stage)];
        }

        return [
            'title' => 'KPI Appraisal & Recruitment Pipeline Report',
            'subtitle' => 'Talent & Performance Summary',
            'headers' => ['Module', 'Period / Job Post', 'Code', 'Person Name', 'KPI / Contact', 'Score / Stage'],
            'rows' => $rows,
            'totals' => ['Total Records' => (string) count($rows)],
        ];
    }

    private function buildDailyAttendanceSummary(Company $company, string $date, array $filters): array
    {
        $rowsQuery = DailyAttendance::with(['employee.department:id,name', 'employee.line:id,name'])
            ->where('company_id', $company->id)
            ->whereDate('attendance_date', $date);
        $this->applyEmployeeFilters($rowsQuery, $filters);

        $grouped = $rowsQuery->get()->groupBy(fn (DailyAttendance $r) => ($r->employee?->department?->name ?? 'Unassigned') . '||' . ($r->employee?->line?->name ?? '-'));
        $rows = [];
        $totAll = $totP = $totL = $totA = 0;

        foreach ($grouped as $key => $items) {
            [$dept, $line] = explode('||', $key);
            $cnt = $items->count();
            $p = $items->where('status', 'present')->count();
            $l = $items->where('status', 'late')->count();
            $a = $items->where('status', 'absent')->count();
            $lv = $items->where('status', 'leave')->count();
            $wk = $items->whereIn('status', ['weekend', 'holiday'])->count();
            $pct = $cnt > 0 ? round((($p + $l) / $cnt) * 100, 1) . '%' : '0%';
            $rows[] = [$dept, $line, $cnt, $p, $l, $a, $lv, $wk, $pct];
            $totAll += $cnt;
            $totP += $p;
            $totL += $l;
            $totA += $a;
        }

        return [
            'title' => 'Daily Attendance Summary (Dept / Line Wise)',
            'subtitle' => "Date: {$date}",
            'headers' => ['Department', 'Line', 'Total', 'Present', 'Late', 'Absent', 'Leave', 'Off/Holiday', 'Present %'],
            'rows' => $rows,
            'totals' => ['Total' => (string) $totAll, 'Present' => (string) $totP, 'Late' => (string) $totL, 'Absent' => (string) $totA],
        ];
    }

    private function buildDailyOtCosting(Company $company, string $date, array $filters, string $mode): array
    {
        $query = DailyAttendance::with(['employee.department:id,name', 'employee.designation:id,name'])
            ->where('company_id', $company->id)
            ->whereDate('attendance_date', $date)
            ->where(fn ($q) => $q->where('ot_minutes', '>', 0)->orWhere('eot_minutes', '>', 0));
        $this->applyEmployeeFilters($query, $filters);

        $processor = app(\App\Services\Attendance\AttendanceProcessorService::class);
        $rows = [];
        $totHrs = 0.0;
        $totAmt = 0.0;

        foreach ($query->get() as $r) {
            $capped = $processor->applyReportModeCap($r, $mode);
            $hrs = round($capped['total_ot_minutes'] / 60, 2);
            if ($hrs <= 0) {
                continue;
            }
            $rate = (float) ($r->employee?->ot_rate ?? 0);
            $amt = round($hrs * $rate, 2);
            $totHrs += $hrs;
            $totAmt += $amt;
            $rows[] = [
                $r->employee?->employee_code ?? '-',
                $r->employee?->full_name ?? '-',
                $r->employee?->department?->name ?? '-',
                $r->employee?->designation?->name ?? '-',
                number_format($hrs, 2),
                number_format($rate, 2),
                number_format($amt, 2),
            ];
        }

        return [
            'title' => 'Daily OT & Costing Report (' . strtoupper($mode) . ' Mode)',
            'subtitle' => "Date: {$date}",
            'headers' => ['Code', 'Employee Name', 'Department', 'Designation', 'OT Hours', 'OT Rate', 'OT Cost (BDT)'],
            'rows' => $rows,
            'totals' => ['Total OT Hours' => number_format($totHrs, 2), 'Total OT Cost' => number_format($totAmt, 2)],
        ];
    }

    private function buildOtAcknowledgement(Company $company, string $month, array $filters, string $mode): array
    {
        $query = DailyAttendance::with(['employee.department:id,name', 'employee.designation:id,name'])
            ->where('company_id', $company->id)
            ->where('attendance_date', 'like', "{$month}%");
        $this->applyEmployeeFilters($query, $filters);

        $processor = app(\App\Services\Attendance\AttendanceProcessorService::class);
        $grouped = $query->get()->groupBy('employee_id');
        $rows = [];
        $totHrs = 0.0;
        $totAmt = 0.0;

        foreach ($grouped as $items) {
            $emp = $items->first()->employee;
            $otMin = $items->sum(fn (DailyAttendance $r) => $processor->applyReportModeCap($r, $mode)['total_ot_minutes']);
            $hrs = round($otMin / 60, 2);
            if ($hrs <= 0) {
                continue;
            }
            $rate = (float) ($emp?->ot_rate ?? 0);
            $amt = round($hrs * $rate, 2);
            $totHrs += $hrs;
            $totAmt += $amt;
            $rows[] = [
                $emp?->employee_code ?? '-',
                $emp?->full_name ?? '-',
                $emp?->department?->name ?? '-',
                $emp?->designation?->name ?? '-',
                number_format($hrs, 2),
                number_format($rate, 2),
                number_format($amt, 2),
                '',
            ];
        }

        return [
            'title' => 'OT Acknowledgement Sheet (' . strtoupper($mode) . ' Mode)',
            'subtitle' => "Month: {$month}",
            'headers' => ['Code', 'Employee Name', 'Department', 'Designation', 'Total OT (Hr)', 'OT Rate', 'OT Amount', 'Signature'],
            'rows' => $rows,
            'totals' => ['Total OT (Hr)' => number_format($totHrs, 2), 'Total Amount' => number_format($totAmt, 2)],
        ];
    }

    private function buildTaxTdsCertificate(Company $company, string $fromDate, string $toDate, string $month, string $sheetType, array $filters): array
    {
        $fromMonth = substr($fromDate, 0, 7);
        $toMonth = substr($toDate, 0, 7);
        $useRange = $fromMonth !== $toMonth;

        $query = SalarySheet::with(['employee.department:id,name'])
            ->where('company_id', $company->id)
            ->where('sheet_type', $sheetType);

        if ($useRange) {
            $query->where('salary_month', '>=', $fromMonth)->where('salary_month', '<=', $toMonth);
        } else {
            $query->where('salary_month', $month);
        }
        $this->applyEmployeeFilters($query, $filters);

        $grouped = $query->get()->groupBy('employee_id');
        $rows = [];
        $grandEarning = 0.0;
        $grandTds = 0.0;

        foreach ($grouped as $items) {
            $emp = $items->first()->employee;
            $basic = (float) $items->sum('basic_salary');
            $hra = (float) $items->sum('house_rent');
            $med = (float) $items->sum('medical_allowance');
            $tfOther = (float) $items->sum(fn ($s) => $s->transport_allowance + $s->food_allowance + $s->other_allowances);
            $otBonus = (float) $items->sum(fn ($s) => $s->ot_amount + $s->attendance_bonus + $s->piece_rate_amount + $s->night_allowance + $s->tiffin_allowance + $s->iftar_allowance + $s->holiday_allowance);
            $totalEarn = $basic + $hra + $med + $tfOther + $otBonus;
            $tds = (float) $items->sum('tax_deduction');
            $grandEarning += $totalEarn;
            $grandTds += $tds;

            $rows[] = [
                $emp?->employee_code ?? '-',
                $emp?->full_name ?? '-',
                $emp?->department?->name ?? '-',
                number_format($basic, 2),
                number_format($hra, 2),
                number_format($med, 2),
                number_format($tfOther, 2),
                number_format($otBonus, 2),
                number_format($totalEarn, 2),
                number_format($tds, 2),
            ];
        }

        return [
            'title' => 'Source-Wise Earning & Tax (TDS) Report (TIN)',
            'subtitle' => $useRange ? "Period: {$fromMonth} to {$toMonth} (" . strtoupper($sheetType) . ')' : "Month: {$month} (" . strtoupper($sheetType) . ')',
            'headers' => ['Code', 'Employee Name', 'Department', 'Basic', 'House Rent', 'Medical', 'Trans/Food/Other', 'OT/Bonus/Allow.', 'Total Earning', 'TDS Deducted'],
            'rows' => $rows,
            'totals' => ['Total Earning' => number_format($grandEarning, 2), 'Total TDS' => number_format($grandTds, 2)],
        ];
    }
}
