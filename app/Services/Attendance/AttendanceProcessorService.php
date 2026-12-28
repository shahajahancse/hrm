<?php

namespace App\Services\Attendance;

use App\Models\Company;
use App\Models\DailyAttendance;
use App\Models\DayReplacement;
use App\Models\DutyReplacement;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\LeaveApplication;
use App\Models\RamadanSchedule;
use App\Models\RawAttendanceLog;
use App\Models\Shift;
use App\Models\ShiftRoster;
use Carbon\Carbon;

class AttendanceProcessorService
{
    /**
     * Process daily attendance for active employees of a company on a given date (supports employee/org filters).
     */
    public function processDate(Company $company, string $date, array $filters = []): int
    {
        $targetDate = Carbon::parse($date)->toDateString();
        $activeShifts = Shift::where('company_id', $company->id)->where('is_active', true)->get();
        $defaultShift = $activeShifts->firstWhere('is_default', true) ?? $activeShifts->first();

        $isHoliday = Holiday::where('company_id', $company->id)
            ->whereDate('holiday_date', $targetDate)
            ->exists();

        $employees = Employee::with('shift')
            ->where('company_id', $company->id)
            ->where('status', 'active')
            ->when(! empty($filters['employee_ids']), fn ($q) => $q->whereIn('id', $filters['employee_ids']))
            ->when(empty($filters['employee_ids']) && ! empty($filters['unit_id']), fn ($q) => $q->where('unit_id', $filters['unit_id']))
            ->when(empty($filters['employee_ids']) && ! empty($filters['branch_id']), fn ($q) => $q->where('branch_id', $filters['branch_id']))
            ->when(empty($filters['employee_ids']) && ! empty($filters['department_id']), fn ($q) => $q->where('department_id', $filters['department_id']))
            ->when(empty($filters['employee_ids']) && ! empty($filters['section_id']), fn ($q) => $q->where('section_id', $filters['section_id']))
            ->when(empty($filters['employee_ids']) && ! empty($filters['line_id']), fn ($q) => $q->where('line_id', $filters['line_id']))
            ->get();

        if ($employees->isEmpty()) {
            return 0;
        }

        $empIds = $employees->pluck('id');

        $manualEmpIds = DailyAttendance::where('company_id', $company->id)
            ->whereIn('employee_id', $empIds)
            ->whereDate('attendance_date', $targetDate)
            ->where('is_manual', true)
            ->pluck('employee_id')
            ->flip();

        $rostersByEmp = ShiftRoster::with('shift')
            ->where('company_id', $company->id)
            ->whereIn('employee_id', $empIds)
            ->whereDate('roster_date', $targetDate)
            ->get()
            ->keyBy('employee_id');

        $allLogs = RawAttendanceLog::where('company_id', $company->id)
            ->whereDate('punched_at', $targetDate)
            ->orderBy('punched_at')
            ->get();

        $logsByEmpId = $allLogs->whereNotNull('employee_id')->groupBy('employee_id');
        $logsByBioId = $allLogs->whereNotNull('biometric_id')->groupBy('biometric_id');

        $leaveEmpIds = LeaveApplication::where('company_id', $company->id)
            ->where('status', 'approved')
            ->whereDate('from_date', '<=', $targetDate)
            ->whereDate('to_date', '>=', $targetDate)
            ->pluck('employee_id')
            ->flip();

        $ramadanSchedules = RamadanSchedule::with('shift')
            ->where('company_id', $company->id)
            ->where('is_active', true)
            ->whereDate('from_date', '<=', $targetDate)
            ->whereDate('to_date', '>=', $targetDate)
            ->orderByDesc('id')
            ->get();

        $replacementsByEmp = DutyReplacement::with('shift')
            ->where('company_id', $company->id)
            ->whereIn('replacement_employee_id', $empIds)
            ->whereDate('duty_date', $targetDate)
            ->get()
            ->keyBy('replacement_employee_id');

        $dayReplacements = DayReplacement::where('company_id', $company->id)
            ->where(fn ($q) => $q->whereDate('working_date', $targetDate)->orWhereDate('off_date', $targetDate))
            ->get();

        $now = now()->format('Y-m-d H:i:s');
        $upsertRows = [];
        $processedLogIds = [];
        $processed = 0;

        foreach ($employees as $employee) {
            if ($manualEmpIds->has($employee->id)) {
                continue;
            }

            $roster = $rostersByEmp->get($employee->id);

            $empLogs = $logsByEmpId->get($employee->id, collect());
            if ($employee->biometric_id && $logsByBioId->has($employee->biometric_id)) {
                $empLogs = $empLogs->merge($logsByBioId->get($employee->biometric_id))->unique('id')->sortBy('punched_at')->values();
            }

            $ramadanShift = $ramadanSchedules->first(fn ($r) => ($r->unit_id === null || $r->unit_id === $employee->unit_id)
                && ($r->branch_id === null || $r->branch_id === $employee->branch_id));

            $replacement = $replacementsByEmp->get($employee->id);

            $shift = ($ramadanShift && $ramadanShift->override_roster)
                ? $ramadanShift->shift
                : ($replacement?->shift
                    ?? $roster?->shift
                    ?? $ramadanShift?->shift
                    ?? $employee->shift
                    ?? $this->autoDetectShiftFromCollection($activeShifts, $targetDate, $empLogs->first()?->punched_at)
                    ?? $defaultShift);

            $onLeave = $leaveEmpIds->has($employee->id);

            $inTime = $this->resolveInPunch($empLogs, $targetDate, $shift);
            $outTime = $this->resolveOutPunch($empLogs, $targetDate, $shift, $inTime);

            $isGeneralDutyDay = $dayReplacements->contains(fn ($dr) => $dr->working_date->toDateString() === $targetDate && $dr->matchesEmployee($employee));
            $isReplacedOffDay = $dayReplacements->contains(fn ($dr) => $dr->off_date->toDateString() === $targetDate && $dr->matchesEmployee($employee));

            $isEmployeeOffDay = ! $isGeneralDutyDay
                && ! empty($employee->weekly_off_day)
                && Carbon::parse($targetDate)->format('D') === $employee->weekly_off_day;

            if ($onLeave) {
                $status = 'leave';
                $lateMinutes = 0;
                $otMinutes = 0;
                $eotMinutes = 0;
            } elseif ((! $isGeneralDutyDay && $isHoliday) || $isReplacedOffDay || (! $isGeneralDutyDay && $roster?->is_off_day) || ($isEmployeeOffDay && ! $inTime)) {
                $status = ((! $isGeneralDutyDay && $isHoliday) || $isReplacedOffDay) ? 'holiday' : 'weekend';
                $lateMinutes = 0;
                $otMinutes = 0;
                $eotMinutes = 0;
            } elseif (! $inTime) {
                $status = 'absent';
                $lateMinutes = 0;
                $otMinutes = 0;
                $eotMinutes = 0;
            } else {
                [$status, $lateMinutes, $otMinutes, $eotMinutes] = $this->calculateTiming($targetDate, $inTime, $outTime, $shift, $employee);
            }

            $upsertRows[] = [
                'company_id' => $company->id,
                'employee_id' => $employee->id,
                'attendance_date' => $targetDate,
                'shift_id' => $shift?->id,
                'in_time' => $inTime?->format('Y-m-d H:i:s'),
                'out_time' => $outTime?->format('Y-m-d H:i:s'),
                'status' => $status,
                'late_minutes' => $lateMinutes,
                'ot_minutes' => $otMinutes,
                'eot_minutes' => $eotMinutes,
                'is_manual' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            foreach ($empLogs as $l) {
                $processedLogIds[] = $l->id;
            }
            $processed++;
        }

        foreach (array_chunk($upsertRows, 500) as $chunk) {
            DailyAttendance::upsert(
                $chunk,
                ['employee_id', 'attendance_date'],
                ['company_id', 'shift_id', 'in_time', 'out_time', 'status', 'late_minutes', 'ot_minutes', 'eot_minutes', 'is_manual', 'updated_at']
            );
        }

        if (! empty($processedLogIds)) {
            foreach (array_chunk(array_unique($processedLogIds), 500) as $idChunk) {
                RawAttendanceLog::whereIn('id', $idChunk)->update(['is_processed' => true]);
            }
        }

        return $processed;
    }

    /**
     * Apply Garments report mode cap (actual, 7pm, 9pm, 10pm, 12am) for display/export.
     *
     * @return array{out_time: ?Carbon, total_ot_minutes: int}
     */
    public function applyReportModeCap(DailyAttendance $row, string $mode): array
    {
        $totalOt = $row->ot_minutes + $row->eot_minutes;
        if (! $row->out_time || in_array($mode, ['actual', 'all'], true)) {
            return ['out_time' => $row->out_time, 'total_ot_minutes' => $totalOt];
        }

        $dateStr = $row->attendance_date->toDateString();
        $capTime = match ($mode) {
            '7pm' => Carbon::parse("{$dateStr} 19:00:00"),
            '9pm' => Carbon::parse("{$dateStr} 21:00:00"),
            '10pm' => Carbon::parse("{$dateStr} 22:00:00"),
            '12am' => Carbon::parse("{$dateStr} 23:59:59"),
            default => $row->out_time,
        };

        $cappedOut = $row->out_time->greaterThan($capTime) ? $capTime : $row->out_time;

        if ($mode === '7pm') {
            return ['out_time' => $cappedOut, 'total_ot_minutes' => min($totalOt, 120)];
        }

        $shiftEnd = $row->shift
            ? Carbon::parse("{$dateStr} {$row->shift->end_time}")
            : Carbon::parse("{$dateStr} 17:00:00");

        $cappedOt = $cappedOut->greaterThan($shiftEnd)
            ? (int) $shiftEnd->diffInMinutes($cappedOut)
            : 0;

        return ['out_time' => $cappedOut, 'total_ot_minutes' => min($totalOt, $cappedOt)];
    }

    /**
     * @return array{0: string, 1: int, 2: int, 3: int}
     */
    private function calculateTiming(string $date, Carbon $inTime, ?Carbon $outTime, ?Shift $shift, Employee $employee): array
    {
        if (! $shift) {
            return ['present', 0, 0, 0];
        }

        $shiftStart = Carbon::parse("{$date} {$shift->start_time}");
        $shiftEnd = Carbon::parse("{$date} {$shift->end_time}");
        if ($shift->is_night_shift && $shiftEnd->lessThanOrEqualTo($shiftStart)) {
            $shiftEnd->addDay();
        }

        $graceEnd = $shift->late_start
            ? Carbon::parse("{$date} {$shift->late_start}")
            : $shiftStart->copy()->addMinutes($shift->grace_minutes);
        $lateMinutes = $inTime->greaterThan($graceEnd) ? (int) $shiftStart->diffInMinutes($inTime) : 0;

        $status = $lateMinutes > 0 ? 'late' : 'present';
        if ($lateMinutes >= $shift->half_day_minutes) {
            $status = 'half_day';
        }

        $otMinutes = 0;
        $eotMinutes = 0;

        $otBase = $shift->ot_start ? Carbon::parse("{$date} {$shift->ot_start}") : $shiftEnd;
        if ($shift->is_night_shift && $otBase->lessThanOrEqualTo($shiftStart)) {
            $otBase->addDay();
        }

        if ($outTime && $outTime->greaterThan($otBase) && $employee->ot_eligible) {
            $extraMinutes = (int) $otBase->diffInMinutes($outTime);
            if ($shift->ot_minute > 0 && $extraMinutes < $shift->ot_minute) {
                $extraMinutes = 0;
            }
            $otMinutes = min($extraMinutes, 120);
            $eotMinutes = $extraMinutes > 120 ? ($extraMinutes - 120) : 0;
        }

        return [$status, $lateMinutes, $otMinutes, $eotMinutes];
    }

    private function resolveInPunch($logs, string $date, ?Shift $shift): ?Carbon
    {
        if ($logs->isEmpty()) {
            return null;
        }

        if ($shift && $shift->in_start && $shift->in_end) {
            $winStart = Carbon::parse("{$date} {$shift->in_start}");
            $winEnd = Carbon::parse("{$date} {$shift->in_end}");
            $match = $logs->first(fn ($l) => $l->punched_at->between($winStart, $winEnd));
            if ($match) {
                return $match->punched_at;
            }
        }

        return $logs->first()->punched_at;
    }

    private function resolveOutPunch($logs, string $date, ?Shift $shift, ?Carbon $inTime): ?Carbon
    {
        if ($logs->count() <= 1) {
            return null;
        }

        if ($shift && $shift->out_start && $shift->out_end) {
            $winStart = Carbon::parse("{$date} {$shift->out_start}");
            $winEnd = Carbon::parse("{$date} {$shift->out_end}");
            if ($shift->is_night_shift && $winEnd->lessThanOrEqualTo($winStart)) {
                $winEnd->addDay();
            }
            $match = $logs->reverse()->first(fn ($l) => $l->punched_at->between($winStart, $winEnd));
            if ($match && (! $inTime || $match->punched_at->greaterThan($inTime))) {
                return $match->punched_at;
            }
        }

        return $logs->last()->punched_at;
    }

    /**
     * Auto-detect matching shift from punch-in window (General, Morning, Evening, Night).
     */
    private function autoDetectShiftFromCollection($shifts, string $date, ?Carbon $firstPunch): ?Shift
    {
        if (! $firstPunch) {
            return null;
        }

        foreach ($shifts as $shift) {
            if ($shift->in_start && $shift->in_end) {
                $winStart = Carbon::parse("{$date} {$shift->in_start}");
                $winEnd = Carbon::parse("{$date} {$shift->in_end}");
                if ($firstPunch->between($winStart, $winEnd)) {
                    return $shift;
                }
            }
        }

        return null;
    }
}
