<?php

namespace App\Services\Attendance;

use App\Models\Company;
use App\Models\Employee;
use App\Models\RawAttendanceLog;
use Carbon\Carbon;

class ZKTecoAdmsAdapter implements BiometricAdapterInterface
{
    /**
     * Parse ZKTeco ADMS /iclock/cdata ATTLOG tab-separated lines.
     * Payload: ['sn' => '...', 'body' => "101\t2026-12-14 08:02:11\t0\t1"]
     */
    public function ingest(Company $company, mixed $payload): int
    {
        $sn = $payload['sn'] ?? null;
        $body = (string) ($payload['body'] ?? '');
        $lines = preg_split('/\r\n|\r|\n/', trim($body)) ?: [];
        $count = 0;

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            $parts = preg_split('/\t+/', $line);
            if (count($parts) < 2) {
                continue;
            }

            $biometricId = trim($parts[0]);
            $punchedAt = Carbon::parse(trim($parts[1]));

            $employee = Employee::where('company_id', $company->id)
                ->where(fn ($q) => $q->where('biometric_id', $biometricId)->orWhere('employee_code', $biometricId))
                ->first();

            RawAttendanceLog::create([
                'company_id' => $company->id,
                'employee_id' => $employee?->id,
                'biometric_id' => $biometricId,
                'punched_at' => $punchedAt,
                'source' => 'zkteco_adms',
                'device_sn' => $sn,
            ]);

            $count++;
        }

        return $count;
    }
}
