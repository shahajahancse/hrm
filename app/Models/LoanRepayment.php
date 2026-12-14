<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoanRepayment extends Model
{
    protected $fillable = ['loan_id', 'employee_id', 'salary_month', 'amount', 'repayment_date'];

    protected function casts(): array
    {
        return ['repayment_date' => 'date'];
    }
}
