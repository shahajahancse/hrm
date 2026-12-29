<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Loan extends Model
{
    protected $fillable = [
        'company_id', 'employee_id', 'loan_type', 'amount', 'monthly_installment',
        'total_installments', 'paid_amount', 'disbursement_date', 'deduct_from_month', 'status', 'remarks',
    ];

    protected function casts(): array
    {
        return ['disbursement_date' => 'date'];
    }

    public function getRemainingBalanceAttribute(): float
    {
        return max(0, (float) $this->amount - (float) $this->paid_amount);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function repayments(): HasMany
    {
        return $this->hasMany(LoanRepayment::class);
    }
}
