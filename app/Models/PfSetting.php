<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PfSetting extends Model
{
    protected $fillable = [
        'company_id', 'employee_contribution', 'employer_contribution',
        'bank_interest_rate', 'salary_basis', 'min_service_months', 'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
