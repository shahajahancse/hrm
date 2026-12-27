<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShiftRoster extends Model
{
    protected $fillable = ['company_id', 'roster_name', 'duration_days', 'employee_id', 'shift_id', 'roster_date', 'is_off_day'];

    protected function casts(): array
    {
        return ['roster_date' => 'date', 'is_off_day' => 'boolean'];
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
