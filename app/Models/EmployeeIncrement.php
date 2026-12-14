<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeIncrement extends Model
{
    protected $fillable = ['company_id', 'employee_id', 'previous_gross', 'increment_amount', 'new_gross', 'effective_date', 'reason', 'approved_by'];

    protected function casts(): array
    {
        return [
            'previous_gross' => 'decimal:2',
            'increment_amount' => 'decimal:2',
            'new_gross' => 'decimal:2',
            'effective_date' => 'date',
        ];
    }
}
