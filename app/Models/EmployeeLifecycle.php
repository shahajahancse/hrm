<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeLifecycle extends Model
{
    protected $fillable = [
        'company_id', 'employee_id', 'event_type', 'effective_date',
        'previous_gross', 'increment_amount', 'new_gross',
        'from_designation_id', 'to_designation_id',
        'transfer_type',
        'from_unit_id', 'to_unit_id',
        'from_branch_id', 'to_branch_id',
        'from_department_id', 'to_department_id',
        'from_section_id', 'to_section_id',
        'from_line_id', 'to_line_id',
        'reason', 'approved_by',
    ];

    protected function casts(): array
    {
        return [
            'effective_date' => 'date',
            'previous_gross' => 'decimal:2',
            'increment_amount' => 'decimal:2',
            'new_gross' => 'decimal:2',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function fromDesignation(): BelongsTo
    {
        return $this->belongsTo(Designation::class, 'from_designation_id');
    }

    public function toDesignation(): BelongsTo
    {
        return $this->belongsTo(Designation::class, 'to_designation_id');
    }

    public function fromUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'from_unit_id');
    }

    public function toUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'to_unit_id');
    }

    public function fromBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'from_branch_id');
    }

    public function toBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'to_branch_id');
    }

    public function fromDepartment(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'from_department_id');
    }

    public function toDepartment(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'to_department_id');
    }

    public function fromSection(): BelongsTo
    {
        return $this->belongsTo(Section::class, 'from_section_id');
    }

    public function toSection(): BelongsTo
    {
        return $this->belongsTo(Section::class, 'to_section_id');
    }

    public function fromLine(): BelongsTo
    {
        return $this->belongsTo(Line::class, 'from_line_id');
    }

    public function toLine(): BelongsTo
    {
        return $this->belongsTo(Line::class, 'to_line_id');
    }
}
