<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Shift extends Model
{
    protected $fillable = [
        'company_id', 'unit_id', 'branch_id', 'shift_schedule_id', 'name', 'code',
        'in_start', 'start_time', 'late_start', 'in_end',
        'lunch_time', 'lunch_minute',
        'out_start', 'end_time', 'out_end',
        'ot_start', 'ot_minute', 'one_hour_ot_time', 'two_hour_ot_time',
        'tiffin_break', 'tiffin_minute', 'tiffin_break_2', 'tiffin_minute_2',
        'random_minute', 'off_days',
        'grace_minutes', 'half_day_minutes', 'is_night_shift', 'is_default', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'off_days' => 'array',
            'is_night_shift' => 'boolean',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(ShiftSchedule::class, 'shift_schedule_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
