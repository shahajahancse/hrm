<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    protected $fillable = [
        'company_id', 'user_id', 'employee_code', 'first_name', 'last_name',
        'email', 'phone', 'gender', 'date_of_birth', 'blood_group', 'nid_no',
        'present_address', 'present_division', 'present_district', 'present_thana', 'present_post_office', 'present_village',
        'permanent_address', 'permanent_division', 'permanent_district', 'permanent_thana', 'permanent_post_office', 'permanent_village',
        'photo',
        'unit_id', 'branch_id', 'department_id', 'section_id', 'line_id',
        'designation_id', 'salary_grade_id', 'shift_id', 'operation_id', 'work_process_id', 'skill_id',
        'biometric_id', 'desk_no', 'tin_no', 'payment_type', 'bank_name', 'bank_account_no',
        'join_date', 'probation_end_date', 'confirmation_date',
        'employment_type', 'status',
        'basic_salary', 'gross_salary', 'com_gross_salary', 'ot_rate',
        'ot_eligible', 'com_ot_eligible', 'piece_rate_eligible', 'maternity_eligible',
        'is_pf_member', 'welfare_fund_deduction', 'ta_applicable', 'active_lunch', 'religion',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'join_date' => 'date',
            'probation_end_date' => 'date',
            'confirmation_date' => 'date',
            'basic_salary' => 'decimal:2',
            'gross_salary' => 'decimal:2',
            'com_gross_salary' => 'decimal:2',
            'ot_rate' => 'decimal:2',
            'welfare_fund_deduction' => 'decimal:2',
            'ot_eligible' => 'boolean',
            'com_ot_eligible' => 'boolean',
            'piece_rate_eligible' => 'boolean',
            'maternity_eligible' => 'boolean',
            'is_pf_member' => 'boolean',
            'ta_applicable' => 'boolean',
            'active_lunch' => 'boolean',
        ];
    }

    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function line(): BelongsTo
    {
        return $this->belongsTo(Line::class);
    }

    public function designation(): BelongsTo
    {
        return $this->belongsTo(Designation::class);
    }

    public function salaryGrade(): BelongsTo
    {
        return $this->belongsTo(SalaryGrade::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function operation(): BelongsTo
    {
        return $this->belongsTo(Operation::class);
    }

    public function workProcess(): BelongsTo
    {
        return $this->belongsTo(WorkProcess::class);
    }

    public function skill(): BelongsTo
    {
        return $this->belongsTo(Skill::class);
    }

    public function educations(): HasMany
    {
        return $this->hasMany(EmployeeEducation::class);
    }

    public function experiences(): HasMany
    {
        return $this->hasMany(EmployeeExperience::class);
    }

    public function trainings(): HasMany
    {
        return $this->hasMany(EmployeeTraining::class);
    }

    public function nominees(): HasMany
    {
        return $this->hasMany(EmployeeNominee::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(EmployeeDocument::class);
    }

    public function bankAccounts(): HasMany
    {
        return $this->hasMany(EmployeeBankAccount::class);
    }

    public function increments(): HasMany
    {
        return $this->hasMany(EmployeeIncrement::class);
    }

    public function promotions(): HasMany
    {
        return $this->hasMany(EmployeePromotion::class);
    }

    public function transfers(): HasMany
    {
        return $this->hasMany(EmployeeTransfer::class);
    }

    public function exits(): HasMany
    {
        return $this->hasMany(EmployeeExit::class);
    }
}
