<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DutyReplacement extends Model
{
    protected $fillable = [
        'company_id',
        'duty_date',
        'original_employee_id',
        'replacement_employee_id',
        'shift_id',
        'reason',
        'created_by',
    ];

    protected function casts(): array
    {
        return ['duty_date' => 'date'];
    }

    public function originalEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'original_employee_id');
    }

    public function replacementEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'replacement_employee_id');
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }
}
