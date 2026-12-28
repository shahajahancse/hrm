<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DayReplacement extends Model
{
    protected $fillable = [
        'company_id',
        'working_date',
        'off_date',
        'unit_id',
        'branch_id',
        'department_id',
        'section_id',
        'line_id',
        'reason',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'working_date' => 'date',
            'off_date' => 'date',
        ];
    }

    public function unit(): BelongsTo { return $this->belongsTo(Unit::class); }
    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function department(): BelongsTo { return $this->belongsTo(Department::class); }
    public function section(): BelongsTo { return $this->belongsTo(Section::class); }
    public function line(): BelongsTo { return $this->belongsTo(Line::class); }

    public function matchesEmployee(Employee $employee): bool
    {
        if ($this->unit_id && $this->unit_id !== $employee->unit_id) return false;
        if ($this->branch_id && $this->branch_id !== $employee->branch_id) return false;
        if ($this->department_id && $this->department_id !== $employee->department_id) return false;
        if ($this->section_id && $this->section_id !== $employee->section_id) return false;
        if ($this->line_id && $this->line_id !== $employee->line_id) return false;

        return true;
    }
}
