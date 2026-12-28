<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaternityRecord extends Model
{
    protected $fillable = [
        'company_id', 'employee_id', 'inform_date', 'expected_delivery_date', 'leave_start_date', 'leave_end_date',
        'first_installment_amount', 'first_installment_date',
        'second_installment_amount', 'second_installment_date',
        'pay_day', 'total_pay_day', 'prev_month_salary', 'attn_bonus',
        'festival_bonus', 'festival_month', 'other_benefit', 'benefit_month',
        'leave_application_id', 'status', 'remarks',
    ];

    protected function casts(): array
    {
        return [
            'inform_date' => 'date',
            'expected_delivery_date' => 'date',
            'leave_start_date' => 'date',
            'leave_end_date' => 'date',
            'first_installment_date' => 'date',
            'second_installment_date' => 'date',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
