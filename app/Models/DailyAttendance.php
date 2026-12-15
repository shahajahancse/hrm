<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyAttendance extends Model
{
    protected $fillable = [
        'company_id', 'employee_id', 'shift_id', 'attendance_date',
        'in_time', 'out_time', 'status', 'late_minutes', 'early_out_minutes',
        'ot_minutes', 'eot_minutes', 'is_manual', 'remarks', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'attendance_date' => 'date',
            'in_time' => 'datetime',
            'out_time' => 'datetime',
            'is_manual' => 'boolean',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }
}
