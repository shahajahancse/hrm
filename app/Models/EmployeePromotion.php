<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeePromotion extends Model
{
    protected $fillable = [
        'company_id', 'employee_id', 'from_designation_id', 'to_designation_id',
        'from_department_id', 'to_department_id', 'from_section_id', 'to_section_id',
        'from_line_id', 'to_line_id', 'effective_date', 'remarks',
    ];

    protected function casts(): array
    {
        return ['effective_date' => 'date'];
    }

    public function fromDesignation(): BelongsTo
    {
        return $this->belongsTo(Designation::class, 'from_designation_id');
    }

    public function toDesignation(): BelongsTo
    {
        return $this->belongsTo(Designation::class, 'to_designation_id');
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
