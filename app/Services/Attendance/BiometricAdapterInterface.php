<?php

namespace App\Services\Attendance;

use App\Models\Company;

interface BiometricAdapterInterface
{
    /**
     * Ingest raw punch logs from a source and return count of inserted records.
     */
    public function ingest(Company $company, mixed $payload): int;
}
