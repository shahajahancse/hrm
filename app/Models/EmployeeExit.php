<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeExit extends Model
{
    protected $fillable = ['company_id', 'employee_id', 'exit_type', 'exit_date', 'reason', 'is_settled'];

    protected function casts(): array
    {
        return ['exit_date' => 'date', 'is_settled' => 'boolean'];
    }
}
