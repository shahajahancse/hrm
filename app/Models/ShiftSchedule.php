<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShiftSchedule extends Model
{
    protected $fillable = [
        'company_id', 'unit_id', 'branch_id', 'name',
        'in_start', 'in_time', 'late_start', 'in_end',
        'out_start', 'out_time', 'out_end',
        'ot_start', 'ot_minute', 'one_hour_ot_time', 'two_hour_ot_time',
        'lunch_start', 'lunch_minute',
        'tiffin_break', 'tiffin_minute', 'tiffin_break_2', 'tiffin_minute_2',
        'random_minute', 'off_days',
        'grace_minutes', 'half_day_minutes', 'is_night_shift', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'off_days' => 'array',
            'is_night_shift' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function shifts(): HasMany
    {
        return $this->hasMany(Shift::class, 'shift_schedule_id');
    }

    /**
     * Sync this schedule's timing attributes onto all linked Shift groups.
     */
    public function syncToLinkedShifts(): void
    {
        $this->shifts()->update($this->shiftSyncPayload());
    }

    public function shiftSyncPayload(): array
    {
        return [
            'in_start' => $this->in_start,
            'start_time' => $this->in_time,
            'late_start' => $this->late_start,
            'in_end' => $this->in_end,
            'lunch_time' => $this->lunch_start,
            'lunch_minute' => $this->lunch_minute ?? 60,
            'out_start' => $this->out_start,
            'end_time' => $this->out_time,
            'out_end' => $this->out_end,
            'ot_start' => $this->ot_start,
            'ot_minute' => $this->ot_minute ?? 0,
            'one_hour_ot_time' => $this->one_hour_ot_time,
            'two_hour_ot_time' => $this->two_hour_ot_time,
            'tiffin_break' => $this->tiffin_break,
            'tiffin_minute' => $this->tiffin_minute ?? 0,
            'tiffin_break_2' => $this->tiffin_break_2,
            'tiffin_minute_2' => $this->tiffin_minute_2 ?? 0,
            'random_minute' => $this->random_minute ?? 0,
            'off_days' => $this->off_days ? json_encode($this->off_days) : null,
            'grace_minutes' => $this->grace_minutes ?? 15,
            'half_day_minutes' => $this->half_day_minutes ?? 120,
            'is_night_shift' => $this->is_night_shift,
        ];
    }
}
