<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RawAttendanceLog extends Model
{
    protected $fillable = ['company_id', 'employee_id', 'biometric_id', 'punched_at', 'source', 'device_sn', 'latitude', 'longitude', 'is_processed'];

    protected function casts(): array
    {
        return ['punched_at' => 'datetime', 'is_processed' => 'boolean'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
