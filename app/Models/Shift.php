<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Shift extends Model
{
    protected $fillable = [
        'company_id', 'unit_id', 'branch_id', 'name', 'code',
        'in_start', 'start_time', 'late_start', 'in_end',
        'lunch_time', 'lunch_minute',
        'out_start', 'end_time', 'out_end',
        'grace_minutes', 'half_day_minutes', 'is_night_shift', 'is_default', 'is_active',
    ];

    protected function casts(): array
    {
        return ['is_night_shift' => 'boolean', 'is_default' => 'boolean', 'is_active' => 'boolean'];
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
