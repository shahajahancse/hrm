<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalarySheet extends Model
{
    protected $fillable = [
        'payroll_run_id', 'company_id', 'employee_id', 'salary_month', 'sheet_type',
        'basic_salary', 'house_rent', 'medical_allowance', 'transport_allowance', 'food_allowance', 'other_allowances', 'gross_salary',
        'days_in_month', 'present_days', 'absent_days', 'late_days', 'leave_days', 'before_after_absent',
        'ot_hours', 'ot_rate', 'ot_amount', 'eot_hours', 'eot_amount', 'attendance_bonus', 'piece_rate_amount',
        'night_allowance', 'tiffin_allowance', 'iftar_allowance', 'holiday_allowance',
        'absent_deduction', 'late_deduction', 'aba_deduction', 'pf_deduction', 'welfare_deduction',
        'loan_deduction', 'lunch_deduction', 'stamp_deduction', 'tax_deduction', 'prev_deduct', 'total_deduction',
        'net_payable', 'is_stopped',
    ];

    protected function casts(): array
    {
        return ['is_stopped' => 'boolean'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function payrollRun(): BelongsTo
    {
        return $this->belongsTo(PayrollRun::class);
    }
}
