<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Employee;
use App\Models\RawAttendanceLog;
use App\Models\Shift;
use App\Services\Attendance\AttendanceProcessorService;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AttendanceDemoSeeder extends Seeder
{
    public function run(): void
    {
        $processor = app(AttendanceProcessorService::class);
        $period = CarbonPeriod::create('2026-12-01', '2027-01-31');
        $companies = Company::where('is_active', true)->get();
        $now = now()->format('Y-m-d H:i:s');

        foreach ($companies as $company) {
            $employees = Employee::with('shift')
                ->where('company_id', $company->id)
                ->where('status', 'active')
                ->get();

            if ($employees->isEmpty()) {
                continue;
            }

            $defaultShift = Shift::where('company_id', $company->id)->where('is_default', true)->first()
                ?? Shift::where('company_id', $company->id)->where('is_active', true)->first();

            // Clear existing demo logs in this range to keep seeding idempotent
            RawAttendanceLog::where('company_id', $company->id)
                ->whereBetween('punched_at', ['2026-12-01 00:00:00', '2027-02-01 12:00:00'])
                ->delete();

            $logRows = [];

            foreach ($period as $date) {
                $dateStr = $date->toDateString();
                $dayShort = $date->format('D');

                foreach ($employees as $emp) {
                    $offDay = $emp->weekly_off_day ?: 'Fri';
                    if ($dayShort === $offDay) {
                        continue; // Weekly off-day: no punches
                    }

                    $roll = mt_rand(1, 100);
                    if ($roll > 92) {
                        continue; // ~8% absent
                    }

                    $shift = $emp->shift ?? $defaultShift;
                    $startStr = $shift?->start_time ?? '09:00:00';
                    $endStr = $shift?->end_time ?? '18:00:00';
                    $isNight = (bool) ($shift?->is_night_shift ?? false);

                    $shiftStart = Carbon::parse("{$dateStr} {$startStr}");
                    $shiftEnd = Carbon::parse("{$dateStr} {$endStr}");
                    if ($isNight && $shiftEnd->lessThanOrEqualTo($shiftStart)) {
                        $shiftEnd->addDay();
                    }

                    if ($roll <= 82) {
                        // On-time present: 15m early to 5m after start
                        $inAt = $shiftStart->copy()->addMinutes(mt_rand(-15, 5));
                    } else {
                        // ~10% late: 20m to 48m late
                        $inAt = $shiftStart->copy()->addMinutes(mt_rand(20, 48));
                    }

                    // Out punch: normal end + 0..15m, or OT +60..240m for eligible Garments staff
                    $extraOt = ($emp->ot_eligible && mt_rand(1, 100) <= 45)
                        ? mt_rand(1, 4) * 60 + mt_rand(0, 15)
                        : mt_rand(0, 15);
                    $outAt = $shiftEnd->copy()->addMinutes($extraOt);

                    $logRows[] = [
                        'company_id' => $company->id,
                        'employee_id' => $emp->id,
                        'biometric_id' => $emp->biometric_id,
                        'punched_at' => $inAt->format('Y-m-d H:i:s'),
                        'source' => 'device',
                        'device_sn' => 'ZK-DEMO-01',
                        'is_processed' => false,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                    $logRows[] = [
                        'company_id' => $company->id,
                        'employee_id' => $emp->id,
                        'biometric_id' => $emp->biometric_id,
                        'punched_at' => $outAt->format('Y-m-d H:i:s'),
                        'source' => 'device',
                        'device_sn' => 'ZK-DEMO-01',
                        'is_processed' => false,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];

                    if (count($logRows) >= 1000) {
                        DB::table('raw_attendance_logs')->insert($logRows);
                        $logRows = [];
                    }
                }
            }

            if (! empty($logRows)) {
                DB::table('raw_attendance_logs')->insert($logRows);
            }

            // Process every date in Dec 2026 & Jan 2027 so Daily Attendance & Job Card are ready
            foreach ($period as $date) {
                $processor->processDate($company, $date->toDateString());
            }
        }
    }
}
