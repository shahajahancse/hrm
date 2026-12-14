<?php

namespace App\Services\Attendance;

use App\Models\Company;
use App\Models\Employee;
use App\Models\RawAttendanceLog;
use Carbon\Carbon;

class TextFileAttendanceAdapter implements BiometricAdapterInterface
{
    /**
     * Parse uploaded .txt / .csv machine punch file (comma, tab, or semicolon separated).
     * Expected columns: biometric_id, punched_at (YYYY-MM-DD HH:MM:SS)
     */
    public function ingest(Company $company, mixed $payload): int
    {
        $content = (string) $payload;
        $lines = preg_split('/\r\n|\r|\n/', trim($content)) ?: [];
        $count = 0;

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with(strtolower($line), 'biometric_id')) {
                continue;
            }

            $parts = preg_split('/[\t,;]+/', $line);
            if (count($parts) < 2) {
                continue;
            }

            $biometricId = trim($parts[0]);
            try {
                $punchedAt = Carbon::parse(trim($parts[1]));
            } catch (\Throwable) {
                continue;
            }

            $employee = Employee::where('company_id', $company->id)
                ->where(fn ($q) => $q->where('biometric_id', $biometricId)->orWhere('proximity_card_no', $biometricId)->orWhere('employee_code', $biometricId))
                ->first();

            RawAttendanceLog::create([
                'company_id' => $company->id,
                'employee_id' => $employee?->id,
                'biometric_id' => $biometricId,
                'punched_at' => $punchedAt,
                'source' => 'file_upload',
            ]);

            $count++;
        }

        return $count;
    }
}
