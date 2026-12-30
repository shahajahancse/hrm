<?php

namespace App\Services\Payroll;

use App\Models\AllowanceSetting;
use App\Models\AttendanceBonusRule;
use App\Models\Company;
use App\Models\DailyAttendance;
use App\Models\Employee;
use App\Models\EmployeeAllowance;
use App\Models\EmployeeExit;
use App\Models\GratuityLedger;
use App\Models\LeaveSetting;
use App\Models\Loan;
use App\Models\LoanRepayment;
use App\Models\LunchDailyEntry;
use App\Models\PayrollRun;
use App\Models\PfContribution;
use App\Models\PfSetting;
use App\Models\ProductionLog;
use App\Models\RamadanSchedule;
use App\Models\SalaryGrade;
use App\Models\SalarySheet;
use Carbon\Carbon;

class PayrollCalculatorService
{
    /**
     * Garments Bangladesh Gazette / Dynamic Salary Grade breakup from Gross Salary.
     *
     * @return array{basic: float, house_rent: float, medical: float, transport: float, food: float, ot_rate: float}
     */
    public function garmentsBreakup(float $gross, ?SalaryGrade $grade = null): array
    {
        if ($gross <= 0) {
            return ['basic' => 0, 'house_rent' => 0, 'medical' => 0, 'transport' => 0, 'food' => 0, 'ot_rate' => 0];
        }

        $medical = (float) ($grade?->medical_allowance ?? 750.0);
        $transport = (float) ($grade?->transport_allowance ?? 450.0);
        $food = (float) ($grade?->food_allowance ?? 1250.0);
        $houseRentPct = (float) ($grade?->house_rent_percent ?? 50.0);
        $basicPct = (float) ($grade?->basic_percent ?? 0.0);

        if ($basicPct > 0) {
            $basic = (float) round($gross * ($basicPct / 100));
        } else {
            $divisor = 1.0 + ($houseRentPct / 100);
            $basic = (float) round(max(0, ($gross - ($medical + $transport + $food)) / max(0.01, $divisor)));
        }

        // Regardless of calculation mode, guarantee Basic + House Rent + Medical + Food + Transport = 100% Gross
        $houseRent = max(0.0, round($gross - $basic - $medical - $transport - $food, 2));
        $otMultiplier = (float) ($grade?->ot_multiplier ?? 2.0);
        $otDivisor = max(1.0, (float) ($grade?->ot_divisor ?? 208.0));
        $otRate = round(($basic * $otMultiplier) / $otDivisor, 2);

        return [
            'basic' => $basic,
            'house_rent' => $houseRent,
            'medical' => $medical,
            'transport' => $transport,
            'food' => $food,
            'ot_rate' => $otRate,
        ];
    }

    /**
     * Bank / Corporate allowance breakup from Basic Salary (hrm-laravel formula).
     *
     * @return array{basic: float, other_allowances: float, gross: float}
     */
    public function corporateBankBreakup(Company $company, Employee $employee, ?string $city = null): array
    {
        $basic = (float) $employee->basic_salary;
        if ($basic <= 0 && (float) $employee->gross_salary > 0) {
            return ['basic' => (float) $employee->gross_salary, 'other_allowances' => 0.0, 'gross' => (float) $employee->gross_salary];
        }

        $settings = AllowanceSetting::where('company_id', $company->id)->where('is_active', true)->get();
        if ($settings->isEmpty()) {
            $gross = (float) $employee->gross_salary ?: $basic;

            return ['basic' => $basic, 'other_allowances' => max(0, $gross - $basic), 'gross' => $gross];
        }

        $overrides = EmployeeAllowance::where('employee_id', $employee->id)->get()->keyBy('allowance_setting_id');
        $allowancesTotal = 0.0;

        foreach ($settings as $setting) {
            $override = $overrides->get($setting->id);
            if ($override && ! $override->is_enabled) {
                continue;
            }

            $valueToUse = ($override && $override->custom_value !== null)
                ? (float) $override->custom_value
                : (float) $setting->value;

            if ($setting->type === 'percentage') {
                if ($setting->city_specific && $city && strcasecmp($city, (string) $setting->city_name) === 0 && $setting->city_value !== null) {
                    $amount = $basic * ((float) $setting->city_value / 100);
                } else {
                    $amount = $basic * ($valueToUse / 100);
                }
            } else {
                $amount = $valueToUse;
            }

            $allowancesTotal += $amount;
        }

        $allowancesTotal = round($allowancesTotal, 2);

        return [
            'basic' => $basic,
            'other_allowances' => $allowancesTotal,
            'gross' => round($basic + $allowancesTotal, 2),
        ];
    }

    public function processMonth(Company $company, string $salaryMonth, ?int $userId = null): PayrollRun
    {
        $run = PayrollRun::firstOrCreate(
            ['company_id' => $company->id, 'salary_month' => $salaryMonth],
            ['is_locked' => false]
        );

        if ($run->is_locked) {
            abort(422, "Payroll for {$salaryMonth} is locked (Final Block).");
        }

        $firstDate = Carbon::parse("{$salaryMonth}-01")->startOfMonth();
        $daysInMonth = $firstDate->daysInMonth;
        $endDate = $firstDate->copy()->endOfMonth();

        $isGarments = $company->industry_type === Company::INDUSTRY_GARMENTS || $company->hasFeature('compliance_dual_payroll');
        $bonusRules = AttendanceBonusRule::where('company_id', $company->id)->where('is_active', true)->get();
        $leaveSetting = LeaveSetting::where('company_id', $company->id)->where('is_active', true)->first();
        $pfSetting = PfSetting::where('company_id', $company->id)->where('is_active', true)->first();
        $optCfg = $company->settings['optional_allowances'] ?? [];
        $nightRate = (float) ($optCfg['night_allowance_rate'] ?? 0);
        $tiffinRate = (float) ($optCfg['tiffin_allowance_rate'] ?? 0);
        $tiffinMinOt = (int) ($optCfg['tiffin_min_ot_minutes'] ?? 0);
        $iftarRate = (float) ($optCfg['iftar_allowance_rate'] ?? 0);
        $holidayRate = (float) ($optCfg['holiday_allowance_rate'] ?? 0);
        $includeOptInSalary = ! empty($optCfg['include_in_salary_sheet']);
        $ramadanRanges = $iftarRate > 0
            ? RamadanSchedule::where('company_id', $company->id)
                ->where('is_active', true)
                ->whereDate('to_date', '>=', $firstDate->toDateString())
                ->whereDate('from_date', '<=', $endDate->toDateString())
                ->get(['from_date', 'to_date'])
            : collect();

        $unpaidLeaveApps = \App\Models\LeaveApplication::where('company_id', $company->id)
            ->where('status', 'approved')
            ->whereDate('from_date', '<=', $endDate->toDateString())
            ->whereDate('to_date', '>=', $firstDate->toDateString())
            ->whereHas('leaveType', fn ($q) => $q->where('is_paid', false))
            ->get(['employee_id', 'from_date', 'to_date'])
            ->groupBy('employee_id');

        $employees = Employee::with(['salaryGrade', 'shift'])
            ->where('company_id', $company->id)
            ->whereDate('join_date', '<=', $endDate->toDateString())
            ->whereIn('status', ['active', 'resigned', 'terminated', 'left'])
            ->get();

        foreach ($employees as $emp) {
            $baAbsent = $this->calculateBeforeAfterAbsent($emp, $firstDate, $endDate);
            if ($baAbsent >= $daysInMonth) {
                continue;
            }

            $attns = DailyAttendance::where('employee_id', $emp->id)
                ->whereBetween('attendance_date', [$firstDate->toDateString(), $endDate->toDateString()])
                ->get();

            $presentDays = $attns->whereIn('status', ['present', 'late'])->count()
                + ($attns->where('status', 'half_day')->count() * 0.5);
            $leaveDays = $attns->where('status', 'leave')->count();
            $empUnpaidApps = $unpaidLeaveApps->get($emp->id, collect());
            $unpaidLeaveDays = $empUnpaidApps->isEmpty() ? 0 : $attns->where('status', 'leave')->filter(function ($a) use ($empUnpaidApps) {
                $d = $a->attendance_date?->toDateString();

                return $d && $empUnpaidApps->contains(fn ($l) => $d >= $l->from_date->toDateString() && $d <= $l->to_date->toDateString());
            })->count();
            $paidLeaveDays = max(0, $leaveDays - $unpaidLeaveDays);
            $holidayWeekend = $attns->whereIn('status', ['holiday', 'weekend'])->count();
            $absentDays = $attns->where('status', 'absent')->count();
            $lateDays = $attns->where('late_minutes', '>', 0)->count();

            $otHours = round($attns->sum('ot_minutes') / 60, 2);
            $eotHours = round($attns->sum('eot_minutes') / 60, 2);

            // Optional Garments / Shift Allowances (Night, Tiffin, Iftar, Holiday/Weekend)
            $isNightShift = (bool) ($emp->shift?->is_night_shift ?? false);
            $nightDays = ($nightRate > 0 && $isNightShift) ? $attns->whereIn('status', ['present', 'late'])->count() : 0;
            $tiffinDays = $tiffinRate > 0
                ? ($tiffinMinOt > 0 ? $attns->where('ot_minutes', '>=', $tiffinMinOt)->count() : $attns->whereIn('status', ['present', 'late'])->count())
                : 0;
            $holidayWorkDays = $holidayRate > 0 ? $attns->whereIn('status', ['holiday', 'weekend'])->whereNotNull('in_time')->count() : 0;
            $iftarDays = 0;
            if ($iftarRate > 0 && $ramadanRanges->isNotEmpty()) {
                $iftarDays = $attns->whereIn('status', ['present', 'late'])->filter(function ($a) use ($ramadanRanges) {
                    $d = $a->attendance_date?->toDateString();

                    return $d && $ramadanRanges->contains(fn ($r) => $d >= $r->from_date->toDateString() && $d <= $r->to_date->toDateString());
                })->count();
            }
            $nightAllowance = round($nightDays * $nightRate, 2);
            $tiffinAllowance = round($tiffinDays * $tiffinRate, 2);
            $iftarAllowance = round($iftarDays * $iftarRate, 2);
            $holidayAllowance = round($holidayWorkDays * $holidayRate, 2);
            $optionalAllowTotal = $nightAllowance + $tiffinAllowance + $iftarAllowance + $holidayAllowance;

            $payDays = $presentDays + $holidayWeekend + $paidLeaveDays;

            // Attendance Bonus (Garments rule)
            $bonusRule = $bonusRules->firstWhere('designation_id', $emp->designation_id)
                ?? $bonusRules->firstWhere('designation_id', null);
            $attnBonus = 0.0;
            if ($bonusRule && $payDays >= ($daysInMonth - $baAbsent)
                && $absentDays <= $bonusRule->max_absent
                && $lateDays <= $bonusRule->max_late_days
                && $leaveDays <= $bonusRule->max_leave_days) {
                $desigBonus = (float) ($emp->designation?->attendance_bonus ?? 0);
                $attnBonus = $desigBonus > 0 ? $desigBonus : (float) $bonusRule->amount;
            }

            // Piece-rate production
            $pieceRateAmount = $emp->piece_rate_eligible
                ? (float) ProductionLog::where('employee_id', $emp->id)
                    ->whereBetween('production_date', [$firstDate->toDateString(), $endDate->toDateString()])
                    ->sum('total_amount')
                : 0.0;

            // Breakup for Actual Sheet
            if ($isGarments) {
                $actualGross = (float) $emp->gross_salary;
                $breakup = $this->garmentsBreakup($actualGross, $emp->salaryGrade);
                $basic = $breakup['basic'];
                $houseRent = $breakup['house_rent'];
                $medical = $breakup['medical'];
                $transport = $breakup['transport'];
                $food = $breakup['food'];
                $otherAllowances = 0.0;
                $otRate = $breakup['ot_rate'];
            } else {
                $breakup = $this->corporateBankBreakup($company, $emp);
                $basic = $breakup['basic'];
                $actualGross = $breakup['gross'];
                $otherAllowances = $breakup['other_allowances'];
                $houseRent = 0.0;
                $medical = 0.0;
                $transport = 0.0;
                $food = 0.0;
                $otRate = $basic > 0 ? round(($basic * 2) / 208, 2) : 0.0;
            }

            // Deductions: Absent, Unpaid Leave (LWP), ABA, Late
            if ($payDays <= 0) {
                $absentDeduction = $actualGross;
                $abaDeduction = 0.0;
            } elseif ($isGarments) {
                $absentDeduction = round((($basic / 30) * $absentDays) + (($actualGross / $daysInMonth) * $unpaidLeaveDays), 2);
                $abaDeduction = round(($actualGross / $daysInMonth) * $baAbsent, 2);
            } else {
                $perDay = $actualGross / $daysInMonth;
                $absentDeduction = round($perDay * ($absentDays + $unpaidLeaveDays), 2);
                $abaDeduction = round($perDay * $baAbsent, 2);
            }

            $lateDeduction = 0.0;
            if (! $isGarments && $leaveSetting && $leaveSetting->deduct_from === 'salary' && $lateDays >= $leaveSetting->late_days_threshold) {
                $deductUnits = intdiv($lateDays, $leaveSetting->late_days_threshold) * (float) $leaveSetting->deduct_days;
                $lateDeduction = round(($actualGross / $daysInMonth) * $deductUnits, 2);
            }

            // Provident Fund (+ Bank Interest)
            $pfDeduction = 0.0;
            if ($emp->is_pf_member && $pfSetting) {
                $serviceMonths = $emp->join_date->diffInMonths($endDate);
                if ($serviceMonths >= $pfSetting->min_service_months) {
                    $pfBase = $pfSetting->salary_basis === 'gross' ? $actualGross : $basic;
                    $pfDeduction = round(($pfBase * (float) $pfSetting->employee_contribution) / 100, 2);
                    $employerPf = round(($pfBase * (float) $pfSetting->employer_contribution) / 100, 2);
                    $interest = round(($pfDeduction * (float) $pfSetting->bank_interest_rate) / 100, 2);

                    PfContribution::updateOrCreate(
                        ['employee_id' => $emp->id, 'salary_month' => $salaryMonth],
                        [
                            'company_id' => $company->id,
                            'employee_amount' => $pfDeduction,
                            'employer_amount' => $employerPf,
                            'interest_amount' => $interest,
                            'total_added' => $pfDeduction + $employerPf + $interest,
                        ]
                    );
                }
            }

            // Gratuity accrual (Bank / Corporate)
            if ($company->hasFeature('gratuity') && $basic > 0) {
                GratuityLedger::updateOrCreate(
                    ['employee_id' => $emp->id, 'salary_month' => $salaryMonth],
                    ['company_id' => $company->id, 'accrued_amount' => round($basic / 12, 2)]
                );
            }

            // Loan / Advance Repayment
            $loanDeduction = $this->processLoanDeduction($emp, $salaryMonth, $endDate);

            // Welfare, Lunch & Stamp
            $welfareDeduction = $company->hasFeature('welfare_support') ? (float) $emp->welfare_fund_deduction : 0.0;
            $lunchDeduction = (float) LunchDailyEntry::where('employee_id', $emp->id)
                ->whereBetween('lunch_date', [$firstDate->toDateString(), $endDate->toDateString()])
                ->sum('employee_amount');
            $stampDeduction = ($isGarments && $payDays > 0) ? 10.0 : 0.0;

            // Previous month negative carry-forward (smart_hrm)
            $prevMonth = $firstDate->copy()->subMonth()->format('Y-m');
            $prevSheet = SalarySheet::where('employee_id', $emp->id)
                ->where('salary_month', $prevMonth)
                ->where('sheet_type', 'actual')
                ->first();
            $prevDeduct = ($prevSheet && (float) $prevSheet->net_payable < 0) ? abs((float) $prevSheet->net_payable) : 0.0;

            $otAmount = $emp->ot_eligible ? round($otHours * $otRate, 2) : 0.0;
            $eotEligible = (bool) $emp->ot_eligible;
            $eotAmount = $eotEligible ? round($eotHours * $otRate, 2) : 0.0;

            $taxCfg = $company->settings['tax_tds'] ?? [];
            $taxThreshold = (float) ($taxCfg['threshold'] ?? 0);
            $taxLumpSum = (float) ($taxCfg['lump_sum_amount'] ?? 0);
            $totalMonthlyEarning = $actualGross + $otAmount + $attnBonus + $pieceRateAmount + ($includeOptInSalary ? $optionalAllowTotal : 0.0);
            $taxDeduction = ($taxThreshold > 0 && $taxLumpSum > 0 && $totalMonthlyEarning >= $taxThreshold) ? round($taxLumpSum, 2) : 0.0;

            $totalDeduction = round($absentDeduction + $lateDeduction + $abaDeduction + $pfDeduction + $welfareDeduction + $loanDeduction + $lunchDeduction + $stampDeduction + $taxDeduction + $prevDeduct, 2);
            $netPayable = round($totalMonthlyEarning - $totalDeduction, 2);

            SalarySheet::updateOrCreate(
                ['employee_id' => $emp->id, 'salary_month' => $salaryMonth, 'sheet_type' => 'actual'],
                [
                    'payroll_run_id' => $run->id,
                    'company_id' => $company->id,
                    'basic_salary' => $basic,
                    'house_rent' => $houseRent,
                    'medical_allowance' => $medical,
                    'transport_allowance' => $transport,
                    'food_allowance' => $food,
                    'other_allowances' => $otherAllowances,
                    'gross_salary' => $actualGross,
                    'days_in_month' => $daysInMonth,
                    'present_days' => $presentDays,
                    'absent_days' => $absentDays,
                    'late_days' => $lateDays,
                    'leave_days' => $leaveDays,
                    'before_after_absent' => $baAbsent,
                    'ot_hours' => $emp->ot_eligible ? $otHours : 0,
                    'ot_rate' => $otRate,
                    'ot_amount' => $otAmount,
                    'eot_hours' => $eotEligible ? $eotHours : 0,
                    'eot_amount' => $eotAmount,
                    'attendance_bonus' => $attnBonus,
                    'piece_rate_amount' => $pieceRateAmount,
                    'night_allowance' => $nightAllowance,
                    'tiffin_allowance' => $tiffinAllowance,
                    'iftar_allowance' => $iftarAllowance,
                    'holiday_allowance' => $holidayAllowance,
                    'absent_deduction' => $absentDeduction,
                    'late_deduction' => $lateDeduction,
                    'aba_deduction' => $abaDeduction,
                    'pf_deduction' => $pfDeduction,
                    'welfare_deduction' => $welfareDeduction,
                    'loan_deduction' => $loanDeduction,
                    'lunch_deduction' => $lunchDeduction,
                    'stamp_deduction' => $stampDeduction,
                    'tax_deduction' => $taxDeduction,
                    'prev_deduct' => $prevDeduct,
                    'total_deduction' => $totalDeduction,
                    'net_payable' => $netPayable,
                ]
            );

            // Compliance Dual Sheet (Garments)
            if ($company->hasFeature('compliance_dual_payroll')) {
                $comGross = (float) ($emp->com_gross_salary > 0 ? $emp->com_gross_salary : $actualGross);
                $comBreakup = $this->garmentsBreakup($comGross, $emp->salaryGrade);
                $comAbsentDeduct = $payDays <= 0 ? $comGross : round((($comBreakup['basic'] / 30) * $absentDays) + (($comGross / $daysInMonth) * $unpaidLeaveDays), 2);
                $comAbaDeduct = $payDays <= 0 ? 0.0 : round(($comGross / $daysInMonth) * $baAbsent, 2);
                $comOtAmount = $emp->com_ot_eligible ? round($otHours * $comBreakup['ot_rate'], 2) : 0.0;
                $comTotalDeduct = round($comAbsentDeduct + $comAbaDeduct + $pfDeduction + $stampDeduction, 2);
                $comNet = round(($comGross + $comOtAmount + $attnBonus) - $comTotalDeduct, 2);

                SalarySheet::updateOrCreate(
                    ['employee_id' => $emp->id, 'salary_month' => $salaryMonth, 'sheet_type' => 'compliance'],
                    [
                        'payroll_run_id' => $run->id,
                        'company_id' => $company->id,
                        'basic_salary' => $comBreakup['basic'],
                        'house_rent' => $comBreakup['house_rent'],
                        'medical_allowance' => $comBreakup['medical'],
                        'transport_allowance' => $comBreakup['transport'],
                        'food_allowance' => $comBreakup['food'],
                        'gross_salary' => $comGross,
                        'days_in_month' => $daysInMonth,
                        'present_days' => $presentDays,
                        'absent_days' => $absentDays,
                        'late_days' => $lateDays,
                        'leave_days' => $leaveDays,
                        'before_after_absent' => $baAbsent,
                        'ot_hours' => $emp->com_ot_eligible ? $otHours : 0,
                        'ot_rate' => $comBreakup['ot_rate'],
                        'ot_amount' => $comOtAmount,
                        'attendance_bonus' => $attnBonus,
                        'absent_deduction' => $comAbsentDeduct,
                        'aba_deduction' => $comAbaDeduct,
                        'pf_deduction' => $pfDeduction,
                        'stamp_deduction' => $stampDeduction,
                        'total_deduction' => $comTotalDeduct,
                        'net_payable' => $comNet,
                    ]
                );
            }
        }

        $run->update(['processed_by' => $userId, 'processed_at' => now()]);

        return $run;
    }

    private function calculateBeforeAfterAbsent(Employee $emp, Carbon $firstDate, Carbon $endDate): int
    {
        $ba = 0;
        if ($emp->join_date && $emp->join_date->between($firstDate, $endDate)) {
            $ba += (int) $firstDate->diffInDays($emp->join_date);
        }

        $exit = EmployeeExit::where('employee_id', $emp->id)
            ->whereBetween('exit_date', [$firstDate->toDateString(), $endDate->toDateString()])
            ->latest('exit_date')
            ->first();

        if ($exit) {
            $ba += (int) $exit->exit_date->diffInDays($endDate);
        }

        return min($ba, $firstDate->daysInMonth);
    }

    private function processLoanDeduction(Employee $emp, string $salaryMonth, Carbon $endDate): float
    {
        $existingRepayment = LoanRepayment::where('employee_id', $emp->id)
            ->where('salary_month', $salaryMonth)
            ->sum('amount');

        if ($existingRepayment > 0) {
            return (float) $existingRepayment;
        }

        $activeLoans = Loan::where('employee_id', $emp->id)
            ->where('status', 'active')
            ->whereDate('disbursement_date', '<=', $endDate->toDateString())
            ->where(fn ($q) => $q->whereNull('deduct_from_month')->orWhere('deduct_from_month', '<=', $salaryMonth))
            ->get();

        $total = 0.0;
        foreach ($activeLoans as $loan) {
            $remaining = $loan->remaining_balance;
            if ($remaining <= 0) {
                $loan->update(['status' => 'settled']);

                continue;
            }

            $installment = min($remaining, (float) $loan->monthly_installment);
            LoanRepayment::create([
                'loan_id' => $loan->id,
                'employee_id' => $emp->id,
                'salary_month' => $salaryMonth,
                'amount' => $installment,
                'repayment_date' => $endDate->toDateString(),
            ]);

            $newPaid = (float) $loan->paid_amount + $installment;
            $loan->update([
                'paid_amount' => $newPaid,
                'status' => $newPaid >= (float) $loan->amount ? 'settled' : 'active',
            ]);

            $total += $installment;
        }

        return round($total, 2);
    }
}
